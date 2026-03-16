@php
    $opts = $statusPage->getPublicOptions();
    $themeClass = match ($opts['theme'] ?? 'auto') {
        'light' => 'bg-[#FDFDFC] text-[#1b1b18]',
        'dark' => 'bg-[#0a0a0a] text-[#EDEDEC]',
        default => 'bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC]',
    };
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
    <div class="max-w-xl mx-auto px-4 py-8">
        @if(!empty($opts['logo_url']))
            <div class="mb-4">
                <img src="{{ $opts['logo_url'] }}" alt="{{ $statusPage->name }}" class="h-8 w-auto max-w-[160px] object-contain object-left" loading="eager">
            </div>
        @endif
        <h1 class="text-xl font-bold mb-1 @if(!empty($opts['primary_color'])) status-page-primary @else text-[#1b1b18] dark:text-[#EDEDEC] @endif">{{ $statusPage->name }}</h1>
        @if ($statusPage->description)
            <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-6">{{ $statusPage->description }}</p>
        @endif

        @if ($statusPage->groups->isEmpty() && $statusPage->monitors->isEmpty())
            <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4]">Aucun service configuré.</p>
        @else
            @foreach ($statusPage->groups as $group)
                <div class="mb-4">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-[#6b7280] dark:text-[#9ca3af] mb-1.5">{{ $group->name }}</h2>
                    <ul class="space-y-0.5">
                        @foreach ($group->monitors as $monitor)
                            @php $lastCheck = $monitor->checks->first(); @endphp
                            <li class="flex items-center justify-between py-1.5 text-sm border-b border-[#e3e3e0] dark:border-[#3E3E3A] last:border-0">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full shrink-0
                                        @if ($monitor->status === 'up') bg-green-500
                                        @elseif ($monitor->status === 'down') bg-red-500
                                        @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                        @endif
                                    "></span>
                                    <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] truncate">{{ $monitor->name }}</span>
                                </div>
                                <span class="text-xs shrink-0 ml-2 {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }}">
                                    @if ($monitor->status === 'up') OK
                                    @elseif ($monitor->status === 'down') Down
                                    @else —
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            @if (!$statusPage->monitors->isEmpty())
                <div class="mb-4">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-[#6b7280] dark:text-[#9ca3af] mb-1.5">Sites</h2>
                    <ul class="space-y-0.5">
                        @foreach ($statusPage->monitors as $monitor)
                            <li class="flex items-center justify-between py-1.5 text-sm border-b border-[#e3e3e0] dark:border-[#3E3E3A] last:border-0">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full shrink-0
                                        @if ($monitor->status === 'up') bg-green-500
                                        @elseif ($monitor->status === 'down') bg-red-500
                                        @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                        @endif
                                    "></span>
                                    <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] truncate">{{ $monitor->name }}</span>
                                </div>
                                <span class="text-xs shrink-0 ml-2 {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }}">
                                    @if ($monitor->status === 'up') OK
                                    @elseif ($monitor->status === 'down') Down
                                    @else —
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif
        @if(empty($opts['hide_branding']))
            <p class="text-center text-xs text-[#9ca3af] dark:text-[#6b7280] mt-8">Propulsé par {{ config('app.name') }}</p>
        @endif
    </div>
</body>
</html>
