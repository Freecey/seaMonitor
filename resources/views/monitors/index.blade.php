@extends('layouts.app')

@section('title', 'Monitors — ' . config('app.name'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Monitors</h1>
        <div class="flex flex-wrap items-center gap-3">
            @if (!$groups->isEmpty() || !$tags->isEmpty())
                <form method="GET" action="{{ route('monitors.index') }}" class="flex flex-wrap items-center gap-2" id="monitors-filter-form">
                    @if (!$groups->isEmpty())
                        <select name="group" onchange="this.form.submit()" class="px-2 py-1.5 text-sm border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                            <option value="">Tous les groupes</option>
                            @foreach ($groups as $g)
                                <option value="{{ $g->id }}" {{ request('group') == (string) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if (!$tags->isEmpty())
                        <select name="tag" onchange="this.form.submit()" class="px-2 py-1.5 text-sm border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                            <option value="">Tous les tags</option>
                            @foreach ($tags as $t)
                                <option value="{{ $t->id }}" {{ request('tag') == (string) $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </form>
            @endif
            <a href="{{ route('monitors.create') }}" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">
                Ajouter un monitor
            </a>
        </div>
    </div>

    @if ($monitors->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun monitor. <a href="{{ route('monitors.create') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC]">En créer un</a>.</p>
        @else
        <ul class="space-y-3">
            @foreach ($monitors as $monitor)
                @php
                    $lastCheck = $monitor->checks->first();
                @endphp
                <li class="flex flex-wrap items-start gap-4 p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    {{-- Colonne 1 : Pastille + bloc nom/url/tags/dernier check --}}
                    <div class="flex items-center gap-3 min-w-0 flex-1" style="min-width: 180px;">
                        <span class="inline-block w-3 h-3 rounded-full shrink-0 mt-0.5
                            @if ($monitor->status === 'up') bg-green-500
                            @elseif ($monitor->status === 'down') bg-red-500
                            @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                            @endif
                        " title="{{ $monitor->status }}"></span>
                        <div class="min-w-0">
                            <a href="{{ route('monitors.show', $monitor) }}" class="font-medium hover:underline">{{ $monitor->name }}</a>
                            <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] truncate">{{ $monitor->target }}</p>
                            @if ($monitor->status === 'down' && isset($monitor->downSince) && $monitor->downSince !== null)
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1">Down depuis {{ $monitor->downSince->diffForHumans() }}</p>
                            @endif
                            @if ($monitor->monitorGroup || $monitor->tags->isNotEmpty())
                                <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mt-1">
                                    @if ($monitor->monitorGroup)
                                        <a href="{{ route('monitor-groups.show', $monitor->monitorGroup) }}" class="underline">{{ $monitor->monitorGroup->name }}</a>
                                    @endif
                                    @if ($monitor->monitorGroup && $monitor->tags->isNotEmpty()) · @endif
                                    @foreach ($monitor->tags as $tag)
                                        <a href="{{ route('tags.show', $tag) }}" class="underline">{{ $tag->name }}</a>@if (!$loop->last), @endif
                                    @endforeach
                                </p>
                            @endif
                            @if ($lastCheck)
                                <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">
                                    Dernier check : {{ $lastCheck->checked_at->diffForHumans() }}
                                    @if ($lastCheck->response_time_ms !== null)
                                        — {{ $lastCheck->response_time_ms }} ms
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>
                    {{-- Colonne 2 : 24h / 7j / 30j — largeur fixe pour aligner de carte en carte --}}
                    <div class="flex flex-col gap-0.5 text-sm shrink-0 text-right w-20" title="Uptime 24h, 7j, 30j">
                        @if (isset($monitor->uptimeStats) && ($monitor->uptimeStats['24h'] !== null || $monitor->uptimeStats['7d'] !== null || $monitor->uptimeStats['30d'] !== null))
                            @if ($monitor->uptimeStats['24h'] !== null)
                                <span class="text-[#4b5563] dark:text-[#D4D4D4]">24h: <strong class="text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($monitor->uptimeStats['24h'], 1) }}%</strong></span>
                            @else
                                <span class="text-[#4b5563] dark:text-[#D4D4D4]">24h: —</span>
                            @endif
                            @if ($monitor->uptimeStats['7d'] !== null)
                                <span class="text-[#4b5563] dark:text-[#D4D4D4]">7j: <strong class="text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($monitor->uptimeStats['7d'], 1) }}%</strong></span>
                            @else
                                <span class="text-[#4b5563] dark:text-[#D4D4D4]">7j: —</span>
                            @endif
                            @if ($monitor->uptimeStats['30d'] !== null)
                                <span class="text-[#4b5563] dark:text-[#D4D4D4]">30j: <strong class="text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($monitor->uptimeStats['30d'], 1) }}%</strong></span>
                            @else
                                <span class="text-[#4b5563] dark:text-[#D4D4D4]">30j: —</span>
                            @endif
                        @else
                            <span class="text-[#4b5563] dark:text-[#D4D4D4]">24h: —</span>
                            <span class="text-[#4b5563] dark:text-[#D4D4D4]">7j: —</span>
                            <span class="text-[#4b5563] dark:text-[#D4D4D4]">30j: —</span>
                        @endif
                    </div>
                    {{-- Colonne 3 : Barre 24 h — largeur fixe pour aligner de carte en carte --}}
                    @php
                        $barMinutes = $monitor->bar24h ?? [];
                        $barLen = (int) ($monitor->bar24hLength ?? 30);
                        if ($barLen < 1) { $barLen = 30; }
                        if (empty($barMinutes)) { $barMinutes = array_fill(0, $barLen, null); }
                    @endphp
                    <div class="shrink-0 flex items-center min-w-0 px-2 py-1 rounded border border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#f9fafb] dark:bg-[#1c1c1a] w-[140px] overflow-hidden" title="Uptime 24 h — gauche = il y a 24 h, droite = maintenant">
                        <x-status-60min-bar :minutes="$barMinutes" :length="$barLen" duration-label="24 h" :compact="true" />
                    </div>
                    {{-- Colonne 4 : Modifier / Supprimer --}}
                    <div class="flex items-center gap-2 shrink-0 ml-auto">
                        <a href="{{ route('monitors.edit', $monitor) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Modifier</a>
                        <form method="POST" action="{{ route('monitors.destroy', $monitor) }}" class="inline" onsubmit="return confirm('Supprimer ce monitor ?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-600 dark:text-red-400 hover:underline">Supprimer</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
