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
<body class="{{ $themeClass }} min-h-screen font-sans antialiased">
    <div class="max-w-lg mx-auto px-4 py-16">
        @if(!empty($opts['logo_url']))
            <div class="mb-8">
                <img src="{{ $opts['logo_url'] }}" alt="{{ $statusPage->name }}" class="h-8 w-auto max-w-[140px] object-contain object-left opacity-90" loading="eager">
            </div>
        @endif
        <h1 class="text-2xl font-semibold tracking-tight mb-1 @if(!empty($opts['primary_color'])) status-page-primary @else text-[#1b1b18] dark:text-[#EDEDEC] @endif">{{ $statusPage->name }}</h1>
        @if ($statusPage->description)
            <p class="text-[#6b7280] dark:text-[#9ca3af] text-sm mb-10">{{ $statusPage->description }}</p>
        @endif

        @if ($statusPage->groups->isEmpty() && $statusPage->monitors->isEmpty())
            <p class="text-[#6b7280] dark:text-[#9ca3af] text-sm">Aucun service configuré.</p>
        @else
            <ul class="space-y-3">
                @foreach ($statusPage->groups as $group)
                    @foreach ($group->monitors as $monitor)
                        <li class="flex items-center justify-between gap-4">
                            <span class="text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                            <span class="text-sm {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#6b7280] dark:text-[#9ca3af]') }}">
                                @if ($monitor->status === 'up') Opérationnel
                                @elseif ($monitor->status === 'down') Indisponible
                                @else En attente
                                @endif
                            </span>
                        </li>
                    @endforeach
                @endforeach
                @foreach ($statusPage->monitors as $monitor)
                    <li class="flex items-center justify-between gap-4">
                        <span class="text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                        <span class="text-sm {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#6b7280] dark:text-[#9ca3af]') }}">
                            @if ($monitor->status === 'up') Opérationnel
                            @elseif ($monitor->status === 'down') Indisponible
                            @else En attente
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
        @if(empty($opts['hide_branding']))
            <p class="text-center text-[#9ca3af] dark:text-[#6b7280] text-xs mt-14">Propulsé par {{ config('app.name') }}</p>
        @endif
    </div>
</body>
</html>
