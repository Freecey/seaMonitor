@props(['status' => 'up', 'showLabel' => true])
@php
    $status = $status ?? 'up';
    $dotClass = match ($status) {
        'up' => 'bg-green-500',
        'down' => 'bg-red-500',
        'degraded' => 'bg-amber-500',
        default => 'bg-[#dbdbd7] dark:bg-[#3E3E3A]',
    };
    $label = match ($status) {
        'up' => 'Opérationnel',
        'down' => 'Indisponible',
        'degraded' => 'Dégradé',
        default => '—',
    };
@endphp
<span class="inline-flex items-center gap-1.5" {{ $attributes }}>
    <span class="inline-block w-2.5 h-2.5 rounded-full shrink-0 {{ $dotClass }}" title="{{ $label }}" aria-hidden="true"></span>
    @if ($showLabel)
        <span class="text-xs font-medium {{ $status === 'up' ? 'text-green-600 dark:text-green-400' : ($status === 'down' ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400') }}">
            {{ $label }}
        </span>
    @endif
</span>
