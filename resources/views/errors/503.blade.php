<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maintenance — {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] min-h-screen flex flex-col items-center justify-center px-4">
    <div class="max-w-md w-full text-center">
        <a href="{{ url('/') }}" class="inline-block mb-8">
            <img src="{{ asset('seamonitor-logo.png') }}" alt="{{ config('app.name') }}" class="h-10 w-auto mx-auto opacity-90">
        </a>
        <div class="p-6 rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#161615]">
            <p class="text-6xl font-bold text-[#0c1445] dark:text-[#5b9bd5] opacity-20" aria-hidden="true">503</p>
            <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-2">Maintenance en cours</h1>
            <p class="text-[#4b5563] dark:text-[#D4D4D4] mt-2 text-sm">
                Nous mettons à jour le service. Revenez dans quelques instants — nos monitors reprendront le travail dès que possible.
            </p>
            <a href="{{ url('/') }}" class="inline-block mt-6 px-4 py-2 bg-[#1b1b18] dark:bg-[#3E3E3A] text-white rounded-sm text-sm font-medium hover:opacity-90 transition-opacity">
                Réessayer
            </a>
        </div>
        <p class="text-xs text-[#9ca3af] dark:text-[#6b7280] mt-6">Service temporairement indisponible</p>
    </div>
</body>
</html>
