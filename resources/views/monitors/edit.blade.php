@extends('layouts.app')

@section('title', 'Modifier ' . $monitor->name . ' — ' . config('app.name'))

@section('content')
    <h1 class="text-xl font-semibold mb-6 text-[#1b1b18] dark:text-[#EDEDEC]">Modifier le monitor</h1>
    <form method="POST" action="{{ route('monitors.update', $monitor) }}" class="max-w-lg space-y-4">
        @csrf
        @method('PATCH')
        <div>
            <label for="name" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nom</label>
            <input type="text" name="name" id="name" value="{{ old('name', $monitor->name) }}" required
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div>
            <label for="monitor_group_id" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Groupe</label>
            <select name="monitor_group_id" id="monitor_group_id" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                <option value="">— Aucun —</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" {{ old('monitor_group_id', $monitor->monitor_group_id) == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-2 text-[#374151] dark:text-[#E5E7EB]">Tags</label>
            @if ($tags->isEmpty())
                <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4]"><a href="{{ route('tags.create') }}" class="underline">Créer un tag</a></p>
            @else
                <ul class="space-y-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm p-3 bg-white dark:bg-[#161615] max-h-32 overflow-y-auto">
                    @foreach ($tags as $tag)
                        <li>
                            <label class="flex items-center gap-2 text-[#1b1b18] dark:text-[#EDEDEC]">
                                <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" {{ in_array($tag->id, old('tag_ids', $monitor->tags->pluck('id')->all())) ? 'checked' : '' }}
                                    class="rounded border-[#d1d5db] dark:border-[#52525b]">
                                {{ $tag->name }}
                            </label>
                        </li>
                    @endforeach
                </ul>
                <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1"><a href="{{ route('tags.index') }}" class="underline">Gérer les tags</a></p>
            @endif
        </div>
        <div>
            <label for="type" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Type</label>
            <select name="type" id="type" class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                <option value="http" {{ old('type', $monitor->type) === 'http' ? 'selected' : '' }}>HTTP(S)</option>
                <option value="keyword" {{ old('type', $monitor->type) === 'keyword' ? 'selected' : '' }}>HTTP + mot-clé</option>
                <option value="ping" {{ old('type', $monitor->type) === 'ping' ? 'selected' : '' }}>Ping ICMP</option>
                <option value="port" {{ old('type', $monitor->type) === 'port' ? 'selected' : '' }}>Port TCP</option>
            </select>
        </div>
        <div id="target-wrapper">
            <label for="target" id="target-label" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">URL</label>
            <input type="text" name="target" id="target" value="{{ old('target', $monitor->target) }}" required
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div id="port-field" style="{{ old('type', $monitor->type) === 'port' ? '' : 'display:none' }}">
            <label for="port" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Port</label>
            <input type="number" name="port" id="port" value="{{ old('port', $monitor->port) }}" min="1" max="65535" placeholder="443"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div id="keyword-field" style="{{ old('type', $monitor->type) === 'keyword' ? '' : 'display:none' }}">
            <label for="expected_keyword" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Mot-clé attendu</label>
            <input type="text" name="expected_keyword" id="expected_keyword" value="{{ old('expected_keyword', $monitor->expected_keyword) }}"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div>
            <label for="interval_minutes" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Intervalle (minutes)</label>
            <input type="number" name="interval_minutes" id="interval_minutes" value="{{ old('interval_minutes', $monitor->interval_minutes) }}" min="1" max="1440"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div>
            <label for="retries" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nombre de retries</label>
            <input type="number" name="retries" id="retries" value="{{ old('retries', $monitor->retries ?? 0) }}" min="0" max="10"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">Tentatives avant de marquer down et d’envoyer une alerte (0 = immédiat)</p>
        </div>
        <div>
            <label for="retry_interval_seconds" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Intervalle entre retries (secondes)</label>
            <input type="number" name="retry_interval_seconds" id="retry_interval_seconds" value="{{ old('retry_interval_seconds', $monitor->retry_interval_seconds ?? 60) }}" min="10" max="600"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div>
            <label for="timeout_seconds" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Timeout (secondes)</label>
            <input type="number" name="timeout_seconds" id="timeout_seconds" value="{{ old('timeout_seconds', $monitor->timeout_seconds ?? 15) }}" min="5" max="120"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div id="http-code-field">
            <label for="expected_status_code" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Code HTTP attendu</label>
            <input type="number" name="expected_status_code" id="expected_status_code" value="{{ old('expected_status_code', $monitor->expected_status_code ?? 200) }}" min="100" max="599"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div>
            <label for="webhook_url" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Webhook (optionnel)</label>
            <input type="url" name="webhook_url" id="webhook_url" value="{{ old('webhook_url', $monitor->webhook_url) }}" placeholder="https://"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            <select name="webhook_type" id="webhook_type" class="mt-2 w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                <option value="generic" {{ old('webhook_type', $monitor->webhook_type ?? 'generic') === 'generic' ? 'selected' : '' }}>Générique (JSON)</option>
                <option value="slack" {{ old('webhook_type', $monitor->webhook_type) === 'slack' ? 'selected' : '' }}>Slack</option>
                <option value="discord" {{ old('webhook_type', $monitor->webhook_type) === 'discord' ? 'selected' : '' }}>Discord</option>
            </select>
        </div>
        <div class="space-y-2">
            <p class="text-sm font-medium text-[#374151] dark:text-[#E5E7EB]">Alertes email</p>
            <label class="flex items-center gap-2 text-[#374151] dark:text-[#E5E7EB]">
                <input type="hidden" name="notify_on_down" value="0">
                <input type="checkbox" name="notify_on_down" value="1" {{ old('notify_on_down', $monitor->notify_on_down) ? 'checked' : '' }}
                    class="rounded border-[#d1d5db] dark:border-[#52525b] text-[#1b1b18] dark:bg-[#27272a] dark:checked:bg-[#52525b]">
                <span class="text-sm">Alerter quand le monitor est down</span>
            </label>
            <label class="flex items-center gap-2 text-[#374151] dark:text-[#E5E7EB]">
                <input type="hidden" name="notify_on_recovery" value="0">
                <input type="checkbox" name="notify_on_recovery" value="1" {{ old('notify_on_recovery', $monitor->notify_on_recovery) ? 'checked' : '' }}
                    class="rounded border-[#d1d5db] dark:border-[#52525b] text-[#1b1b18] dark:bg-[#27272a] dark:checked:bg-[#52525b]">
                <span class="text-sm">Alerter quand le monitor est de nouveau en ligne</span>
            </label>
        </div>
        <div class="border-t border-[#e3e3e0] dark:border-[#3E3E3A] pt-4 mt-4">
            <p class="text-sm font-medium text-[#374151] dark:text-[#E5E7EB] mb-3">Avancé</p>
            <div class="space-y-3">
                <label class="flex items-center gap-2 text-[#374151] dark:text-[#E5E7EB]">
                    <input type="hidden" name="notify_cert_expiry" value="0">
                    <input type="checkbox" name="notify_cert_expiry" value="1" id="notify_cert_expiry" {{ old('notify_cert_expiry', $monitor->notify_cert_expiry ?? false) ? 'checked' : '' }}
                        class="rounded border-[#d1d5db] dark:border-[#52525b] text-[#1b1b18] dark:bg-[#27272a] dark:checked:bg-[#52525b]">
                    <span class="text-sm">Alerter avant l’expiration du certificat SSL (HTTPS)</span>
                </label>
                <div id="cert-expiry-days-wrapper" style="{{ old('notify_cert_expiry', $monitor->notify_cert_expiry ?? false) ? '' : 'display:none' }}">
                    <label for="cert_expiry_days" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Alerter si expiration dans (jours)</label>
                    <input type="number" name="cert_expiry_days" id="cert_expiry_days" value="{{ old('cert_expiry_days', $monitor->cert_expiry_days ?? 14) }}" min="1" max="90"
                        class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
                </div>
                <label class="flex items-center gap-2 text-[#374151] dark:text-[#E5E7EB]">
                    <input type="hidden" name="ignore_ssl_errors" value="0">
                    <input type="checkbox" name="ignore_ssl_errors" value="1" {{ old('ignore_ssl_errors', $monitor->ignore_ssl_errors ?? false) ? 'checked' : '' }}
                        class="rounded border-[#d1d5db] dark:border-[#52525b] text-[#1b1b18] dark:bg-[#27272a] dark:checked:bg-[#52525b]">
                    <span class="text-sm">Ignorer les erreurs TLS/SSL pour les sites HTTPS</span>
                </label>
            </div>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Enregistrer</button>
            <a href="{{ route('monitors.index') }}" class="px-4 py-2 border border-[#d1d5db] dark:border-[#52525b] rounded-sm text-sm text-[#374151] dark:text-[#EDEDEC] bg-transparent dark:bg-[#27272a] hover:bg-[#f3f4f6] dark:hover:bg-[#3f3f46]">Annuler</a>
        </div>
    </form>
@endsection
