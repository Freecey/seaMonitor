@props(['minutes' => [], 'length' => 60, 'durationLabel' => 'Il y a 1 h', 'compact' => false])
@php
    $minutes = $minutes ?? [];
    $length = (int) ($length ?: 60);
    $length = in_array($length, [15, 30, 60], true) ? $length : 60;
    $durationLabel = $durationLabel ?? 'Il y a 1 h';
    $compact = filter_var($compact ?? false, FILTER_VALIDATE_BOOLEAN);
    $displayLength = $length;
    $displayMinutes = $minutes;
    if ($compact && $length > 15) {
        $displayLength = 15;
        $step = (int) ceil($length / 15);
        $displayMinutes = array_map(fn ($i) => $minutes[$i] ?? null, range(0, $length - 1, $step));
        $displayMinutes = array_slice(array_values($displayMinutes), 0, 15);
    }
    $upCount = 0;
    foreach (range(0, $displayLength - 1) as $i) {
        if (($displayMinutes[$i] ?? null) === 'up') {
            $upCount++;
        }
    }
    $pct = $displayLength > 0 ? round($upCount / $displayLength * 100, 1) : null;
    $barHeight = $compact ? 14 : 24;
    $barMaxWidth = $compact ? 6 : 12;
    $barGap = $compact ? 'gap-0.5' : 'gap-px';
    $barMinWidth = $compact ? 3 : 0;
@endphp
<div class="{{ $compact ? 'flex items-center' : 'mt-2 flex items-end gap-3' }}" role="img" aria-label="Statut sur {{ $durationLabel }} et uptime {{ $pct !== null ? $pct . '%' : '—' }}">
    @if ($pct !== null && !$compact)
        <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md text-sm font-medium bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300" title="Uptime sur {{ $durationLabel }}">
            {{ $pct }}%
        </span>
    @endif
    <div class="{{ $compact ? 'shrink-0' : 'flex-1 min-w-0' }}">
        <div class="flex {{ $barGap }} flex-wrap overflow-hidden" style="height: {{ $barHeight }}px;">
            @foreach (range(0, $displayLength - 1) as $i)
                @php
                    $status = $displayMinutes[$i] ?? null;
                    $bg = match ($status) {
                        'up' => 'bg-green-500 dark:bg-green-600',
                        'down' => 'bg-red-500 dark:bg-red-600',
                        'degraded' => 'bg-amber-500 dark:bg-amber-600',
                        default => 'bg-[#e5e7eb] dark:bg-[#4b5563]',
                    };
                    $statusLabel = match ($status) {
                        'up' => 'Up',
                        'down' => 'Down',
                        'degraded' => 'Dégradé',
                        default => '—',
                    };
                    $barIndex = $displayLength - 1 - $i;
                @endphp
                <span
                    class="flex-1 min-w-0 {{ $bg }} rounded-sm shrink-0"
                    style="height: {{ $barHeight }}px; max-width: {{ $barMaxWidth }}px; min-width: {{ $barMinWidth }}px;"
                    title="Segment {{ $barIndex + 1 }}/{{ $displayLength }} — {{ $statusLabel }}"
                ></span>
            @endforeach
        </div>
        @if (!$compact)
            <div class="flex justify-between text-xs text-[#6b7280] dark:text-[#9ca3af] mt-1">
                <span>{{ $durationLabel }}</span>
                <span>Maintenant</span>
            </div>
        @endif
    </div>
</div>
