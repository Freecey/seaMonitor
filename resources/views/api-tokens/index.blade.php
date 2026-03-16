@extends('layouts.app')

@section('title', 'Tokens API — ' . config('app.name'))

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Tokens API</h1>
    </div>

    <div class="p-4 rounded-sm border border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#f9fafb] dark:bg-[#1c1c1a] mb-6">
        <p class="text-sm text-[#1b1b18] dark:text-[#EDEDEC] font-medium mb-2">Utilisation de l’API</p>
        <ul class="text-sm text-[#4b5563] dark:text-[#D4D4D4] space-y-1 list-disc list-inside">
            <li>Base URL : <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">{{ url('/api') }}</code></li>
            <li>Authentification : en-tête <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">Authorization: Bearer &lt;votre_token&gt;</code></li>
            <li>Créez un token ci-dessous, copiez-le et conservez-le en lieu sûr (il ne sera plus affiché en entier après création).</li>
            <li><a href="{{ route('api-docs.index') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC]">Documentation API</a> — liste des endpoints et exemples.</li>
        </ul>
    </div>

    @if (session('new_token_plain'))
        @php
            $plain = session('new_token_plain');
            $len = strlen($plain);
            $showStart = min(12, (int) floor($len / 2));
            $showEnd = min(8, $len - $showStart);
            $preview = $len > $showStart + $showEnd
                ? substr($plain, 0, $showStart) . '…' . substr($plain, -$showEnd)
                : $plain;
        @endphp
        <div class="mb-6 p-4 border border-amber-500/50 dark:border-amber-400/50 rounded-sm bg-amber-50 dark:bg-amber-900/20">
            <p class="text-sm font-medium text-amber-800 dark:text-amber-200 mb-2">{{ session('status') }}</p>
            <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mb-2">Token pour « {{ session('new_token_name') }} » — copiez-le maintenant, il ne sera plus affiché après avoir quitté cette page.</p>
            <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-1">Aperçu (début / fin) :</p>
            <code class="block p-2 bg-[#1b1b18] dark:bg-[#27272a] text-amber-300 text-sm break-all rounded-sm mb-2 font-mono">{{ $preview }}</code>
            <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mb-1">Token complet (à copier) :</p>
            <code class="block p-2 bg-[#1b1b18] dark:bg-[#27272a] text-green-400 text-sm break-all rounded-sm">{{ $plain }}</code>
        </div>
    @elseif (session('status'))
        <p class="mb-4 text-sm text-green-600 dark:text-green-400">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('api-tokens.store') }}" class="mb-8 flex gap-2 items-end">
        @csrf
        <div class="flex-1">
            <label for="name" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nouveau token</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required placeholder="Mon app / Script"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <button type="submit" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Créer un token</button>
    </form>

    <h2 class="text-lg font-semibold mb-3 text-[#1b1b18] dark:text-[#EDEDEC]">Tokens existants</h2>
    @if ($tokens->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun token. Créez-en un ci-dessus.</p>
    @else
        <ul class="space-y-3">
            @foreach ($tokens as $token)
                <li class="flex items-center justify-between p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div>
                        <span class="font-medium text-[#1b1b18] dark:text-[#EDEDEC]">{{ $token->name }}</span>
                        <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-1">
                            Créé {{ $token->created_at->diffForHumans() }}
                        </p>
                        <p class="text-xs text-[#4b5563] dark:text-[#D4D4D4] mt-0.5" @if ($token->last_used_at) title="Dernière utilisation : {{ $token->last_used_at->format('d/m/Y H:i:s') }}" @endif>
                            Dernière utilisation : @if ($token->last_used_at){{ $token->last_used_at->diffForHumans() }} <span class="text-[#6b7280] dark:text-[#9ca3af]">({{ $token->last_used_at->format('d/m/Y H:i') }})</span>@else<span class="text-[#6b7280] dark:text-[#9ca3af]">jamais</span>@endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('api-tokens.destroy', $token->id) }}" class="inline" onsubmit="return confirm('Révoquer ce token ?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-red-600 dark:text-red-400 hover:underline">Révoquer</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
