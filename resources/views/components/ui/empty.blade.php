@props(['title' => 'Nothing here yet', 'icon' => 'archive'])
<div {{ $attributes->merge(['class' => 'card-ucc flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-ucc-cream text-ucc-navy"><x-icon :name="$icon" class="h-7 w-7"/></span>
    <p class="text-lg font-bold text-ucc-navy">{{ $title }}</p>
    @if (trim($slot))<div class="mt-1 max-w-md text-sm text-slate-600">{{ $slot }}</div>@endif
</div>
