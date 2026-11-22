@extends('layouts.admin')

@section('title', 'Portfolios')
@section('eyebrow', 'Elections')

@section('content')
<div class="grid gap-6 xl:grid-cols-[340px_1fr]">
    <x-ui.section title="New portfolio" description="A position voters choose a candidate for, e.g. PRESIDENT. Reuse it on any ballot of that type.">
        <form method="POST" action="{{ route('portfolios.create') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label-ucc">Election type</label>
                <x-type-select name="type" :value="old('type', $type ?: 'UCC GENERAL VOTING')" :types="$types"/>
            </div>
            <div><label class="label-ucc" for="name">Portfolio name</label><input id="name" name="name" value="{{ old('name') }}" required class="input-ucc uppercase" placeholder="e.g. SRC PRESIDENT"></div>
            <div><label class="label-ucc" for="description">Description <span class="font-normal text-slate-400">(optional)</span></label><textarea id="description" name="description" rows="2" class="input-ucc">{{ old('description') }}</textarea></div>
            <button class="btn-ucc w-full"><x-icon name="plus" class="h-4 w-4"/> Create portfolio</button>
        </form>
    </x-ui.section>

    <div class="space-y-4">
        {{-- Filter by type + search --}}
        <form method="GET" class="card-ucc grid gap-3 p-3 sm:grid-cols-[220px_1fr_auto]">
            <select name="type" class="input-ucc" aria-label="Election type" onchange="this.form.submit()">
                <option value="">All election types</option>
                @foreach ($types as $code => $label)<option value="{{ $code }}" @selected($type === $code)>{{ $label }}</option>@endforeach
            </select>
            <div class="relative"><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"/><input name="search" value="{{ $search }}" placeholder="Search portfolio name" class="input-ucc pl-10"></div>
            <button class="btn-ucc-outline">Search</button>
        </form>

        {{-- Quick jump chips --}}
        @if ($groups->count() > 1)
            <nav class="flex flex-wrap gap-2" aria-label="Jump to type">
                @foreach ($groups as $code => $items)
                    <a href="#type-{{ \Illuminate\Support\Str::slug($code) }}" class="badge bg-white px-3 py-1.5 text-sm text-ucc-navy shadow-sm hover:bg-ucc-cream">{{ $types[$code] ?? $code }} <span class="text-slate-400">{{ $items->count() }}</span></a>
                @endforeach
            </nav>
        @endif

        @forelse ($groups as $code => $items)
            <details open id="type-{{ \Illuminate\Support\Str::slug($code) }}" class="card-ucc scroll-mt-24 overflow-hidden">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 bg-ucc-navy px-4 py-3 text-white">
                    <span class="font-bold">{{ $types[$code] ?? $code }} <span class="ml-1 text-xs font-normal text-ucc-gold">{{ $code }}</span></span>
                    <span class="badge bg-white/15 text-white">{{ $items->count() }} {{ \Illuminate\Support\Str::plural('portfolio', $items->count()) }}</span>
                </summary>
                <ul class="divide-y divide-slate-100">
                    @foreach ($items as $portfolio)
                        <li class="p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-ucc-navy">{{ $portfolio->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $portfolio->candidates_count }} on ballots
                                        @if ($portfolio->poll) · only for {{ $portfolio->poll->title }}@endif
                                        @if ($portfolio->nomination_open) · <span class="font-semibold text-green-700">nominations open</span>@endif
                                    </p>
                                    @if ($portfolio->description)<p class="mt-1 text-sm text-slate-600">{{ $portfolio->description }}</p>@endif
                                </div>
                                <details class="relative">
                                    <summary class="btn-ucc-outline cursor-pointer list-none px-3 py-1.5 text-sm">Edit</summary>
                                    <div class="mt-2 w-72 space-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-lg sm:absolute sm:right-0 sm:z-10">
                                        <form method="POST" action="{{ route('portfolios.update', $portfolio->id) }}" class="space-y-2">
                                            @csrf @method('PUT')
                                            <input name="name" value="{{ $portfolio->name }}" required class="input-ucc uppercase" aria-label="Name">
                                            <x-type-select name="type" :value="$portfolio->type" :types="$types"/>
                                            <textarea name="description" rows="2" class="input-ucc" aria-label="Description" placeholder="Description">{{ $portfolio->description }}</textarea>
                                            <button class="btn-ucc w-full py-2 text-sm">Save</button>
                                        </form>
                                        @if ($portfolio->candidates_count === 0)
                                            <form method="POST" action="{{ route('portfolios.destroy', $portfolio->id) }}" onsubmit="return confirm('Delete {{ addslashes($portfolio->name) }}?')">@csrf @method('DELETE')<button class="w-full rounded-lg py-2 text-sm font-semibold text-ucc-red hover:bg-red-50">Delete</button></form>
                                        @endif
                                    </div>
                                </details>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </details>
        @empty
            <x-ui.empty title="No portfolios found" icon="briefcase">Create one with the form, or clear the filter.</x-ui.empty>
        @endforelse
    </div>
</div>
@endsection
