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
        .status-page-accent { border-color: {{ $opts['primary_color'] }} !important; }
    </style>
    @endif
</head>
<body class="{{ $themeClass }} min-h-screen">
    <div class="max-w-2xl mx-auto px-4 py-12">
        @if(!empty($opts['logo_url']))
            <div class="mb-6">
                <img src="{{ $opts['logo_url'] }}" alt="{{ $statusPage->name }}" class="h-10 w-auto max-w-[200px] object-contain object-left" loading="eager">
            </div>
        @endif
        <h1 class="text-2xl font-bold mb-2 @if(!empty($opts['primary_color'])) status-page-primary @else text-[#1b1b18] dark:text-[#EDEDEC] @endif">{{ $statusPage->name }}</h1>
        @if ($statusPage->description)
            <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-8">{{ $statusPage->description }}</p>
        @endif

        @if ($statusPage->groups->isEmpty() && $statusPage->monitors->isEmpty())
            <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun service configuré.</p>
        @else
            {{-- Section 1 : Groupes (chaque groupe avec ses monitors) --}}
            @foreach ($statusPage->groups as $group)
                <div class="rounded-lg border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#161615] p-4 mb-6">
                    <div class="flex items-center gap-2 mb-3">
                        <h2 class="text-base font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">{{ $group->name }}</h2>
                        <x-group-status :status="$group->getStatus()" />
                    </div>
                    <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-3">Tous les sites de ce groupe</p>
                    @forelse ($group->monitors as $monitor)
                        @php $lastCheck = $monitor->checks->first(); @endphp
                        <div class="flex items-center justify-between p-3 pl-4 border-l-4 rounded-sm mb-2 {{ $monitor->status === 'up' ? 'border-green-500 bg-white dark:bg-[#1c1c1a]' : ($monitor->status === 'down' ? 'border-red-500 bg-white dark:bg-[#1c1c1a]' : 'border-[#d1d5db] dark:border-[#52525b] bg-white dark:bg-[#1c1c1a]') }}">
                            <div class="flex items-center gap-3">
                                <span class="inline-block w-3 h-3 rounded-full shrink-0
                                    @if ($monitor->status === 'up') bg-green-500
                                    @elseif ($monitor->status === 'down') bg-red-500
                                    @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                    @endif
                                " title="{{ $monitor->status }}"></span>
                                <div>
                                    <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                                    @if ($lastCheck)
                                        <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-0.5">
                                            {{ $monitor->status === 'up' ? 'Opérationnel' : 'Indisponible' }}
                                            · Dernière vérif. {{ $lastCheck->checked_at->diffForHumans() }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <span class="text-sm font-medium {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }}">
                                @if ($monitor->status === 'up') Opérationnel
                                @elseif ($monitor->status === 'down') Indisponible
                                @else En attente
                                @endif
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4]">Aucun site dans ce groupe.</p>
                    @endforelse
                </div>
            @endforeach

            {{-- Section 2 : Sites ajoutés individuellement --}}
            @if (!$statusPage->monitors->isEmpty())
                <div class="rounded-lg border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#161615] p-4 mb-6">
                    <div class="flex items-center gap-2 mb-3">
                        <h2 class="text-base font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Sites ajoutés individuellement</h2>
                    </div>
                    <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-3">Ces sites sont affichés en plus des groupes ci-dessus.</p>
                    @foreach ($statusPage->monitors as $monitor)
                        @php $lastCheck = $monitor->checks->first(); @endphp
                        <div class="flex items-center justify-between p-3 pl-4 border-l-4 rounded-sm mb-2 {{ $monitor->status === 'up' ? 'border-green-500 bg-white dark:bg-[#1c1c1a]' : ($monitor->status === 'down' ? 'border-red-500 bg-white dark:bg-[#1c1c1a]' : 'border-[#d1d5db] dark:border-[#52525b] bg-white dark:bg-[#1c1c1a]') }}">
                            <div class="flex items-center gap-3">
                                <span class="inline-block w-3 h-3 rounded-full shrink-0
                                    @if ($monitor->status === 'up') bg-green-500
                                    @elseif ($monitor->status === 'down') bg-red-500
                                    @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                                    @endif
                                " title="{{ $monitor->status }}"></span>
                                <div>
                                    <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ $monitor->name }}</span>
                                    @if ($lastCheck)
                                        <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-0.5">
                                            {{ $monitor->status === 'up' ? 'Opérationnel' : 'Indisponible' }}
                                            · Dernière vérif. {{ $lastCheck->checked_at->diffForHumans() }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <span class="text-sm font-medium {{ $monitor->status === 'up' ? 'text-green-600 dark:text-green-400' : ($monitor->status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-[#4b5563] dark:text-[#D4D4D4]') }}">
                                @if ($monitor->status === 'up') Opérationnel
                                @elseif ($monitor->status === 'down') Indisponible
                                @else En attente
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
        @if(empty($opts['hide_branding']))
        <p class="text-center text-xs text-[#9ca3af] dark:text-[#6b7280] mt-12">Propulsé par {{ config('app.name') }}</p>
        @endif
    </div>
</body>
</html>
