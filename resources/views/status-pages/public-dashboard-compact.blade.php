@php
    $opts = $statusPage->getPublicOptions();
    $themeClass = match ($opts['theme'] ?? 'auto') {
        'light' => 'bg-[#FDFDFC] text-[#1b1b18]',
        'dark' => 'bg-[#0a0a0a] text-[#EDEDEC]',
        default => 'bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC]',
    };
    $historyBars = $historyBars ?? 30;
    $durationLabel = $durationLabel ?? 'Il y a 1 h';
    $lastHistoryByMonitor = $lastHistoryByMonitor ?? [];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if(($opts['theme'] ?? 'auto') === 'dark') class="dark" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $statusPage->name }} — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @if(!empty($opts['primary_color']))
    <style>
        .status-page-primary { color: {{ $opts['primary_color'] }} !important; }
    </style>
    @endif
</head>
<body class="{{ $themeClass }} min-h-screen">
    <div class="max-w-6xl mx-auto px-4 py-8">
        @if(!empty($opts['logo_url']))
            <div class="mb-4">
                <img src="{{ $opts['logo_url'] }}" alt="{{ $statusPage->name }}" class="h-8 w-auto max-w-[160px] object-contain object-left" loading="eager">
            </div>
        @endif
        <h1 class="text-xl font-bold mb-1 @if(!empty($opts['primary_color'])) status-page-primary @else text-[#1b1b18] dark:text-[#EDEDEC] @endif">{{ $statusPage->name }}</h1>
        @if ($statusPage->description)
            <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-4">{{ $statusPage->description }}</p>
        @endif

        <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-3">Historique sur {{ $durationLabel }} — vert = opérationnel, rouge = indisponible.</p>

        @if ($statusPage->groups->isEmpty() && $statusPage->monitors->isEmpty())
            <p class="text-[#4b5563] dark:text-[#D4D4D4] text-sm">Aucun service configuré.</p>
        @else
            @foreach ($statusPage->groups as $group)
                <div class="mb-5">
                    <div class="flex items-center gap-2 mb-2">
                        <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">{{ $group->name }}</h2>
                        <x-group-status :status="$group->getStatus()" />
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-2">
                        @forelse ($group->monitors as $monitor)
                            @php
                                $lastCheck = $monitor->checks->first();
                                $barMinutes = $lastHistoryByMonitor[$monitor->id] ?? [];
                                $barLen = in_array($historyBars, [15, 30, 60], true) ? $historyBars : 30;
                                $upCount = 0;
                                foreach (range(0, $barLen - 1) as $i) {
                                    if (($barMinutes[$i] ?? null) === 'up') { $upCount++; }
                                }
                                $uptimePct = $barLen > 0 ? round($upCount / $barLen * 100, 1) : null;
                                $compactBarLength = 15;
                                $barMinutesCompact = $barMinutes;
                                if ($barLen > 15) {
                                    $step = $barLen / 15;
                                    $barMinutesCompact = [];
                                    for ($b = 0; $b < 15; $b++) {
                                        $start = (int) floor($b * $step);
                                        $end = min((int) floor(($b + 1) * $step), $barLen) - 1;
                                        $worst = null;
                                        for ($idx = $start; $idx <= $end; $idx++) {
                                            $s = $barMinutes[$idx] ?? null;
                                            if ($s === 'down') { $worst = 'down'; break; }
                                            if ($s === 'degraded' && $worst !== 'down') { $worst = 'degraded'; }
                                            if ($s === 'up' && $worst === null) { $worst = 'up'; }
                                        }
                                        $barMinutesCompact[$b] = $worst;
                                    }
                                }
                            @endphp
                            <div class="rounded-md border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#1c1c1a] p-2.5 min-w-0">
                                <div class="flex items-center gap-1.5 mb-1.5">
                                    <span class="w-2 h-2 rounded-full shrink-0
                                        @if ($monitor->status === 'up') bg-green-500
                                        @elseif ($monitor->status === 'down') bg-red-500
                                        @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                        @endif
                                    "></span>
                                    <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] text-sm truncate" title="{{ $monitor->name }}">{{ $monitor->name }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-1 text-xs text-[#6b7280] dark:text-[#9ca3af] mb-1">
                                    @if ($lastCheck)
                                        <span title="Dernière vérif.">{{ $lastCheck->checked_at->diffForHumans() }}</span>
                                        @if ($monitor->status === 'up' && $lastCheck->response_time_ms !== null)
                                            <span>{{ $lastCheck->response_time_ms }} ms</span>
                                        @else
                                            <span class="{{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }} font-medium">
                                                @if ($monitor->status === 'up') OK
                                                @elseif ($monitor->status === 'down') Down
                                                @else —
                                                @endif
                                            </span>
                                        @endif
                                    @else
                                        <span>—</span>
                                        <span class="text-[#4b5563] dark:text-[#D4D4D4]">—</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-1" role="img" aria-label="Uptime {{ $uptimePct !== null ? $uptimePct . '%' : '—' }} sur {{ $durationLabel }}">
                                    @if ($uptimePct !== null)
                                        <span class="shrink-0 text-xs font-medium px-1.5 py-0.5 rounded bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300" title="Uptime sur {{ $durationLabel }}">{{ $uptimePct }}%</span>
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <x-status-60min-bar :minutes="$barMinutesCompact" :length="$compactBarLength" :duration-label="$durationLabel" :compact="true" />
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] col-span-full">Aucun site dans ce groupe.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach

            @if (!$statusPage->monitors->isEmpty())
                <div class="mb-5">
                    <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-2">Sites</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-2">
                        @foreach ($statusPage->monitors as $monitor)
                            @php
                                $lastCheck = $monitor->checks->first();
                                $barMinutes = $lastHistoryByMonitor[$monitor->id] ?? [];
                                $barLen = in_array($historyBars, [15, 30, 60], true) ? $historyBars : 30;
                                $upCount = 0;
                                foreach (range(0, $barLen - 1) as $i) {
                                    if (($barMinutes[$i] ?? null) === 'up') { $upCount++; }
                                }
                                $uptimePct = $barLen > 0 ? round($upCount / $barLen * 100, 1) : null;
                                $compactBarLength = 15;
                                $barMinutesCompact = $barMinutes;
                                if ($barLen > 15) {
                                    $step = $barLen / 15;
                                    $barMinutesCompact = [];
                                    for ($b = 0; $b < 15; $b++) {
                                        $start = (int) floor($b * $step);
                                        $end = min((int) floor(($b + 1) * $step), $barLen) - 1;
                                        $worst = null;
                                        for ($idx = $start; $idx <= $end; $idx++) {
                                            $s = $barMinutes[$idx] ?? null;
                                            if ($s === 'down') { $worst = 'down'; break; }
                                            if ($s === 'degraded' && $worst !== 'down') { $worst = 'degraded'; }
                                            if ($s === 'up' && $worst === null) { $worst = 'up'; }
                                        }
                                        $barMinutesCompact[$b] = $worst;
                                    }
                                }
                            @endphp
                            <div class="rounded-md border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#1c1c1a] p-2.5 min-w-0">
                                <div class="flex items-center gap-1.5 mb-1.5">
                                    <span class="w-2 h-2 rounded-full shrink-0
                                        @if ($monitor->status === 'up') bg-green-500
                                        @elseif ($monitor->status === 'down') bg-red-500
                                        @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                        @endif
                                    "></span>
                                    <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] text-sm truncate" title="{{ $monitor->name }}">{{ $monitor->name }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-1 text-xs text-[#6b7280] dark:text-[#9ca3af] mb-1">
                                    @if ($lastCheck)
                                        <span title="Dernière vérif.">{{ $lastCheck->checked_at->diffForHumans() }}</span>
                                        @if ($monitor->status === 'up' && $lastCheck->response_time_ms !== null)
                                            <span>{{ $lastCheck->response_time_ms }} ms</span>
                                        @else
                                            <span class="{{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }} font-medium">
                                                @if ($monitor->status === 'up') OK
                                                @elseif ($monitor->status === 'down') Down
                                                @else —
                                                @endif
                                            </span>
                                        @endif
                                    @else
                                        <span>—</span>
                                        <span class="text-[#4b5563] dark:text-[#D4D4D4]">—</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-1" role="img" aria-label="Uptime {{ $uptimePct !== null ? $uptimePct . '%' : '—' }} sur {{ $durationLabel }}">
                                    @if ($uptimePct !== null)
                                        <span class="shrink-0 text-xs font-medium px-1.5 py-0.5 rounded bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300" title="Uptime sur {{ $durationLabel }}">{{ $uptimePct }}%</span>
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <x-status-60min-bar :minutes="$barMinutesCompact" :length="$compactBarLength" :duration-label="$durationLabel" :compact="true" />
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
        @if(empty($opts['hide_branding']))
            <p class="text-center text-xs text-[#9ca3af] dark:text-[#6b7280] mt-8">Propulsé par {{ config('app.name') }}</p>
        @endif
    </div>
</body>
</html>
