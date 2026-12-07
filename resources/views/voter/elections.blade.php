@extends('layouts.ucc')

@section('title', 'My Elections')

@section('header-actions')
    <span class="hidden text-slate-200 sm:inline">{{ auth()->user()->firstName }} · {{ auth()->user()->school_id }}</span>
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="rounded-lg border border-white/30 px-3 py-1.5 font-semibold hover:bg-white/10">Log out</button>
    </form>
@endsection

@section('content')
@php
    $votedIds = $votedIds ?? [];
    $remaining = $polls->reject(fn ($p) => in_array($p->id, $votedIds))->count();
@endphp

<div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold uppercase tracking-wider text-ucc-red">Welcome, {{ auth()->user()->firstName }}</p>
        <h1 class="mt-1 text-3xl font-extrabold text-ucc-navy">Your open elections</h1>
        <p class="mt-1 text-slate-600">
            @if ($polls->isEmpty())
                There is no election open to you right now.
            @elseif ($remaining === 0)
                You have voted in every open election. Thank you!
            @else
                You have <strong>{{ $remaining }}</strong> {{ \Illuminate\Support\Str::plural('ballot', $remaining) }} left to cast.
            @endif
        </p>
    </div>
    <span class="badge-live self-start sm:self-auto"><span class="live-dot"></span> Live: this page updates when an election opens or closes</span>
</div>

@if ($polls->isEmpty())
    <div class="card-ucc p-10 text-center">
        <img src="{{ asset('images/voting.svg') }}" alt="" class="mx-auto mb-4 h-20 w-20 opacity-80">
        <p class="text-slate-600">Check back when voting opens. This page refreshes automatically.</p>
    </div>
@else
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($polls as $poll)
            @php $done = in_array($poll->id, $votedIds); @endphp
            <article class="card-ucc flex flex-col overflow-hidden {{ $done ? 'opacity-80' : '' }}" data-poll-id="{{ $poll->id }}">
                <div class="relative h-36 bg-ucc-navy">
                    @if ($poll->image)
                        <img src="{{ asset('storage/'.$poll->image) }}" alt="" class="h-full w-full object-cover opacity-70" onerror="this.remove()">
                    @else
                        @if ($poll->poll_type === 'UCC GENERAL VOTING')
                            <img src="{{ asset('images/ucc_general_voting.jpg') }}" alt="" class="absolute left-1/2 top-1/2 h-20 w-20 -translate-x-1/2 -translate-y-1/2 opacity-80">
                        @elseif ($poll->poll_type === 'HALL')
                            <img src="{{ asset('images/hall.jpg') }}" alt="" class="absolute left-1/2 top-1/2 h-20 w-20 -translate-x-1/2 -translate-y-1/2 opacity-80">
                        @elseif ($poll->poll_type === 'SPECIAL VOTING')
                            <img src="{{ asset('images/special_voting.jpg') }}" alt="" class="absolute left-1/2 top-1/2 h-20 w-20 -translate-x-1/2 -translate-y-1/2 opacity-80">
                        @elseif ($poll->poll_type === 'DEPARTMENT')
                            <img src="{{ asset('images/department.jpg') }}" alt="" class="absolute left-1/2 top-1/2 h-20 w-20 -translate-x-1/2 -translate-y-1/2 opacity-80">
                        @else
                            <img src="{{ asset('images/skip-mask.jpg') }}" alt="" class="absolute left-1/2 top-1/2 h-20 w-20 -translate-x-1/2 -translate-y-1/2 opacity-80">
                        @endif
                    @endif
                    <span class="absolute left-3 top-3 rounded-full bg-ucc-gold px-3 py-1 text-xs font-bold text-ucc-navy">{{ $poll->poll_type }}</span>
                    @if ($done)
                        <span class="absolute right-3 top-3 rounded-full bg-green-600 px-3 py-1 text-xs font-bold text-white">Voted ✓</span>
                    @endif
                </div>
                <div class="flex flex-1 flex-col p-5">
                    <h2 class="text-lg font-bold text-ucc-navy">{{ $poll->title }}</h2>
                    <p class="mt-1 line-clamp-3 flex-1 text-sm text-slate-600">{{ $poll->description }}</p>
                    @if ($poll->endsAt())
                        <p class="mt-3 text-xs text-slate-500">Closes {{ $poll->endsAt()->format('D j M, g:i a') }}
                            · <span class="font-semibold text-ucc-red" data-countdown="{{ $poll->endsAt()->toIso8601String() }}"></span></p>
                    @endif
                    <div class="mt-4">
                        @if ($done)
                            <button class="btn-ucc-outline w-full cursor-default opacity-70" disabled>Ballot submitted</button>
                        @else
                            <a href="{{ route('ballot.show', $poll) }}" class="btn-ucc-gold w-full">Vote now →</a>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script type="module">
    // Countdown to each poll's closing time.
    const tick = () => document.querySelectorAll('[data-countdown]').forEach((el) => {
        const ms = new Date(el.dataset.countdown) - Date.now();
        if (ms <= 0) { el.textContent = 'closing now'; return; }
        const h = Math.floor(ms / 3.6e6), m = Math.floor((ms % 3.6e6) / 6e4), s = Math.floor((ms % 6e4) / 1e3);
        el.textContent = `${h ? h + 'h ' : ''}${m}m ${s}s left`;
    });
    tick();
    setInterval(tick, 1000);

    // Reverb: refresh when any election opens or closes.
    window.uccLive?.onPollStatusChange(() => window.uccLive.reloadSoon());
</script>
@endpush
