@extends('layouts.app')

@section('title', 'Modifier ' . $statusPage->name . ' — ' . config('app.name'))

@section('content')
    <h1 class="text-xl font-semibold mb-6 text-[#1b1b18] dark:text-[#EDEDEC]">Modifier la status page</h1>
    <form method="POST" action="{{ route('status-pages.update', $statusPage) }}" class="max-w-lg space-y-4">
        @csrf
        @method('PATCH')
        <div>
            <label for="name" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nom</label>
            <input type="text" name="name" id="name" value="{{ old('name', $statusPage->name) }}" required
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div>
            <label for="slug" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Slug</label>
            <input type="text" name="slug" id="slug" value="{{ old('slug', $statusPage->slug) }}" pattern="[a-z0-9\-]+"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">URL : {{ url('/status') }}/{{ $statusPage->slug }}</p>
        </div>
        <div>
            <label for="description" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Description</label>
            <textarea name="description" id="description" rows="2" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">{{ old('description', $statusPage->description) }}</textarea>
        </div>
        <div class="flex items-center gap-2">
            <input type="hidden" name="is_public" value="0">
            <input type="checkbox" name="is_public" value="1" id="is_public" {{ old('is_public', $statusPage->is_public) ? 'checked' : '' }}
                class="rounded border-[#d1d5db] dark:border-[#52525b]">
            <label for="is_public" class="text-sm text-[#374151] dark:text-[#E5E7EB]">Page publique</label>
        </div>
        <div>
            <label for="history_minutes" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Barre d’historique</label>
            <select name="history_minutes" id="history_minutes" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                @foreach (\App\Models\StatusPage::historyMinutesOptions() as $value => $label)
                    <option value="{{ $value }}" {{ old('history_minutes', $statusPage->history_minutes ?? 60) == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Période affichée pour les barres de statut (groupes et sites).</p>
        </div>
        <div>
            <label for="history_bars" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nombre de barres</label>
            <select name="history_bars" id="history_bars" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                @foreach (\App\Models\StatusPage::historyBarsOptions() as $value => $label)
                    <option value="{{ $value }}" {{ old('history_bars', $statusPage->history_bars ?? 60) == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Toujours le même nombre de barres, quelle que soit la durée (15, 30 ou 60).</p>
        </div>

        @php $opts = $statusPage->getPublicOptions(); @endphp
        <div class="p-4 rounded-sm border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#1c1c1a] space-y-4">
            <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Apparence de la page publique</h2>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4]">Personnalisez l’affichage de la page partagée ({{ url('/status') }}/{{ $statusPage->slug }}).</p>
            <div>
                <label for="public_options_template" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Modèle de page</label>
                <select name="public_options[template]" id="public_options_template" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                    @foreach (\App\Models\StatusPage::publicTemplateOptions() as $value => $label)
                        <option value="{{ $value }}" {{ old('public_options.template', $opts['template'] ?? 'default') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Classique : cartes · Tableau de bord : barres et infos · Tableau de bord compact : grille 5–6 par ligne · Compact : liste · Minimal : épuré.</p>
            </div>
            <div>
                <label for="public_options_theme" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Thème</label>
                <select name="public_options[theme]" id="public_options_theme" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                    <option value="auto" {{ old('public_options.theme', $opts['theme'] ?? 'auto') === 'auto' ? 'selected' : '' }}>Automatique (suit le système)</option>
                    <option value="light" {{ old('public_options.theme', $opts['theme'] ?? 'auto') === 'light' ? 'selected' : '' }}>Clair</option>
                    <option value="dark" {{ old('public_options.theme', $opts['theme'] ?? 'auto') === 'dark' ? 'selected' : '' }}>Sombre</option>
                </select>
            </div>
            <div>
                <label for="public_options_primary_color" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Couleur d’accent (optionnel)</label>
                <input type="text" name="public_options[primary_color]" id="public_options_primary_color" value="{{ old('public_options.primary_color', $opts['primary_color'] ?? '') }}" placeholder="#0c1445" maxlength="7" pattern="#[0-9A-Fa-f]{6}"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Code hexadécimal (ex. #0c1445) pour le titre et les accents.</p>
            </div>
            <div>
                <label for="public_options_logo_url" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">URL du logo (optionnel)</label>
                <input type="url" name="public_options[logo_url]" id="public_options_logo_url" value="{{ old('public_options.logo_url', $opts['logo_url'] ?? '') }}" placeholder="https://…"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Image affichée en en-tête de la page publique.</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="hidden" name="public_options[hide_branding]" value="0">
                <input type="checkbox" name="public_options[hide_branding]" id="public_options_hide_branding" value="1" {{ old('public_options.hide_branding', $opts['hide_branding'] ?? false) ? 'checked' : '' }}
                    class="rounded border-[#d1d5db] dark:border-[#52525b]">
                <label for="public_options_hide_branding" class="text-sm text-[#374151] dark:text-[#E5E7EB]">Masquer « Propulsé par {{ config('app.name') }} » en bas de page</label>
            </div>
        </div>

        @if (!$groups->isEmpty())
        <div class="p-4 rounded-sm border-2 border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#fafafa] dark:bg-[#1c1c1a]">
            <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-1">Inclure des groupes entiers</h2>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mb-3">Cocher un groupe affiche <strong>tous les sites</strong> de ce groupe sur la page.</p>
            <ul class="space-y-2">
                @foreach ($groups as $g)
                    <li>
                        <label class="flex items-center gap-2 text-[#1b1b18] dark:text-[#EDEDEC]">
                            <input type="checkbox" name="group_ids[]" value="{{ $g->id }}" {{ in_array($g->id, old('group_ids', $statusPage->groups->pluck('id')->all())) ? 'checked' : '' }}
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
            @php $selectedIds = old('monitor_ids', $statusPage->monitors->pluck('id')->all()); @endphp
            <ul class="space-y-2 max-h-48 overflow-y-auto">
                @foreach ($monitors as $m)
                    <li>
                        <label class="flex items-center gap-2 text-[#1b1b18] dark:text-[#EDEDEC]">
                            <input type="checkbox" name="monitor_ids[]" value="{{ $m->id }}" {{ in_array($m->id, $selectedIds) ? 'checked' : '' }}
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
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Enregistrer</button>
            <a href="{{ route('status-pages.index') }}" class="px-4 py-2 border border-[#d1d5db] dark:border-[#52525b] rounded-sm text-sm text-[#374151] dark:text-[#EDEDEC] bg-transparent dark:bg-[#27272a] hover:bg-[#f3f4f6] dark:hover:bg-[#3f3f46]">Annuler</a>
        </div>
    </form>
@endsection
