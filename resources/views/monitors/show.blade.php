@extends('layouts.app')

@section('title', $monitor->name . ' — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('monitors.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white hover:underline">← Monitors</a>
            <a href="{{ route('monitors.export-checks', $monitor) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white hover:underline">Exporter CSV</a>
            <a href="{{ route('monitors.downtime', $monitor) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white hover:underline">Voir les pannes</a>
            <span class="inline-block w-3 h-3 rounded-full
                @if ($monitor->status === 'up') bg-green-500
                @elseif ($monitor->status === 'down') bg-red-500
                @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                @endif
            "></span>
            <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</h1>
        </div>
        <a href="{{ route('monitors.edit', $monitor) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white hover:underline">Modifier</a>
    </div>
    <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-4">{{ $monitor->target }} — check toutes les {{ $monitor->interval_minutes }} min</p>

    @if (isset($monitor->uptimeStats) && ($monitor->uptimeStats['24h'] !== null || $monitor->uptimeStats['7d'] !== null || $monitor->uptimeStats['30d'] !== null))
        <div class="mb-6 p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
            <div class="flex gap-6 mb-3">
                @if ($monitor->uptimeStats['24h'] !== null)
                    <div>
                        <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">24 h</span>
                        <p class="text-lg font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($monitor->uptimeStats['24h'], 1) }}%</p>
                    </div>
                @endif
                @if ($monitor->uptimeStats['7d'] !== null)
                    <div>
                        <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">7 jours</span>
                        <p class="text-lg font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($monitor->uptimeStats['7d'], 1) }}%</p>
                    </div>
                @endif
                @if ($monitor->uptimeStats['30d'] !== null)
                    <div>
                        <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">30 jours</span>
                        <p class="text-lg font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ number_format($monitor->uptimeStats['30d'], 1) }}%</p>
                    </div>
                @endif
            </div>
            @if (!empty($bar24h ?? []) && ($bar24hLength ?? 0) > 0)
                <x-status-60min-bar :minutes="$bar24h" :length="$bar24hLength" duration-label="24 h" />
            @endif
        </div>
    @endif

    <div class="mb-8">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Temps de réponse</h2>
            <div class="flex rounded-sm border border-[#e3e3e0] dark:border-[#3E3E3A] overflow-hidden">
                <button type="button" id="chart-range-24h" class="chart-range-btn px-3 py-1.5 text-sm bg-[#1b1b18] dark:bg-[#3E3E3A] text-white">24 h</button>
                <button type="button" id="chart-range-7d" class="chart-range-btn px-3 py-1.5 text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:bg-[#e3e3e0] dark:hover:bg-[#3E3E3A]">7 j</button>
            </div>
        </div>
        <div class="p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]" style="min-height: 220px;">
            <canvas id="monitor-response-chart" aria-label="Graphique temps de réponse" style="display: block; width: 100%; height: 220px;"></canvas>
            @if (empty($chartData24h ?? []) && empty($chartData7d ?? []))
                <p class="text-sm text-[#6b7280] dark:text-[#9ca3af] mt-2">Aucune donnée sur 24 h ni 7 j. Les points s’afficheront après les prochains checks.</p>
            @endif
        </div>
        <script type="application/json" id="monitor-chart-data-24h">@json($chartData24h ?? [])</script>
        <script type="application/json" id="monitor-chart-data-7d">@json($chartData7d ?? [])</script>
    </div>

    <h2 class="text-lg font-semibold mb-3 text-[#1b1b18] dark:text-[#EDEDEC]">Derniers checks</h2>
    @if ($monitor->checks->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun check pour l’instant. Le premier aura lieu à {{ $monitor->next_check_at?->format('H:i') ?? 'bientôt' }}.</p>
    @else
        <ul class="border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm divide-y divide-[#e3e3e0] dark:divide-[#3E3E3A]">
            @foreach ($monitor->checks as $check)
                <li class="flex items-center justify-between px-4 py-2">
                    <span class="inline-block w-2 h-2 rounded-full {{ $check->status === 'up' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                    <span class="flex-1 mx-3 text-sm text-[#1b1b18] dark:text-[#EDEDEC]">{{ $check->checked_at->format('d/m/Y H:i:s') }}</span>
                    @if ($check->response_time_ms !== null)
                        <span class="text-sm text-[#4b5563] dark:text-[#D4D4D4]">{{ $check->response_time_ms }} ms</span>
                    @endif
                    @if ($check->status_code !== null)
                        <span class="text-sm ml-2">{{ $check->status_code }}</span>
                    @endif
                    @if ($check->error_message)
                        <span class="text-sm text-red-600 dark:text-red-400 ml-2" title="{{ $check->error_message }}">{{ Str::limit($check->error_message, 40) }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection
