@props(['label', 'value', 'icon' => 'chart', 'tone' => 'navy', 'hint' => null])
@php
    $tones = [
        'navy' => 'bg-ucc-navy/10 text-ucc-navy',
        'gold' => 'bg-ucc-gold/20 text-amber-700',
        'red' => 'bg-ucc-red/10 text-ucc-red',
        'green' => 'bg-green-100 text-green-700',
        'blue' => 'bg-ucc-blue/10 text-ucc-blue',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'card-ucc flex items-center gap-4 p-4 sm:p-5']) }}>
    <span class="flex h-12 w-12 flex-none items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['navy'] }}">
        <x-icon :name="$icon" class="h-6 w-6"/>
    </span>
    <div class="min-w-0">
        <p class="truncate text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
        <p class="text-2xl font-extrabold text-ucc-navy" {{ $attributes->only('data-stat') }}>{{ is_numeric($value) ? number_format($value) : $value }}</p>
        @if ($hint)<p class="truncate text-xs text-slate-500">{{ $hint }}</p>@endif
    </div>
</div>
