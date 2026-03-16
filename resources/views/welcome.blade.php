<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — Uptime &amp; monitoring</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|outfit:600,700" rel="stylesheet">
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
            <style>
        .font-display { font-family: 'Outfit', 'Instrument Sans', system-ui, sans-serif; }
        .hero-gradient { background: linear-gradient(135deg, #0c1445 0%, #1a237e 35%, #0d47a1 70%, #01579b 100%); }
        .dark .hero-gradient { background: linear-gradient(135deg, #0a0a12 0%, #0f172a 40%, #0c1445 100%); }
        .pulse-dot { animation: pulse-dot 2.5s ease-in-out infinite; }
        @keyframes pulse-dot { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.6; transform: scale(1.08); } }
        .status-bar-segment { width: 100%; height: 8px; border-radius: 2px; }
            </style>
    </head>
<body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] min-h-screen antialiased">
    <header class="border-b border-[#e3e3e0] dark:border-[#3E3E3A] bg-white/80 dark:bg-[#161615]/90 backdrop-blur-sm sticky top-0 z-10">
        <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2 hover:opacity-90 transition-opacity">
                <img src="{{ asset('seamonitor-logo.png') }}" alt="{{ config('app.name') }}" class="h-8 w-auto" width="120" height="32">
            </a>
            <nav class="flex items-center gap-4">
                    @auth
                    <a href="{{ route('dashboard') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white font-medium">Dashboard</a>
                    @else
                    <a href="{{ route('login') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Connexion</a>
                    <a href="{{ route('register') }}" class="text-sm px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-md font-medium hover:opacity-90 transition-opacity">Créer un compte</a>
                    @endauth
                </nav>
        </div>
        </header>

    <main>
        {{-- Hero --}}
        <section class="hero-gradient text-white px-4 py-16 md:py-24 overflow-hidden">
            <div class="max-w-4xl mx-auto relative">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-10">
                    <div class="relative z-10">
                        <h1 class="font-display font-bold text-3xl md:text-4xl lg:text-5xl tracking-tight text-white/98 mb-4">
                            Vos sites sous surveillance.<br>
                            <span class="text-emerald-300/95">Tranquillité d’esprit.</span>
                        </h1>
                        <p class="text-lg md:text-xl text-white/80 max-w-xl mb-8 leading-relaxed">
                            Uptime, alertes et pages de statut publics. HTTP, ping, port, mot-clé — tout en un tableau de bord simple.
                        </p>
                        @guest
                            <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-white text-[#0c1445] font-semibold rounded-lg hover:bg-white/95 transition-colors shadow-lg">
                                Démarrer gratuitement
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </a>
                        @else
                            <a href="{{ route('monitors.index') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-white text-[#0c1445] font-semibold rounded-lg hover:bg-white/95 transition-colors shadow-lg">
                                Voir mes monitors
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </a>
                        @endguest
                    </div>
                    {{-- Mini "status bars" visuel --}}
                    <div class="hidden md:flex flex-col gap-3 w-48 lg:w-56 opacity-90">
                        @foreach ([['label' => 'Site A', 'pct' => 100], ['label' => 'Site B', 'pct' => 98], ['label' => 'API', 'pct' => 100]] as $i => $row)
                            <div class="flex items-center gap-3">
                                <span class="pulse-dot w-2.5 h-2.5 rounded-full bg-emerald-400 shrink-0" style="animation-delay: {{ $i * 0.3 }}s"></span>
                                <div class="flex-1 flex gap-0.5 h-2">
                                    @for ($j = 0; $j < 20; $j++)
                                        <span class="status-bar-segment {{ $j < round($row['pct'] / 5) ? 'bg-emerald-400' : 'bg-white/20' }}"></span>
                                    @endfor
                                </div>
                                <span class="text-sm font-medium text-white/90 w-8">{{ $row['pct'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- Fonctionnalités --}}
        <section class="px-4 py-16 md:py-20 bg-[#f8f9fa] dark:bg-[#111]">
            <div class="max-w-4xl mx-auto">
                <h2 class="font-display font-bold text-2xl md:text-3xl text-[#1b1b18] dark:text-[#EDEDEC] text-center mb-12">
                    Tout pour garder un œil sur vos services
                </h2>
                <ul class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <li class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                        <span class="inline-flex w-10 h-10 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 text-lg font-bold">✓</span>
                        <h3 class="font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-3">Monitors</h3>
                        <p class="text-sm text-[#6b7280] dark:text-[#9ca3af] mt-1">HTTP(S), ping, port TCP, vérification de mot-clé. Retries et intervalle configurables.</p>
                    </li>
                    <li class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                        <span class="inline-flex w-10 h-10 items-center justify-center rounded-lg bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 text-lg font-bold">◉</span>
                        <h3 class="font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-3">Alertes</h3>
                        <p class="text-sm text-[#6b7280] dark:text-[#9ca3af] mt-1">Email en cas de down ou de retour en ligne. Webhooks Slack, Discord ou générique.</p>
                    </li>
                    <li class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                        <span class="inline-flex w-10 h-10 items-center justify-center rounded-lg bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 text-lg font-bold">▣</span>
                        <h3 class="font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-3">Status pages</h3>
                        <p class="text-sm text-[#6b7280] dark:text-[#9ca3af] mt-1">Pages publiques avec barres d’uptime, groupes et historique sur 24 h à 30 j.</p>
                    </li>
                    <li class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                        <span class="inline-flex w-10 h-10 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 text-lg font-bold">⚙</span>
                        <h3 class="font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-3">Avancé</h3>
                        <p class="text-sm text-[#6b7280] dark:text-[#9ca3af] mt-1">Certificat SSL, ignore TLS, retries avant alerte. API pour intégrer à vos outils.</p>
                        </li>
                    </ul>
                </div>
        </section>

        {{-- CTA final --}}
        <section class="px-4 py-14 border-t border-[#e3e3e0] dark:border-[#3E3E3A]">
            <div class="max-w-4xl mx-auto text-center">
                <p class="text-[#6b7280] dark:text-[#9ca3af] text-sm mb-6">
                    {{ config('app.name') }} — monitoring uptime simple et fiable.
                </p>
                @guest
                    <a href="{{ route('login') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white underline underline-offset-2">Déjà un compte ? Se connecter</a>
                @endguest
                </div>
        </section>
            </main>
    </body>
</html>
