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
    <div class="max-w-2xl mx-auto px-4 py-10">
        @if(!empty($opts['logo_url']))
            <div class="mb-5">
                <img src="{{ $opts['logo_url'] }}" alt="{{ $statusPage->name }}" class="h-9 w-auto max-w-[180px] object-contain object-left" loading="eager">
            </div>
        @endif
        <h1 class="text-2xl font-bold mb-1 @if(!empty($opts['primary_color'])) status-page-primary @else text-[#1b1b18] dark:text-[#EDEDEC] @endif">{{ $statusPage->name }}</h1>
        @if ($statusPage->description)
            <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-6">{{ $statusPage->description }}</p>
        @endif

        <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-4">Historique sur {{ $durationLabel }} — vert = opérationnel, rouge = indisponible, gris = pas de donnée.</p>

        @if ($statusPage->groups->isEmpty() && $statusPage->monitors->isEmpty())
            <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun service configuré.</p>
        @else
            @foreach ($statusPage->groups as $group)
                <div class="rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#161615] p-4 mb-5">
                    <div class="flex items-center gap-2 mb-3">
                        <h2 class="text-base font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">{{ $group->name }}</h2>
                        <x-group-status :status="$group->getStatus()" />
                    </div>
                    @forelse ($group->monitors as $monitor)
                        @php
                            $lastCheck = $monitor->checks->first();
                            $barMinutes = $lastHistoryByMonitor[$monitor->id] ?? [];
                        @endphp
                        <div class="py-3 px-3 rounded-sm bg-white dark:bg-[#1c1c1a] border border-[#e3e3e0] dark:border-[#3E3E3A] mb-2 last:mb-0">
                            <div class="flex items-center gap-3 flex-wrap">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0
                                    @if ($monitor->status === 'up') bg-green-500
                                    @elseif ($monitor->status === 'down') bg-red-500
                                    @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                    @endif
                                "></span>
                                <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                                @if ($lastCheck)
                                    <span class="text-xs text-[#6b7280] dark:text-[#9ca3af]">Dernière vérif. {{ $lastCheck->checked_at->diffForHumans() }}</span>
                                    @if ($monitor->status === 'up' && $lastCheck->response_time_ms !== null)
                                        <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">{{ $lastCheck->response_time_ms }} ms</span>
                                    @endif
                                @endif
                                <span class="text-xs font-medium ml-auto {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }}">
                                    @if ($monitor->status === 'up') Opérationnel
                                    @elseif ($monitor->status === 'down') Indisponible
                                    @else En attente
                                    @endif
                                </span>
                            </div>
                            <x-status-60min-bar :minutes="$barMinutes" :length="$historyBars" :duration-label="$durationLabel" />
                        </div>
                    @empty
                        <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4]">Aucun site dans ce groupe.</p>
                    @endforelse
                </div>
            @endforeach

            @if (!$statusPage->monitors->isEmpty())
                <div class="rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#161615] p-4 mb-5">
                    <h2 class="text-base font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-3">Sites</h2>
                    @foreach ($statusPage->monitors as $monitor)
                        @php
                            $lastCheck = $monitor->checks->first();
                            $barMinutes = $lastHistoryByMonitor[$monitor->id] ?? [];
                        @endphp
                        <div class="py-3 px-3 rounded-sm bg-white dark:bg-[#1c1c1a] border border-[#e3e3e0] dark:border-[#3E3E3A] mb-2 last:mb-0">
                            <div class="flex items-center gap-3 flex-wrap">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0
                                    @if ($monitor->status === 'up') bg-green-500
                                    @elseif ($monitor->status === 'down') bg-red-500
                                    @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                    @endif
                                "></span>
                                <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                                @if ($lastCheck)
                                    <span class="text-xs text-[#6b7280] dark:text-[#9ca3af]">Dernière vérif. {{ $lastCheck->checked_at->diffForHumans() }}</span>
                                    @if ($monitor->status === 'up' && $lastCheck->response_time_ms !== null)
                                        <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">{{ $lastCheck->response_time_ms }} ms</span>
                                    @endif
                                @endif
                                <span class="text-xs font-medium ml-auto {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }}">
                                    @if ($monitor->status === 'up') Opérationnel
                                    @elseif ($monitor->status === 'down') Indisponible
                                    @else En attente
                                    @endif
                                </span>
                            </div>
                            <x-status-60min-bar :minutes="$barMinutes" :length="$historyBars" :duration-label="$durationLabel" />
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
        @if(empty($opts['hide_branding']))
            <p class="text-center text-xs text-[#9ca3af] dark:text-[#6b7280] mt-10">Propulsé par {{ config('app.name') }}</p>
        @endif
    </div>
</body>
</html>
