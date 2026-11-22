@extends('layouts.ucc')

@section('title', 'Vote for your favourite')
@section('full-width', true)

@section('content')
<section class="bg-gradient-to-br from-ucc-red via-ucc-navy to-ucc-navy text-white">
    <div class="mx-auto max-w-6xl px-4 py-12 text-center">
        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-ucc-gold"><x-icon name="star" class="h-4 w-4"/> Paid voting</span>
        <h1 class="mt-3 text-4xl font-extrabold sm:text-5xl">Vote for your favourite</h1>
        <p class="mx-auto mt-3 max-w-xl text-white/85">Awards, pageants and campus contests. Buy votes with mobile money or card on this website{!! $shortCode ? ', or dial <strong class="text-ucc-gold">'.e($shortCode).'</strong> on any phone' : '' !!}.</p>
    </div>
    <div class="ucc-stripe"></div>
</section>

<section class="mx-auto max-w-6xl px-4 py-10">
    @if ($contests->isEmpty())
        <x-ui.empty title="No contests right now" icon="star">Check back soon.</x-ui.empty>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($contests as $c)
                <a href="{{ route('contests.show', $c) }}" class="group card-ucc overflow-hidden transition hover:-translate-y-1 hover:shadow-xl">
                    <div class="relative h-44 overflow-hidden bg-ucc-navy">
                        <img src="{{ $c->bannerUrl() }}" alt="" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-105">
                        <span class="absolute left-3 top-3 {{ $c->isOpen() ? 'badge-live' : 'badge-closed' }}">{{ $c->stateLabel() }}</span>
                    </div>
                    <div class="p-5">
                        <h2 class="text-lg font-bold text-ucc-navy">{{ $c->title }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $c->nominees_count }} nominees · {{ $c->priceLabel() }} per vote</p>
                        @if ($c->isOpen() && $c->ends_at)
                            <p class="mt-2 text-sm font-semibold text-ucc-red" data-countdown="{{ $c->ends_at->toIso8601String() }}">Closes {{ $c->ends_at->diffForHumans() }}</p>
                        @endif
                        <p class="mt-4 font-bold text-ucc-red">{{ $c->isOpen() ? 'Vote now →' : 'See results →' }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</section>
@endsection

@push('scripts')
@include('contests.partials.countdown-script')
@endpush
