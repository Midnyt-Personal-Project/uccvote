@extends('layouts.ucc')

@section('title', 'Home')
@section('full-width', true)

@section('content')
{{-- Hero --}}
<section class="relative overflow-hidden bg-gradient-to-br from-ucc-navy via-ucc-navy to-ucc-blue text-white">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 md:grid-cols-2 md:py-20">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-ucc-gold">University of Cape Coast · Electoral Commission</span>
            <h1 class="mt-4 text-4xl font-extrabold leading-tight sm:text-5xl">Your vote,<br><span class="text-ucc-gold">your voice.</span></h1>
            <p class="mt-4 max-w-md text-lg text-white/85">Secure, simple online voting for students and staff. Verify, log in and vote in every election you’re eligible for, from your phone or laptop.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('/student') }}" class="btn-ucc-gold px-6 py-3 text-base">Vote now →</a>
                <a href="{{ route('/google-verification') }}" class="inline-flex items-center gap-2 rounded-lg border-2 border-white/60 px-6 py-2.5 font-semibold hover:bg-white/10">Verify first</a>
            </div>
            <div id="liveElections" class="mt-8 hidden">
                <p class="mb-2 flex items-center gap-2 text-sm font-semibold text-white/80"><span class="live-dot"></span> Voting open now</p>
                <div id="liveElectionList" class="flex flex-wrap gap-2"></div>
            </div>
        </div>
        <div class="relative">
            <img src="{{ asset('images/girl.jpg') }}" alt="UCC student at graduation" class="mx-auto aspect-[4/5] w-full max-w-sm rounded-3xl object-cover shadow-2xl ring-4 ring-ucc-gold/60">
            <div class="absolute -bottom-4 left-4 right-4 mx-auto max-w-xs rounded-2xl bg-white p-4 text-ucc-navy shadow-xl sm:left-auto sm:right-0">
                <p class="flex items-center gap-2 text-sm font-bold"><x-icon name="lock" class="h-5 w-5 text-ucc-red"/> One person, one vote</p>
                <p class="mt-1 text-xs text-slate-600">Each ballot is checked and can only be cast once.</p>
            </div>
        </div>
    </div>
    <div class="ucc-stripe"></div>
</section>

{{-- Paid voting contests: featured right under the hero so they catch the eye --}}
@php
    $featuredContests = \App\Models\Contest::open()->where('featured', true)
        ->with(['nominees' => fn ($q) => $q->orderByDesc('votes')->orderBy('name')])
        ->orderBy('ends_at')->take(3)->get();
    $ussdCode = config('services.ussd.short_code');
@endphp
@if ($featuredContests->isNotEmpty())
@php
    $allNominees = $featuredContests->flatMap(fn ($c) => $c->nominees->map(fn ($n) => [$n, $c]));
    $collage = $allNominees->take(4)->values();
    // [position and size, tilt, float delay] for each floating photo.
    $spots = [
        ['left-0 top-6 h-36 w-28 sm:h-44 sm:w-36', '-6deg', '0s'],
        ['right-2 top-0 h-40 w-32 sm:h-48 sm:w-40', '5deg', '1.2s'],
        ['left-10 bottom-0 h-36 w-28 sm:left-16 sm:h-44 sm:w-36', '4deg', '2.4s'],
        ['right-12 bottom-6 h-32 w-24 sm:right-20 sm:h-40 sm:w-32', '-4deg', '3.6s'],
    ];
