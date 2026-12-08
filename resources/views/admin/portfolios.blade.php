@extends('layouts.admin')

@section('title', 'Portfolios')
@section('eyebrow', 'Elections')

@section('content')
<div class="grid gap-6 xl:grid-cols-[340px_1fr]">

    {{-- Create portfolio --}}
    <x-ui.section
        title="New portfolio"
        description="A position voters choose a candidate for, e.g. PRESIDENT. Reuse it on any ballot of that type."
    >
        <form method="POST" action="{{ route('portfolios.create') }}" class="space-y-4">
            @csrf

            <div>
                <label class="label-ucc">Election type</label>
                <x-type-select
                    name="type"
                    :value="old('type', $type ?: 'UCC GENERAL VOTING')"
                    :types="$types"
                />
            </div>

            <div>
                <label class="label-ucc" for="name">Portfolio name</label>
                <input
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="input-ucc uppercase"
                    placeholder="e.g. SRC PRESIDENT"
                >
            </div>

            <div>
                <label class="label-ucc" for="description">
                    Description
                    <span class="font-normal text-slate-400">(optional)</span>
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="2"
                    class="input-ucc"
                >{{ old('description') }}</textarea>
            </div>

            <button class="btn-ucc w-full">
                <x-icon name="plus" class="h-4 w-4"/>
                Create portfolio
            </button>
        </form>
    </x-ui.section>


    {{-- Portfolio list --}}
    <div class="space-y-4">

        {{-- Filter by type + search --}}
        <form
            method="GET"
            class="card-ucc grid gap-3 p-3 sm:grid-cols-[220px_1fr_auto]"
        >
            <select
                name="type"
                class="input-ucc"
                aria-label="Election type"
                onchange="this.form.submit()"
            >
                <option value="">All election types</option>

                @foreach ($types as $code => $label)
                    <option
                        value="{{ $code }}"
                        @selected($type === $code)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <div class="relative">
                <x-icon
                    name="search"
                    class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                />

                <input
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search portfolio name"
                    class="input-ucc pl-10"
                >
            </div>

            <button class="btn-ucc-outline">
                Search
            </button>
        </form>


        {{-- Quick jump chips --}}
        @if ($groups->count() > 1)
            <nav class="flex flex-wrap gap-2" aria-label="Jump to type">

                @foreach ($groups as $code => $items)
                    <a
                        href="#type-{{ \Illuminate\Support\Str::slug($code) }}"
                        class="badge bg-white px-3 py-1.5 text-sm text-ucc-navy shadow-sm hover:bg-ucc-cream"
                    >
                        {{ $types[$code] ?? $code }}

                        <span class="text-slate-400">
                            {{ $items->count() }}
                        </span>
                    </a>
                @endforeach

            </nav>
        @endif


        {{-- Grouped portfolios --}}
        @forelse ($groups as $code => $items)

            <details
                open
                id="type-{{ \Illuminate\Support\Str::slug($code) }}"
                class="card-ucc scroll-mt-24 overflow-hidden"
            >

                {{-- Group heading --}}
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-t-xl bg-ucc-navy px-4 py-3 text-white">

                    <span class="font-bold">
                        {{ $types[$code] ?? $code }}

                        <span class="ml-1 text-xs font-normal text-ucc-gold">
                            {{ $code }}
                        </span>
                    </span>

                    <span class="badge bg-white/15 text-white">
                        {{ $items->count() }}
                        {{ \Illuminate\Support\Str::plural('portfolio', $items->count()) }}
                    </span>

                </summary>


                {{-- Portfolio items --}}
                <ul class="divide-y divide-slate-100">

                    @foreach ($items as $portfolio)

                        <li class="p-4">

                            <div class="flex flex-wrap items-start justify-between gap-2">

                                {{-- Portfolio information --}}
                                <div class="min-w-0 flex-1">

                                    <p class="font-bold text-ucc-navy">
                                        {{ $portfolio->name }}
                                    </p>

                                    <p class="text-xs text-slate-500">

                                        {{ $portfolio->candidates_count }} on ballots

                                        @if ($portfolio->poll)
                                            · only for {{ $portfolio->poll->title }}
                                        @endif

                                        @if ($portfolio->nomination_open)
                                            ·
                                            <span class="font-semibold text-green-700">
                                                nominations open
                                            </span>
                                        @endif

                                    </p>

                                    @if ($portfolio->description)
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ $portfolio->description }}
                                        </p>
                                    @endif

                                </div>


                                {{-- Edit trigger --}}
                                <button
                                    type="button"
                                    class="btn-ucc-outline shrink-0 px-3 py-1.5 text-sm"
                                    onclick="document.getElementById('edit-portfolio-{{ $portfolio->id }}').showModal()"
                                >
                                    Edit
                                </button>

                            </div>


                            {{-- Edit modal --}}
                            <dialog
                                id="edit-portfolio-{{ $portfolio->id }}"
                                class="m-auto w-[28rem] max-w-[calc(100vw-2rem)] max-h-[calc(100vh-2rem)] overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm"
                                onclick="if (event.target === this) this.close()"
                            >

                                {{-- Modal header --}}
                                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">

                                    <h3 class="font-bold text-ucc-navy">
                                        Edit portfolio
                                    </h3>

                                    <button
                                        type="button"
                                        class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        aria-label="Close"
                                        onclick="this.closest('dialog').close()"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                                        </svg>
                                    </button>

                                </div>


                                {{-- Edit form --}}
                                <form
                                    method="POST"
                                    action="{{ route('portfolios.update', $portfolio->id) }}"
                                    class="space-y-3 p-4"
                                >
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label class="label-ucc" for="name-{{ $portfolio->id }}">
                                            Portfolio name
                                        </label>

                                        <input
                                            id="name-{{ $portfolio->id }}"
                                            name="name"
                                            value="{{ $portfolio->name }}"
                                            required
                                            class="input-ucc uppercase"
                                        >
                                    </div>


                                    <div>
                                        <label class="label-ucc">
                                            Election type
                                        </label>

                                        <x-type-select
                                            name="type"
                                            :value="$portfolio->type"
                                            :types="$types"
                                        />
                                    </div>


                                    <div>
                                        <label class="label-ucc" for="description-{{ $portfolio->id }}">
                                            Description
                                        </label>

                                        <textarea
                                            id="description-{{ $portfolio->id }}"
                                            name="description"
                                            rows="3"
                                            class="input-ucc"
                                            placeholder="Description"
                                        >{{ $portfolio->description }}</textarea>
                                    </div>


                                    <button class="btn-ucc w-full py-2 text-sm">
                                        Save changes
                                    </button>

                                </form>


                                {{-- Delete portfolio --}}
                                @if ($portfolio->candidates_count === 0)

                                    <div class="border-t border-slate-100 p-2">

                                        <form
                                            method="POST"
                                            action="{{ route('portfolios.destroy', $portfolio->id) }}"
                                            onsubmit="return confirm('Delete {{ addslashes($portfolio->name) }}?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                class="w-full rounded-lg py-2 text-sm font-semibold text-ucc-red transition hover:bg-red-50"
                                            >
                                                Delete portfolio
                                            </button>

                                        </form>

                                    </div>

                                @endif

                            </dialog>

                        </li>

                    @endforeach

                </ul>

            </details>

        @empty

            <x-ui.empty
                title="No portfolios found"
                icon="briefcase"
            >
                Create one with the form, or clear the filter.
            </x-ui.empty>

        @endforelse

    </div>

</div>
@endsection