@extends('layouts.ucc')

@section('title', $contest->title)
@section('full-width', true)

@section('content')
@php
    $open = $contest->isOpen();
    $max = max(1, (int) $groups->flatten()->max('votes'));
@endphp

<section class="relative overflow-hidden bg-ucc-navy text-white">
    <img src="{{ $contest->bannerUrl() }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-30">
    <div class="absolute inset-0 bg-gradient-to-t from-ucc-navy via-ucc-navy/70 to-transparent"></div>
    <div class="relative mx-auto max-w-6xl px-4 py-12 sm:py-16">
        <a href="{{ route('contests.index') }}" class="text-sm font-semibold text-white/80 hover:text-white">← All contests</a>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="{{ $open ? 'badge-live' : 'badge-closed' }}">{{ $contest->stateLabel() }}</span>
            <span class="rounded-full bg-ucc-gold px-3 py-0.5 text-xs font-bold text-ucc-navy">{{ $contest->priceLabel() }} per vote</span>
        </div>
        <h1 class="mt-3 text-4xl font-extrabold sm:text-5xl">{{ $contest->title }}</h1>
        @if ($contest->description)<p class="mt-3 max-w-2xl text-white/85">{{ $contest->description }}</p>@endif
        @if ($open && $contest->ends_at)
            <p class="mt-4 inline-block rounded-xl bg-white/10 px-4 py-2 font-mono text-lg font-bold text-ucc-gold" data-countdown="{{ $contest->ends_at->toIso8601String() }}"></p>
        @endif
        @if ($contest->show_tally)
            <p class="mt-4 text-white/80"><span id="totalVotes" class="text-2xl font-extrabold text-white">{{ number_format($totalVotes) }}</span> votes so far</p>
        @endif
    </div>
    <div class="ucc-stripe relative"></div>
</section>

<div class="mx-auto max-w-6xl px-4 py-8">
    @if ($open)
        <div class="mb-8 grid gap-4 md:grid-cols-2">
            <div class="card-ucc flex items-start gap-4 p-5">
                <span class="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-ucc-navy text-ucc-gold"><x-icon name="cash" class="h-6 w-6"/></span>
                <div><p class="font-bold text-ucc-navy">Vote on this website</p><p class="text-sm text-slate-600">Tap <strong>Vote</strong> under a nominee, choose how many votes and pay with mobile money or card.</p></div>
            </div>
            <div class="card-ucc flex items-start gap-4 p-5">
                <span class="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-ucc-gold text-ucc-navy"><x-icon name="phone" class="h-6 w-6"/></span>
                <div>
                    <p class="font-bold text-ucc-navy">Vote by USSD, no internet needed</p>
                    @if ($shortCode)
                        <p class="text-sm text-slate-600">Dial <strong class="text-ucc-red">{{ $shortCode }}</strong>, enter the nominee's code (e.g. <span class="font-mono font-bold">{{ $groups->flatten()->first()?->code ?? 'A12' }}</span>), the number of votes, and approve the mobile money prompt.</p>
                    @else
                        <p class="text-sm text-slate-600">USSD voting will be announced soon. Use each nominee's code when it opens.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @foreach ($groups as $category => $nominees)
        <h2 class="mb-4 mt-8 text-2xl font-extrabold text-ucc-navy first:mt-0">{{ $category }}</h2>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($nominees as $n)
                <div class="card-ucc overflow-hidden" data-nominee="{{ $n->id }}">
                    <div class="relative">
                        <img src="{{ $n->photoUrl() }}" alt="{{ $n->name }}" loading="lazy" class="aspect-square w-full object-cover">
                        <span class="absolute right-3 top-3 rounded-lg bg-ucc-navy/90 px-2 py-1 font-mono text-sm font-bold text-ucc-gold" title="USSD code">{{ $n->code }}</span>
                        @if ($contest->show_tally && $loop->first && $n->votes > 0)
                            <span class="absolute left-3 top-3 rounded-full bg-ucc-gold px-3 py-1 text-xs font-extrabold text-ucc-navy">Leading</span>
                        @endif
                    </div>
                    <div class="p-4">
                        <p class="text-lg font-bold text-ucc-navy">{{ $n->name }}</p>
                        @if ($n->bio)<p class="text-sm text-slate-500">{{ $n->bio }}</p>@endif
                        @if ($contest->show_tally)
                            <div class="mt-3">
                                <div class="flex justify-between text-sm"><span class="text-slate-500">Votes</span><span class="font-extrabold text-ucc-navy" data-votes>{{ number_format($n->votes) }}</span></div>
                                <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-ucc-gold to-ucc-red transition-all duration-700" data-bar style="width: {{ round($n->votes / $max * 100) }}%"></div></div>
                            </div>
                        @endif
                        @if ($open)
                            <button type="button" class="btn-ucc-gold mt-4 w-full" data-vote="{{ $n->id }}" data-name="{{ $n->name }}"><x-icon name="star" class="h-4 w-4"/> Vote</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>

