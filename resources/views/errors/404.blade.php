@extends('layouts.app')

@section('title', '404 — ' . config('app.name'))

@section('content')
    <div class="max-w-xl mx-auto text-center py-12">
        <div class="text-8xl font-bold text-[#0c1445] dark:text-[#5b9bd5] opacity-20 select-none leading-none" aria-hidden="true">404</div>
        <h1 class="text-2xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-4">Cette page a pris le large</h1>
        <p class="text-[#4b5563] dark:text-[#D4D4D4] mt-2 mb-8">
            Même nos monitors ne l’ont pas trouvée. La vague a peut‑être emporté le lien — ou il n’a jamais existé.
        </p>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#0c1445] dark:bg-[#1e3a5f] text-white rounded-md font-medium hover:opacity-90 transition-opacity">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-7-4a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-7-4h6" /></svg>
                Retour à l’accueil
            </a>
            @auth
                <a href="{{ route('monitors.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-[#e3e3e0] dark:border-[#3E3E3A] text-[#1b1b18] dark:text-[#EDEDEC] rounded-md font-medium hover:bg-[#f3f4f6] dark:hover:bg-[#27272a] transition-colors">
                    Mes monitors
                </a>
            @endauth
        </div>
        <p class="text-xs text-[#9ca3af] dark:text-[#6b7280] mt-10">
            Erreur 404 — Page non trouvée
        </p>
    </div>
@endsection
