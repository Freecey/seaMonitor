@extends('layouts.app')

@section('title', $statusPage->name . ' — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('status-pages.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:underline">← Status pages</a>
            <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-1">{{ $statusPage->name }}</h1>
        </div>
        <a href="{{ route('status-pages.edit', $statusPage) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-white">Modifier</a>
    </div>
    @if ($statusPage->description)
        <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-4">{{ $statusPage->description }}</p>
    @endif
    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-6">
        Page publique : <a href="{{ route('status.show', $statusPage->slug) }}" target="_blank" rel="noopener" class="underline">{{ url('/status/' . $statusPage->slug) }}</a>
    </p>

    @if ($statusPage->groups->isEmpty() && $statusPage->monitors->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun groupe ni site sur cette page. <a href="{{ route('status-pages.edit', $statusPage) }}" class="underline">Modifier la status page</a> pour en ajouter.</p>
    @else
        <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-4">Groupes et sites : uptime sur 60 min et barre d’historique (vert = up, orange = dégradé, rouge = down, gris = pas de donnée).</p>
        {{-- Section 1 : Groupes (chaque groupe avec ses monitors) --}}
        @foreach ($statusPage->groups as $group)
            <div class="rounded-lg border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#161615] p-4 mb-6">
                <div class="flex items-center gap-2 mb-1">
                    <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">{{ $group->name }}</h2>
                    <x-group-status :status="$group->getStatus()" />
                </div>
                <x-status-60min-bar :minutes="$lastHistoryByGroup[$group->id] ?? []" :length="$historyBars" :duration-label="$durationLabel" />
                <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-3 mt-2">Tous les sites de ce groupe</p>
                @forelse ($group->monitors as $monitor)
                    @php $lastCheck = $monitor->checks->first(); @endphp
                    <div class="px-4 py-3 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm mb-2 bg-white dark:bg-[#1c1c1a]">
                        <div class="flex items-center gap-4">
                            <span class="inline-block w-3 h-3 rounded-full shrink-0
                                @if ($monitor->status === 'up') bg-green-500
                                @elseif ($monitor->status === 'down') bg-red-500
                                @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                @endif
                            "></span>
                            <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                            @if ($lastCheck)
                                <span class="text-sm text-[#4b5563] dark:text-[#D4D4D4] ml-auto">{{ $lastCheck->checked_at->diffForHumans() }}</span>
                            @endif
                        </div>
                        <x-status-60min-bar :minutes="$lastHistoryByMonitor[$monitor->id] ?? []" :length="$historyBars" :duration-label="$durationLabel" />
                    </div>
                @empty
                    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4]">Aucun site dans ce groupe.</p>
                @endforelse
            </div>
        @endforeach

        {{-- Section 2 : Sites ajoutés individuellement --}}
        @if (!$statusPage->monitors->isEmpty())
            <h2 class="text-lg font-semibold mb-3 text-[#1b1b18] dark:text-[#EDEDEC]">Sites ajoutés individuellement</h2>
            <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-3">Ces monitors sont affichés en plus des groupes ci-dessus. Un même site peut apparaître dans un groupe et ici.</p>
            <div class="rounded-lg border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#161615] p-4">
                @foreach ($statusPage->monitors as $monitor)
                    @php $lastCheck = $monitor->checks->first(); @endphp
                    <div class="px-4 py-3 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm mb-2 bg-white dark:bg-[#1c1c1a]">
                        <div class="flex items-center gap-4">
                            <span class="inline-block w-3 h-3 rounded-full shrink-0
                                @if ($monitor->status === 'up') bg-green-500
                                @elseif ($monitor->status === 'down') bg-red-500
                                @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                @endif
                            "></span>
                            <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                            @if ($monitor->monitorGroup)
                                <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">({{ $monitor->monitorGroup->name }})</span>
                            @endif
                            @if ($lastCheck)
                                <span class="text-sm text-[#4b5563] dark:text-[#D4D4D4] ml-auto">{{ $lastCheck->checked_at->diffForHumans() }}</span>
                            @endif
                        </div>
                        <x-status-60min-bar :minutes="$lastHistoryByMonitor[$monitor->id] ?? []" :length="$historyBars" :duration-label="$durationLabel" />
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Historique d'état des sites --}}
        @if (!$recentChecks->isEmpty())
            <h2 class="text-lg font-semibold mb-3 mt-8 text-[#1b1b18] dark:text-[#EDEDEC]">Historique d’état des sites</h2>
            <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-3">Derniers checks des monitors affichés sur cette page (groupes + sites individuels).</p>
            <div class="border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#fafafa] dark:bg-[#1c1c1a] text-[#4b5563] dark:text-[#D4D4D4] border-b border-[#e3e3e0] dark:border-[#3E3E3A]">
                        <tr>
                            <th scope="col" class="w-8 px-4 py-2.5"></th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Site</th>
                            <th scope="col" class="px-4 py-2.5 font-medium text-right whitespace-nowrap">Date / heure</th>
                            <th scope="col" class="px-4 py-2.5 font-medium text-right whitespace-nowrap w-24">Temps</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Erreur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e3e3e0] dark:divide-[#3E3E3A]">
                        @foreach ($recentChecks as $check)
                            <tr class="bg-white dark:bg-[#161615] hover:bg-[#fafafa] dark:hover:bg-[#1c1c1a]">
                                <td class="px-4 py-2.5">
                                    <span class="inline-block w-2.5 h-2.5 rounded-full
                                        @if ($check->status === 'up') bg-green-500
                                        @elseif ($check->status === 'down') bg-red-500
                                        @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                        @endif
                                    "></span>
                                </td>
                                <td class="px-4 py-2.5">
                                    @if ($check->monitor)
                                        <a href="{{ route('monitors.show', $check->monitor) }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:underline">{{ $check->monitor->name }}</a>
                                    @else
                                        <span class="text-[#6b7280] dark:text-[#9ca3af]">Monitor supprimé</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-[#4b5563] dark:text-[#D4D4D4] text-right whitespace-nowrap">{{ $check->checked_at->format('d/m/Y H:i:s') }}</td>
                                <td class="px-4 py-2.5 text-[#4b5563] dark:text-[#D4D4D4] text-right whitespace-nowrap">
                                    @if ($check->response_time_ms !== null)
                                        {{ $check->response_time_ms }} ms
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-2.5">
                                    @if ($check->status === 'down' && $check->error_message)
                                        <span class="text-red-600 dark:text-red-400 max-w-md truncate block" title="{{ $check->error_message }}">{{ Str::limit($check->error_message, 50) }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
@endsection