@if ($open)
    {{-- Vote and pay panel --}}
    <div id="votePanel" class="fixed inset-0 z-40 hidden items-end justify-center bg-ucc-navy/60 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="voteTitle">
        <form method="POST" action="{{ route('contests.pay', $contest) }}" class="w-full max-w-md rounded-t-3xl bg-white p-6 shadow-2xl sm:rounded-3xl" id="voteForm">
            @csrf
            <input type="hidden" name="nominee" id="voteNominee" value="{{ old('nominee') }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-ucc-red">Vote for</p>
                    <h3 id="voteTitle" class="text-xl font-extrabold text-ucc-navy"></h3>
                </div>
                <button type="button" data-close class="rounded-lg p-1 text-slate-500 hover:bg-slate-100" aria-label="Close"><x-icon name="x" class="h-6 w-6"/></button>
            </div>

            <label class="label-ucc mt-5" for="votes">Number of votes</label>
            <div class="flex items-center gap-2">
                <button type="button" class="btn-ucc-outline w-12" data-step="-1">−</button>
                <input id="votes" name="votes" type="number" min="1" max="{{ $contest->max_votes_per_payment }}" value="{{ old('votes', 10) }}" required class="input-ucc text-center text-lg font-bold">
                <button type="button" class="btn-ucc-outline w-12" data-step="1">+</button>
            </div>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ([5, 10, 50, 100] as $q)
                    @if ($q <= $contest->max_votes_per_payment)<button type="button" class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold hover:bg-ucc-gold" data-set="{{ $q }}">{{ $q }}</button>@endif
                @endforeach
            </div>

            <label class="label-ucc mt-4" for="email">Email (for your receipt)</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required class="input-ucc" placeholder="you@example.com">
            <label class="label-ucc mt-3" for="phone">Phone <span class="font-normal text-slate-400">(optional)</span></label>
            <input id="phone" name="phone" value="{{ old('phone') }}" class="input-ucc" placeholder="024 000 0000">

            <div class="mt-5 flex items-center justify-between rounded-xl bg-ucc-cream px-4 py-3">
                <span class="text-sm font-semibold text-ucc-navy">Total</span>
                <span id="voteTotal" class="text-2xl font-extrabold text-ucc-navy"></span>
            </div>
            @if ($canPay)
                <button class="btn-ucc mt-4 w-full py-3 text-base"><x-icon name="lock" class="h-5 w-5"/> Pay and vote</button>
                <p class="mt-2 text-center text-xs text-slate-500">Secure payment by Paystack: MTN MoMo, Telecel Cash, AirtelTigo Money or card.</p>
            @else
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-center text-sm text-amber-800">Online payment opens soon{{ $shortCode ? '. Dial '.$shortCode.' to vote now.' : '.' }}</p>
            @endif
        </form>
    </div>
@endif
@endsection

@push('scripts')
@include('contests.partials.countdown-script')
<script>
    (function () {
        const panel = document.getElementById('votePanel');
        if (panel) {
            const price = {{ $contest->vote_price }};
            const max = {{ $contest->max_votes_per_payment }};
            const votes = document.getElementById('votes');
            const total = document.getElementById('voteTotal');
            const fmt = (p) => 'GH₵ ' + (p / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const clamp = (v) => Math.min(max, Math.max(1, parseInt(v, 10) || 1));
            const update = () => { total.textContent = fmt(clamp(votes.value) * price); };
            const open = (id, name) => {
                document.getElementById('voteNominee').value = id;
                document.getElementById('voteTitle').textContent = name;
                panel.classList.replace('hidden', 'flex');
                update();
                votes.focus();
            };
            document.querySelectorAll('[data-vote]').forEach((b) => b.addEventListener('click', () => open(b.dataset.vote, b.dataset.name)));
            panel.querySelectorAll('[data-step]').forEach((b) => b.addEventListener('click', () => { votes.value = clamp(+votes.value + +b.dataset.step); update(); }));
            panel.querySelectorAll('[data-set]').forEach((b) => b.addEventListener('click', () => { votes.value = b.dataset.set; update(); }));
            votes.addEventListener('input', update);
            panel.addEventListener('click', (e) => { if (e.target === panel || e.target.closest('[data-close]')) panel.classList.replace('flex', 'hidden'); });
            document.getElementById('voteForm').addEventListener('submit', (e) => { const b = e.target.querySelector('button:not([type=button])'); if (b) { b.disabled = true; b.textContent = 'Opening secure payment…'; } });
            @if ($errors->any() && old('nominee'))
                const again = document.querySelector('[data-vote="{{ (int) old('nominee') }}"]');
                if (again) open(again.dataset.vote, again.dataset.name);
            @endif
        }

        @if ($contest->show_tally)
            // Live tally: Reverb push, with a slow poll as a fallback.
            const cards = new Map([...document.querySelectorAll('[data-nominee]')].map((c) => [c.dataset.nominee, c]));
            function apply(tally) {
                const max = Math.max(1, ...Object.values(tally));
                let sum = 0;
                for (const [id, v] of Object.entries(tally)) {
                    sum += v;
                    const card = cards.get(String(id));
                    if (!card) continue;
                    card.querySelector('[data-votes]').textContent = Number(v).toLocaleString();
                    card.querySelector('[data-bar]').style.width = Math.round(v / max * 100) + '%';
                }
                document.getElementById('totalVotes').textContent = sum.toLocaleString();
            }
            let tally = Object.fromEntries([...cards.keys()].map((id) => [id, parseInt(cards.get(id).querySelector('[data-votes]').textContent.replace(/\D/g, ''), 10) || 0]));
            async function refresh() {
                try { const r = await fetch(@json(route('contests.tally', $contest)), { headers: { Accept: 'application/json' } }); if (r.ok) { tally = await r.json(); apply(tally); } } catch (e) {}
            }
            setInterval(refresh, 30000);
            document.addEventListener('DOMContentLoaded', () => {
                window.Echo?.channel('contests').listen('.contest.tally', (e) => {
                    if (e.contestId !== {{ $contest->id }}) return;
                    tally[e.nomineeId] = e.votes;
                    apply(tally);
                });
            });
        @endif
    })();
</script>
@endpush
