@extends('layouts.app')

@section('title', 'Documentation API — ' . config('app.name'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Documentation API</h1>
        <a href="{{ route('api-tokens.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white hover:underline">Gérer les tokens API</a>
    </div>

    <div class="prose prose-neutral dark:prose-invert max-w-none space-y-8">
        <section>
            <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-2">Base URL</h2>
            <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-2">Toutes les requêtes API doivent être envoyées vers :</p>
            <code class="block p-3 bg-[#f3f4f6] dark:bg-[#1c1c1a] rounded-sm text-sm text-[#1b1b18] dark:text-[#EDEDEC] border border-[#e3e3e0] dark:border-[#3E3E3A]">{{ url('/api') }}</code>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-2">Authentification</h2>
            <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-2">L’API utilise <strong>Laravel Sanctum</strong>. Incluez un token personnel dans l’en-tête HTTP :</p>
            <pre class="p-3 bg-[#f3f4f6] dark:bg-[#1c1c1a] rounded-sm text-sm overflow-x-auto border border-[#e3e3e0] dark:border-[#3E3E3A]"><code>Authorization: Bearer VOTRE_TOKEN</code></pre>
            <p class="text-[#4b5563] dark:text-[#D4D4D4] mt-2">Les tokens se créent depuis <a href="{{ route('api-tokens.index') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC]">Tokens API</a>. Sans token valide, les requêtes renvoient <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">401 Unauthorized</code>.</p>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-3">Format des réponses</h2>
            <ul class="list-disc list-inside text-[#4b5563] dark:text-[#D4D4D4] space-y-1 text-sm">
                <li>Contenu : <strong>JSON</strong> (<code>Content-Type: application/json</code>).</li>
                <li>Données : la plupart des endpoints renvoient un objet avec une clé <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">data</code>.</li>
                <li>Erreurs de validation : <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">422 Unprocessable Entity</code> avec un objet <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">message</code> et <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">errors</code> (champs concernés).</li>
                <li>Accès interdit : <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">403 Forbidden</code> si le monitor n’appartient pas à l’utilisateur.</li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-3">Endpoints — Monitors</h2>
            <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-4">Les monitors sont identifiés par leur <strong>slug</strong> (ex. <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">cv33nec3</code>) dans l’URL.</p>

            <div class="space-y-6">
                {{-- GET index --}}
                <div class="p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-200">GET</span>
                        <code class="text-sm">{{ url('/api/monitors') }}</code>
                    </div>
                    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-2">Liste tous les monitors de l’utilisateur (avec stats uptime 24h/7j/30j, groupe, tags, dernier check).</p>
                    <p class="text-xs text-[#6b7280] dark:text-[#9ca3af]">Réponse : <code>{ "data": [ { "id", "slug", "name", "target", "type", "status", "uptime_stats", "monitor_group", "tags", "checks_count", ... } ] }</code></p>
                </div>

                {{-- POST store --}}
                <div class="p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-200">POST</span>
                        <code class="text-sm">{{ url('/api/monitors') }}</code>
                    </div>
                    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-2">Crée un monitor. Corps : JSON.</p>
                    <div class="text-xs space-y-1 mb-2">
                        <p class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">Champs requis :</p>
                        <ul class="list-disc list-inside text-[#4b5563] dark:text-[#D4D4D4] ml-2">
                            <li><code>name</code> (string, max 255)</li>
                            <li><code>type</code> : <code>http</code> | <code>keyword</code> | <code>ping</code> | <code>port</code></li>
                            <li><code>target</code> (string, URL pour http/keyword, host pour ping/port)</li>
                            <li><code>interval_minutes</code> (integer, 1–1440)</li>
                        </ul>
                        <p class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] mt-2">Champs optionnels :</p>
                        <ul class="list-disc list-inside text-[#4b5563] dark:text-[#D4D4D4] ml-2">
                            <li><code>port</code> (integer, 1–65535, requis si type=port)</li>
                            <li><code>retries</code>, <code>retry_interval_seconds</code> (0–10, 10–600)</li>
                            <li><code>timeout_seconds</code> (5–120), <code>expected_status_code</code> (100–599), <code>expected_keyword</code></li>
                            <li><code>notify_on_down</code>, <code>notify_on_recovery</code> (boolean)</li>
                            <li><code>webhook_url</code>, <code>webhook_type</code> (generic | slack | discord)</li>
                            <li><code>notify_cert_expiry</code>, <code>cert_expiry_days</code> (1–90), <code>ignore_ssl_errors</code></li>
                            <li><code>monitor_group_id</code> (id d’un groupe de l’utilisateur)</li>
                            <li><code>tag_ids</code> (array d’ids de tags de l’utilisateur)</li>
                        </ul>
                    </div>
                    <p class="text-xs text-[#6b7280] dark:text-[#9ca3af]">Réponse : <code>201 Created</code>, <code>{ "data": { "id", "slug", "name", ... } }</code></p>
                </div>

                {{-- GET show --}}
                <div class="p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-200">GET</span>
                        <code class="text-sm">{{ url('/api/monitors') }}/<strong>{slug}</strong></code>
                    </div>
                    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-2">Détail d’un monitor (groupe, tags, 50 derniers checks, stats uptime).</p>
                    <p class="text-xs text-[#6b7280] dark:text-[#9ca3af]">Réponse : <code>{ "data": { "id", "slug", "name", "target", "type", "status", "checks", "uptime_stats", ... } }</code></p>
                </div>

                {{-- PUT/PATCH update --}}
                <div class="p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-200">PUT / PATCH</span>
                        <code class="text-sm">{{ url('/api/monitors') }}/<strong>{slug}</strong></code>
                    </div>
                    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-2">Met à jour un monitor. Mêmes champs que la création (JSON).</p>
                    <p class="text-xs text-[#6b7280] dark:text-[#9ca3af]">Réponse : <code>{ "data": { ... } }</code></p>
                </div>

                {{-- DELETE --}}
                <div class="p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-red-100 dark:bg-red-900/40 text-red-800 dark:text-red-200">DELETE</span>
                        <code class="text-sm">{{ url('/api/monitors') }}/<strong>{slug}</strong></code>
                    </div>
                    <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mb-2">Supprime le monitor.</p>
                    <p class="text-xs text-[#6b7280] dark:text-[#9ca3af]">Réponse : <code>204 No Content</code></p>
                </div>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-2">Exemple (curl)</h2>
            <pre class="p-3 bg-[#f3f4f6] dark:bg-[#1c1c1a] rounded-sm text-sm overflow-x-auto border border-[#e3e3e0] dark:border-[#3E3E3A]"><code>curl -X GET "{{ url('/api/monitors') }}" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer VOTRE_TOKEN"</code></pre>
            <pre class="p-3 bg-[#f3f4f6] dark:bg-[#1c1c1a] rounded-sm text-sm overflow-x-auto border border-[#e3e3e0] dark:border-[#3E3E3A] mt-2"><code>curl -X POST "{{ url('/api/monitors') }}" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer VOTRE_TOKEN" \
  -d '{"name":"Mon site","type":"http","target":"https://example.com","interval_minutes":5}'</code></pre>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-2">Codes HTTP</h2>
            <ul class="text-sm text-[#4b5563] dark:text-[#D4D4D4] space-y-1">
                <li><code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">200</code> OK — Requête réussie (GET, PUT, PATCH).</li>
                <li><code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">201</code> Created — Ressource créée (POST).</li>
                <li><code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">204</code> No Content — Suppression réussie (DELETE).</li>
                <li><code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">401</code> Unauthorized — Token absent ou invalide.</li>
                <li><code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">403</code> Forbidden — Accès refusé (monitor d’un autre utilisateur).</li>
                <li><code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">404</code> Not Found — Monitor non trouvé (slug inexistant).</li>
                <li><code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">422</code> Unprocessable Entity — Erreur de validation (champs invalides).</li>
            </ul>
        </section>
    </div>
@endsection