@endphp
<section class="relative overflow-hidden bg-gradient-to-b from-white to-slate-50">
    {{-- Soft brand shapes in the background --}}
    <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-ucc-navy/5"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-20 h-64 w-64 rounded-full bg-ucc-red/5"></div>

    <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 lg:grid-cols-[1fr_420px]">
        <div class="anim-pop">
            <p class="inline-flex items-center gap-2 rounded-full bg-ucc-red/10 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-ucc-red"><span class="live-dot"></span> Voting now · anyone can vote</p>
            <h2 class="mt-3 text-3xl font-extrabold text-ucc-navy sm:text-4xl">Vote for your favourite</h2>
            <p class="mt-2 max-w-lg text-slate-600">Support your favourite in campus awards and contests. Pay with mobile money or card on this website{!! $ussdCode ? ', or dial <strong class="rounded bg-ucc-navy px-2 py-0.5 text-white">'.e($ussdCode).'</strong> on any phone' : '' !!}.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('contests.show', $featuredContests->first()) }}" class="btn-ucc px-6 py-3"><x-icon name="star" class="h-5 w-5"/> Vote now</a>
                <a href="{{ route('contests.index') }}" class="btn-ucc-outline px-6 py-3">All contests</a>
            </div>
            <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-600">
                <p class="flex items-center gap-2"><x-icon name="cash" class="h-5 w-5 text-ucc-blue"/> Mobile money &amp; card</p>
                <p class="flex items-center gap-2"><x-icon name="phone" class="h-5 w-5 text-ucc-blue"/> USSD, no internet needed</p>
                <p class="flex items-center gap-2"><x-icon name="lock" class="h-5 w-5 text-ucc-blue"/> Secure payment</p>
            </div>
        </div>

        {{-- Floating photo collage --}}
        <div class="relative mx-auto h-80 w-full max-w-sm sm:h-96" aria-hidden="true">
            @foreach ($collage as $i => [$n, $c])
                <div class="anim-float absolute {{ $spots[$i][0] }} overflow-hidden rounded-2xl bg-white p-1.5 shadow-xl ring-1 ring-slate-200" style="--tilt: {{ $spots[$i][1] }}; animation-delay: {{ $spots[$i][2] }}">
                    <img src="{{ $n->photoUrl() }}" alt="" class="h-full w-full rounded-xl object-cover">
                    <span class="absolute bottom-3 left-3 right-3 truncate rounded-lg bg-white/90 px-2 py-0.5 text-center text-xs font-bold text-ucc-navy">{{ $n->name }}</span>
                </div>
            @endforeach
            <img src="{{ asset('images/vote.png') }}" alt="" class="anim-float absolute left-[calc(50%-2.5rem)] top-[calc(50%-2.5rem)] h-20 w-20 drop-shadow-xl" style="animation-delay: .6s">
        </div>
    </div>

    {{-- Contest cards --}}
    <div class="relative mx-auto max-w-6xl px-4 pb-10">
        <div class="grid gap-5 {{ [2 => 'md:grid-cols-2', 3 => 'md:grid-cols-2 lg:grid-cols-3'][$featuredContests->count()] ?? '' }}">
            @foreach ($featuredContests as $fc)
                <a href="{{ route('contests.show', $fc) }}" class="anim-pop group card-ucc overflow-hidden transition hover:-translate-y-1 hover:shadow-xl" style="animation-delay: {{ $loop->index * 0.15 }}s">
                    <div class="relative h-40 overflow-hidden bg-ucc-navy">
                        <img src="{{ $fc->bannerUrl() }}" alt="" loading="lazy" class="anim-zoom h-full w-full object-cover opacity-90">
                        <div class="absolute inset-0 bg-gradient-to-t from-ucc-navy/90 to-transparent"></div>
                        <span class="absolute left-4 top-4 rounded-full bg-white/90 px-3 py-1 text-xs font-extrabold text-ucc-navy">{{ $fc->priceLabel() }} per vote</span>
                        <h3 class="absolute bottom-3 left-4 right-4 text-xl font-extrabold text-white">{{ $fc->title }}</h3>
                    </div>
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex -space-x-3">
                                @foreach ($fc->nominees->take(5) as $n)
                                    <img src="{{ $n->photoUrl() }}" alt="{{ $n->name }}" title="{{ $n->name }} ({{ $n->code }})" class="h-10 w-10 rounded-full bg-white object-cover ring-2 ring-white">
                                @endforeach
                                @if ($fc->nominees->count() > 5)<span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-ucc-navy ring-2 ring-white">+{{ $fc->nominees->count() - 5 }}</span>@endif
                            </div>
                            <span class="font-bold text-ucc-red group-hover:underline">Vote →</span>
                        </div>
                        @if ($fc->show_tally && ($lead = $fc->nominees->first()) && $lead->votes > 0)
                            <p class="mt-3 text-sm text-slate-600">Leading: <strong class="text-ucc-navy">{{ $lead->name }}</strong> · {{ number_format($lead->votes) }} votes</p>
                        @endif
                        @if ($fc->ends_at)<p class="mt-1 text-xs font-semibold text-slate-500" data-countdown="{{ $fc->ends_at->toIso8601String() }}"></p>@endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Scrolling strip of every nominee (two copies so the loop is seamless) --}}
    @if ($allNominees->count() >= 3)
        <div class="relative overflow-hidden border-y border-slate-200 bg-white py-4">
            <div class="anim-photos flex w-max gap-4">
                @foreach ([1, 2] as $copy)
                    @foreach ($allNominees as [$n, $c])
                        <a href="{{ route('contests.show', $c) }}" class="flex flex-none items-center gap-3 rounded-full border border-slate-200 bg-slate-50 py-1.5 pl-1.5 pr-4 hover:border-ucc-navy" @if ($copy === 2) aria-hidden="true" tabindex="-1" @endif>
                            <img src="{{ $n->photoUrl() }}" alt="" loading="lazy" class="h-10 w-10 rounded-full object-cover">
                            <span class="text-sm">
                                <span class="block font-bold leading-tight text-ucc-navy">{{ $n->name }}</span>
                                <span class="text-xs text-slate-500">{{ $n->category ?: $c->title }} · code <span class="font-mono font-bold">{{ $n->code }}</span></span>
                            </span>
                        </a>
                    @endforeach
                @endforeach
            </div>
        </div>
    @endif
</section>
@endif

