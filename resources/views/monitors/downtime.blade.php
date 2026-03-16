@extends('layouts.app')

@section('title', 'Pannes — ' . $monitor->name . ' — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('monitors.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white hover:underline">← Monitors</a>
            <a href="{{ route('monitors.show', $monitor) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white hover:underline">{{ $monitor->name }}</a>
            <span class="inline-block w-3 h-3 rounded-full
                @if ($monitor->status === 'up') bg-green-500
                @elseif ($monitor->status === 'down') bg-red-500
                @else bg-[#dbdbd7] dark:bg-[#3E3E3A]
                @endif
            "></span>
            <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Historique des pannes</h1>
        </div>
    </div>
    <p class="text-[#4b5563] dark:text-[#D4D4D4] mb-4">{{ $monitor->target }} — tous les checks en erreur (down ou dégradé).</p>

    {{-- Vue 30 jours : un carré par jour, couleur = uptime (vert = 100%, rouge = 0%) --}}
    <div class="mb-8 p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
        <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mb-2">Uptime par jour (30 derniers jours)</h2>
        <div class="flex flex-wrap gap-0.5 items-end" role="img" aria-label="Calendrier uptime par jour">
            @php
                $today = now()->startOfDay();
            @endphp
            @for ($i = 29; $i >= 0; $i--)
                @php
                    $day = $today->copy()->subDays($i);
                    $dayKey = $day->format('Y-m-d');
                    $stat = $dailyStats[$dayKey] ?? null;
                    $pct = $stat !== null ? $stat['uptime_pct'] : null;
                    $total = $stat['total'] ?? 0;
                    $downCount = $stat['down_count'] ?? 0;
                    if ($pct === null) {
                        $bg = 'bg-[#e5e7eb] dark:bg-[#3E3E3A]';
                    } elseif ($pct >= 99.5) {
                        $bg = 'bg-green-500 dark:bg-green-600';
                    } elseif ($pct >= 95) {
                        $bg = 'bg-green-400 dark:bg-green-700';
                    } elseif ($pct >= 80) {
                        $bg = 'bg-amber-400 dark:bg-amber-600';
                    } elseif ($pct >= 50) {
                        $bg = 'bg-orange-500 dark:bg-orange-600';
                    } else {
                        $bg = 'bg-red-500 dark:bg-red-600';
                    }
                    $label = $day->format('d/m');
                    $title = $label . ' — ';
                    if ($pct !== null) {
                        $title .= number_format($pct, 1) . '% uptime';
                        if ($downCount > 0) {
                            $title .= ', ' . $downCount . ' panne(s)';
                        }
                    } else {
                        $title .= 'Aucun check';
                    }
                @endphp
                <span
                    class="inline-block w-3 h-8 sm:w-4 sm:h-10 rounded-sm {{ $bg }} flex-shrink-0"
                    title="{{ $title }}"
                    style="min-width: 12px;"
                ></span>
            @endfor
        </div>
        <div class="flex justify-between text-xs text-[#6b7280] dark:text-[#9ca3af] mt-2">
            <span>Il y a 30 j</span>
            <span>Aujourd’hui</span>
        </div>
        <p class="text-xs text-[#6b7280] dark:text-[#9ca3af] mt-1">Vert = OK · Orange = dégradé · Rouge = pannes. Survolez un jour pour le détail.</p>
    </div>

    @if ($downChecks->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucune panne enregistrée sur ce monitor.</p>
    @else
        <p class="text-sm text-[#6b7280] dark:text-[#9ca3af] mb-2">{{ $downChecks->total() }} panne(s) au total.</p>
        <ul class="border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm divide-y divide-[#e3e3e0] dark:divide-[#3E3E3A]">
            @foreach ($downChecks as $check)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2">
                    <span class="inline-block w-2 h-2 rounded-full {{ $check->status === 'down' ? 'bg-red-500' : 'bg-amber-500' }} shrink-0"></span>
                    <span class="text-sm text-[#1b1b18] dark:text-[#EDEDEC]">{{ $check->checked_at->format('d/m/Y H:i:s') }}</span>
                    @if ($check->status_code !== null)
                        <span class="text-sm text-[#4b5563] dark:text-[#D4D4D4]">HTTP {{ $check->status_code }}</span>
                    @endif
                    @if ($check->error_message)
                        <span class="text-sm text-red-600 dark:text-red-400 flex-1 min-w-0" title="{{ $check->error_message }}">{{ Str::limit($check->error_message, 80) }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">
            {{ $downChecks->links() }}
        </div>
    @endif
@endsection
