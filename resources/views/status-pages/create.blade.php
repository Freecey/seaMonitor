@extends('layouts.app')

@section('title', 'Nouvelle status page — ' . config('app.name'))

@section('content')
    <h1 class="text-xl font-semibold mb-6 text-[#1b1b18] dark:text-[#EDEDEC]">Nouvelle status page</h1>
    <form method="POST" action="{{ route('status-pages.store') }}" class="max-w-lg space-y-4">
        @csrf
        <div>
            <label for="name" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nom</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div>
            <label for="slug" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Slug (optionnel, slug court généré si vide)</label>
            <input type="text" name="slug" id="slug" value="{{ old('slug') }}" pattern="[a-z0-9\-]+" placeholder="ma-page"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">URL publique : {{ url('/status') }}/<span id="slug-preview">…</span></p>
        </div>
        <div>
            <label for="description" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Description (optionnel)</label>
            <textarea name="description" id="description" rows="2" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">{{ old('description') }}</textarea>
        </div>
        <div class="flex items-center gap-2">
            <input type="hidden" name="is_public" value="0">
            <input type="checkbox" name="is_public" value="1" id="is_public" {{ old('is_public', true) ? 'checked' : '' }}
                class="rounded border-[#d1d5db] dark:border-[#52525b]">
            <label for="is_public" class="text-sm text-[#374151] dark:text-[#E5E7EB]">Page publique (accessible sans connexion)</label>
        </div>
        <div>
            <label for="history_minutes" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Barre d’historique</label>
            <select name="history_minutes" id="history_minutes" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                @foreach (\App\Models\StatusPage::historyMinutesOptions() as $value => $label)
                    <option value="{{ $value }}" {{ old('history_minutes', 60) == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Période affichée pour les barres de statut (groupes et sites).</p>
        </div>
        <div>
            <label for="history_bars" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nombre de barres</label>
            <select name="history_bars" id="history_bars" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                @foreach (\App\Models\StatusPage::historyBarsOptions() as $value => $label)
                    <option value="{{ $value }}" {{ old('history_bars', 60) == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Toujours le même nombre de barres, quelle que soit la durée (15, 30 ou 60).</p>
        </div>
        @if (!$groups->isEmpty())
        <div class="p-4 rounded-sm border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#1c1c1a]">
            <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-1">Inclure des groupes entiers</h2>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mb-3">Cocher un groupe affiche <strong>tous les sites</strong> de ce groupe sur la page.</p>
            <ul class="space-y-2">
                @foreach ($groups as $g)
                    <li>
                        <label class="flex items-center gap-2 text-[#1b1b18] dark:text-[#EDEDEC]">
                            <input type="checkbox" name="group_ids[]" value="{{ $g->id }}" {{ in_array($g->id, old('group_ids', [])) ? 'checked' : '' }}
                                class="rounded border-[#d1d5db] dark:border-[#52525b]">
                            {{ $g->name }} <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">({{ $g->monitors_count }} site(s))</span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>
        @endif
        <div class="p-4 rounded-sm border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#1c1c1a]">
            <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-1">Ajouter des sites individuellement</h2>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mb-3">Sélectionnez des monitors (sites) à afficher <strong>en plus</strong> de ceux des groupes ci-dessus.</p>
            @if ($monitors->isEmpty())
                <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4]">Aucun monitor. <a href="{{ route('monitors.create') }}" class="underline">Créer un monitor</a> d’abord.</p>
            @else
                <ul class="space-y-2 max-h-48 overflow-y-auto">
                    @foreach ($monitors as $m)
                        <li>
                            <label class="flex items-center gap-2 text-[#1b1b18] dark:text-[#EDEDEC]">
                                <input type="checkbox" name="monitor_ids[]" value="{{ $m->id }}" {{ in_array($m->id, old('monitor_ids', [])) ? 'checked' : '' }}
                                    class="rounded border-[#d1d5db] dark:border-[#52525b]">
                                {{ $m->name }}
                                @if ($m->monitorGroup)
                                    <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">({{ $m->monitorGroup->name }})</span>
                                @endif
                                <span class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">— {{ $m->target }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Créer</button>
            <a href="{{ route('status-pages.index') }}" class="px-4 py-2 border border-[#d1d5db] dark:border-[#52525b] rounded-sm text-sm text-[#374151] dark:text-[#EDEDEC] bg-transparent dark:bg-[#27272a] hover:bg-[#f3f4f6] dark:hover:bg-[#3f3f46]">Annuler</a>
        </div>
    </form>
@endsection
