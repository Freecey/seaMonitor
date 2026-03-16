@extends('layouts.app')

@section('title', $group->name . ' — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('monitor-groups.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:underline">← Groupes</a>
            <div class="flex items-center gap-2 mt-1">
                <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">{{ $group->name }}</h1>
                <x-group-status :status="$group->getStatus()" />
            </div>
        </div>
        <a href="{{ route('monitor-groups.edit', $group) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-white">Modifier</a>
    </div>
    @if ($group->description)
        <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-6">{{ $group->description }}</p>
    @endif

    @if (isset($group->uptimeStats) && ($group->uptimeStats['24h'] !== null || $group->uptimeStats['7d'] !== null || $group->uptimeStats['30d'] !== null))
        <div class="flex gap-6 mb-6 p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
            <span class="text-sm font-medium text-[#4b5563] dark:text-[#D4D4D4]">Uptime du groupe</span>
            @if ($group->uptimeStats['24h'] !== null)
                <div>
                    <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">24 h</span>
                    <p class="text-lg font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($group->uptimeStats['24h'], 1) }}%</p>
                </div>
            @endif
            @if ($group->uptimeStats['7d'] !== null)
                <div>
                    <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">7 jours</span>
                    <p class="text-lg font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($group->uptimeStats['7d'], 1) }}%</p>
                </div>
            @endif
            @if ($group->uptimeStats['30d'] !== null)
                <div>
                    <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">30 jours</span>
                    <p class="text-lg font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($group->uptimeStats['30d'], 1) }}%</p>
                </div>
            @endif
        </div>
    @endif

    @if (!empty($chartData24h) || !empty($chartData7d))
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Historique uptime du groupe</h2>
                <div class="flex rounded-sm border border-[#e3e3e0] dark:border-[#3E3E3A] overflow-hidden">
                    <button type="button" id="group-chart-range-24h" class="group-chart-range-btn px-3 py-1.5 text-sm bg-[#1b1b18] dark:bg-[#3E3E3A] text-white">24 h</button>
                    <button type="button" id="group-chart-range-7d" class="group-chart-range-btn px-3 py-1.5 text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:bg-[#e3e3e0] dark:hover:bg-[#3E3E3A]">7 j</button>
                </div>
            </div>
            <div class="p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]" style="height: 180px;">
                <canvas id="group-uptime-chart" aria-label="Historique statut du groupe"></canvas>
            </div>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-2">Un point par minute (snapshots). Vert = tous up, orange = dégradé, rouge = down.</p>
            <script type="application/json" id="group-chart-data-24h">@json($chartData24h ?? [])</script>
            <script type="application/json" id="group-chart-data-7d">@json($chartData7d ?? [])</script>
        </div>
    @endif

    <h2 class="text-lg font-semibold mb-3 text-[#1b1b18] dark:text-[#EDEDEC]">Monitors</h2>
    @if ($group->monitors->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun monitor dans ce groupe. <a href="{{ route('monitors.index') }}" class="underline">Ajouter un monitor</a> et assignez-le à ce groupe.</p>
    @else
        <ul class="space-y-3">
            @foreach ($group->monitors as $monitor)
                <li class="flex items-center justify-between p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <span class="inline-block w-3 h-3 rounded-full shrink-0 {{ $monitor->status === 'up' ? 'bg-green-500' : ($monitor->status === 'down' ? 'bg-red-500' : 'bg-[#dbdbd7] dark:bg-[#3E3E3A]') }}"></span>
                    <a href="{{ route('monitors.show', $monitor) }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:underline flex-1 mx-3">{{ $monitor->name }}</a>
                    <a href="{{ route('monitors.edit', $monitor) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:underline">Modifier</a>
                </li>
            @endforeach
        </ul>
    @endif

    <h2 class="text-lg font-semibold mb-3 mt-8 text-[#1b1b18] dark:text-[#EDEDEC]">Historique du groupe</h2>
    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-3">Périodes pendant lesquelles chaque site a été dans ce groupe (ajouts et retraits conservés).</p>
    @if ($group->membershipHistory->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun historique pour l’instant.</p>
    @else
        <ul class="space-y-2">
            @foreach ($group->membershipHistory as $entry)
                <li class="flex flex-wrap items-center gap-2 p-3 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-sm">
                    @if ($entry->monitor)
                        <a href="{{ route('monitors.show', $entry->monitor) }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:underline">{{ $entry->monitor->name }}</a>
                    @else
                        <span class="text-[#6b7280] dark:text-[#9ca3af]">Monitor supprimé</span>
                    @endif
                    <span class="text-[#4b5563] dark:text-[#D4D4D4]">
                        {{ $entry->joined_at->format('d/m/Y H:i') }}
                        →
                        @if ($entry->left_at)
                            {{ $entry->left_at->format('d/m/Y H:i') }}
                        @else
                            <span class="text-green-600 dark:text-green-400">toujours dans le groupe</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