{{-- How it works --}}
<section class="mx-auto max-w-6xl px-4 py-14">
    <h2 class="text-center text-3xl font-extrabold text-ucc-navy">Vote in three steps</h2>
    <ol class="mt-8 grid gap-6 md:grid-cols-3">
        @foreach ([
            ['Verify', 'Tap the link in your SMS/email, verify with your UCC Google account, or visit your hall desk.', 'check', route('/google-verification')],
            ['Log in', 'Use your index number and the e-voting password sent to you.', 'id', route('/student')],
            ['Vote', 'Pick one candidate per portfolio (or skip), review, and submit. Done!', 'ballot', route('/student')],
        ] as $i => [$title, $text, $icon, $link])
            <li class="card-ucc relative p-6">
                <span class="absolute -top-4 left-6 flex h-9 w-9 items-center justify-center rounded-full bg-ucc-gold font-extrabold text-ucc-navy shadow">{{ $i + 1 }}</span>
                <x-icon :name="$icon" class="h-9 w-9 text-ucc-red"/>
                <h3 class="mt-3 text-lg font-bold text-ucc-navy">{{ $title }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $text }}</p>
                <a href="{{ $link }}" class="mt-3 inline-block text-sm font-semibold text-ucc-blue hover:underline">{{ $title }} →</a>
            </li>
        @endforeach
    </ol>
</section>

{{-- Paths --}}
<section class="bg-white py-14">
    <div class="mx-auto max-w-6xl px-4">
        <h2 class="text-center text-3xl font-extrabold text-ucc-navy">What would you like to do?</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['Vote', 'Cast your ballot in open elections.', 'images/ucc_general_voting.jpg', '/student', 'Voter login'],
                ['Am I registered?', 'Check that you are on the voter register.', 'images/hall.jpg', '/voters/register', 'Check now'],
                ['Nominations', 'Buy a voucher, fill your nomination form and upload documents.', 'images/agree.jpg', '/normination-landing-page', 'Start nomination'],
                ['Candidates', 'Follow your election and update your ballot profile.', 'images/vote-5676562_1920.jpg', '/candidate', 'Candidate login'],
                ['Results', 'Official results published by the Electoral Commission.', 'images/department.jpg', 'results', 'See results'],
                ['Electoral Commission', 'Administrators, moderators and verification officers.', 'images/special_voting.jpg', '/admin', 'Staff login'],
            ] as [$title, $text, $image, $route, $cta])
                <a href="{{ route($route) }}" class="group card-ucc overflow-hidden transition hover:-translate-y-1 hover:shadow-lg">
                    <div class="relative h-36 overflow-hidden bg-ucc-navy">
                        <img src="{{ asset($image) }}" alt="" loading="lazy" class="h-full w-full object-cover opacity-80 transition group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-ucc-navy/80 to-transparent"></div>
                        <h3 class="absolute bottom-3 left-4 text-lg font-bold text-white">{{ $title }}</h3>
                    </div>
                    <div class="p-4">
                        <p class="text-sm text-slate-600">{{ $text }}</p>
                        <p class="mt-3 text-sm font-bold text-ucc-red">{{ $cta }} →</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- WhatsApp voting --}}
<section class="mx-auto max-w-6xl px-4 py-14">
    <div class="card-ucc grid items-center overflow-hidden md:grid-cols-2">
        <img src="{{ asset('images/w1.jpeg') }}" alt="Student voting on a phone" loading="lazy" class="h-64 w-full object-cover md:h-full">
        <div class="p-6 sm:p-10">
            <span class="badge bg-green-100 text-green-800">New</span>
            <h2 class="mt-3 text-3xl font-extrabold text-ucc-navy">Vote on WhatsApp</h2>
            <p class="mt-2 text-slate-600">Prefer chat? Vote through our WhatsApp assistant with the same verified account.</p>
            <a href="https://vote.oyalo.net" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-[#25D366] px-6 py-3 font-bold text-white hover:brightness-95">
                <x-icon name="chat" class="h-5 w-5"/> Open WhatsApp voting
            </a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
@include('contests.partials.countdown-script')
<script type="module">
    async function loadOpenElections() {
        try {
            const res = await fetch(@json(route('elections.open')), { headers: { Accept: 'application/json' } });
            const data = res.ok ? await res.json() : [];
            document.getElementById('liveElectionList').replaceChildren(...data.map((poll) => {
                const chip = document.createElement('a');
                chip.href = @json(route('/student'));
                chip.className = 'rounded-full bg-white px-3 py-1 text-sm font-semibold text-ucc-navy shadow-sm hover:bg-ucc-gold';
                chip.textContent = poll.title;
                return chip;
            }));
            document.getElementById('liveElections').classList.toggle('hidden', data.length === 0);
        } catch (e) { /* the page still works without it */ }
    }
    loadOpenElections();
    window.uccLive?.onPollStatusChange(() => setTimeout(loadOpenElections, 500));
</script>
@endpush
