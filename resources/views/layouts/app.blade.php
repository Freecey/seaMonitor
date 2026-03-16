<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] min-h-screen">
    <nav class="border-b border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#161615]">
        <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between">
            @if (Route::is('dashboard') || Route::is('monitors.index'))
                <a href="/" class="flex items-center gap-2 hover:opacity-90 transition-opacity">
                    <img src="{{ asset('seamonitor-logo.png') }}" alt="{{ config('app.name') }}" class="h-8 w-auto" width="120" height="32">
                </a>
            @else
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 hover:opacity-90 transition-opacity">
                    <img src="{{ asset('seamonitor-logo.png') }}" alt="{{ config('app.name') }}" class="h-8 w-auto" width="120" height="32">
                </a>
            @endif
            <div class="flex items-center gap-4">
                @auth
                    <a href="{{ route('monitors.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Monitors</a>
                    <a href="{{ route('monitor-groups.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Groupes</a>
                    <a href="{{ route('tags.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Tags</a>
                    <a href="{{ route('status-pages.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Status pages</a>
                    <a href="{{ route('api-docs.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Doc API</a>
                    <a href="{{ route('api-tokens.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Tokens API</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Déconnexion</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Connexion</a>
                    <a href="{{ route('register') }}" class="text-sm px-3 py-1.5 border border-[#d1d5db] dark:border-[#52525b] text-[#1b1b18] dark:text-[#EDEDEC] rounded-sm hover:bg-[#f3f4f6] dark:hover:bg-[#27272a]">Inscription</a>
                @endauth
            </div>
        </div>
    </nav>
    <main class="max-w-4xl mx-auto px-4 py-8">
        @if (session('status'))
            <p class="mb-4 text-sm text-green-600 dark:text-green-400">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="mb-4 text-sm text-red-600 dark:text-red-400 list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
