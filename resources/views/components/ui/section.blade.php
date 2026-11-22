@props(['title' => null, 'description' => null])
<section {{ $attributes->merge(['class' => 'card-ucc']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-base font-bold text-ucc-navy sm:text-lg">{{ $title }}</h2>
                @if ($description)<p class="text-sm text-slate-500">{{ $description }}</p>@endif
            </div>
            @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div class="p-4 sm:p-6">{{ $slot }}</div>
</section>
