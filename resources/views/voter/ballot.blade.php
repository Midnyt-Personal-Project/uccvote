@extends('layouts.ucc')

@section('title', $poll->title)

@section('header-actions')
    <a href="{{ route('/display/voting-card') }}" class="rounded-lg border border-white/30 px-3 py-1.5 font-semibold hover:bg-white/10">← My elections</a>
@endsection

@section('content')
@php
    $settings = $poll->pollSettings;
    $hidePictures = (bool) optional($settings)->hide_profile_pictures;
    $showNumbers = optional($settings)->display_ballot_numbers ?? true;
    $showTeaser = (bool) optional($settings)->show_teaser;
    $showBio = (bool) optional($settings)->allow_candidate_biographies;
    $showCgpa = (bool) optional($settings)->show_candidate_cgpa;
@endphp

{{-- Shown (and cannot be dismissed) when this election ends or is paused while the voter is on the ballot. --}}
<dialog id="closedDialog" class="w-full max-w-md rounded-2xl p-0 backdrop:bg-ucc-navy/80">
    <div class="p-6 text-center">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 text-ucc-red"><x-icon name="clock" class="h-9 w-9"/></span>
        <h2 class="mt-4 text-xl font-extrabold text-ucc-navy" data-closed-title>Voting has ended</h2>
        <p class="mt-2 text-slate-600"><strong>{{ $poll->title }}</strong> is no longer accepting votes. The choices on this page were <strong>not submitted</strong> and cannot be counted.</p>
    </div>
    <div class="grid gap-2 border-t bg-slate-50 px-6 py-4">
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ucc w-full py-3"><x-icon name="logout" class="h-5 w-5"/> Log out</button></form>
        <a href="{{ route('/display/voting-card') }}" class="btn-ucc-outline w-full">See my other elections</a>
    </div>
</dialog>

<div class="mb-6">
    <span class="badge-scheduled">{{ $poll->poll_type }}</span>
    <h1 class="mt-2 text-3xl font-extrabold text-ucc-navy">{{ $poll->title }}</h1>
    <p class="mt-1 text-slate-600">Choose one candidate for each portfolio{{ $poll->allow_skip ? ', or skip it' : '' }}. You can review your choices before submitting.</p>
</div>

<div class="lg:grid lg:grid-cols-[220px_1fr] lg:gap-8">
    {{-- Portfolio navigation / progress --}}
    <aside class="mb-6 lg:mb-0">
        <div class="card-ucc sticky top-4 p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Progress</p>
            <p class="mt-1 text-2xl font-extrabold text-ucc-navy"><span id="doneCount">0</span> / {{ $portfolios->count() }}</p>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200"><div id="progressBar" class="h-full w-0 bg-ucc-gold transition-all"></div></div>
            <ol class="mt-4 hidden space-y-1 text-sm lg:block">
                @foreach ($portfolios as $portfolio)
                    <li><a href="#portfolio-{{ $portfolio->id }}" class="flex items-center gap-2 rounded-lg px-2 py-1 text-slate-700 hover:bg-slate-100" data-nav="{{ $portfolio->id }}">
                        <span class="h-2.5 w-2.5 flex-none rounded-full bg-slate-300" data-dot="{{ $portfolio->id }}"></span>{{ $portfolio->name }}</a></li>
                @endforeach
            </ol>
        </div>
    </aside>

    <form id="voteForm" action="{{ route('submit.vote') }}" method="POST" class="space-y-8">
        @csrf
        <input type="hidden" name="poll_id" value="{{ $poll->id }}">

        @foreach ($portfolios as $portfolio)
            <section id="portfolio-{{ $portfolio->id }}" class="card-ucc scroll-mt-4 p-5" data-portfolio="{{ $portfolio->id }}" data-name="{{ $portfolio->name }}">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-xl font-bold text-ucc-navy">{{ $portfolio->name }}</h2>
                    <span class="hidden rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700" data-missing="{{ $portfolio->id }}">Choose one</span>
                </div>
                <fieldset class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <legend class="sr-only">{{ $portfolio->name }}</legend>
                    @foreach ($candidates->get($portfolio->id, collect()) as $candidate)
                        @php $label = $candidate->is_skip ? 'Skipped' : ($candidate->team_name ?: trim($candidate->first_name.' '.$candidate->last_name)); @endphp
                        <label class="group relative flex cursor-pointer flex-col items-center rounded-2xl border-2 p-4 text-center transition
                                      {{ $candidate->is_skip ? 'border-dashed border-slate-300 bg-slate-50 hover:border-slate-500' : 'border-slate-200 hover:border-ucc-gold' }}
                                      has-[:checked]:border-ucc-navy has-[:checked]:bg-ucc-cream has-[:checked]:ring-2 has-[:checked]:ring-ucc-gold"
                               data-choice data-label="{{ $label }}" data-number="{{ $candidate->is_skip ? '' : $candidate->ballot_number }}"
                               data-image="{{ ! $candidate->is_skip && ! $hidePictures && $candidate->image_path ? asset('storage/'.$candidate->image_path) : '' }}">
                            <input type="radio" class="peer sr-only" name="votes[{{ $portfolio->id }}]" value="{{ $candidate->is_skip ? 'skip' : $candidate->id }}" required>

                            @if ($candidate->is_skip)
                                <span class="mb-3 flex h-24 w-24 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                                    <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.36 5.64A9 9 0 105.64 18.36 9 9 0 0018.36 5.64zM5.64 5.64l12.72 12.72"/></svg>
                                </span>
                                <span class="font-bold text-slate-700">Skip this portfolio</span>
                                <span class="mt-1 text-xs text-slate-500">No vote will be counted for any candidate here. Skips are recorded and shown in the results.</span>
                            @else
                                @if ($hidePictures || ! $candidate->image_path)
                                    <span class="mb-3 flex h-24 w-24 items-center justify-center rounded-full bg-ucc-navy text-2xl font-extrabold text-ucc-gold">
                                        {{ $showNumbers ? '#'.$candidate->ballot_number : mb_substr($label, 0, 1) }}
                                    </span>
                                @else
                                    <img src="{{ asset('storage/'.$candidate->image_path) }}" alt="{{ $label }}" class="mb-3 h-28 w-28 rounded-2xl object-cover shadow" loading="lazy">
                                @endif
                                <span class="font-bold text-ucc-navy">{{ $label }}</span>
                                @if ($showNumbers)
                                    <span class="mt-1 rounded-full bg-ucc-gold px-2.5 py-0.5 text-xs font-bold text-ucc-navy">Ballot #{{ $candidate->ballot_number }}</span>
                                @endif
                                @if ($showTeaser && $candidate->teaser)
                                    <span class="mt-2 text-sm italic text-slate-600">“{{ $candidate->teaser }}”</span>
                                @endif
                                @if ($showCgpa && $candidate->cgpa)
                                    <span class="mt-1 text-xs text-slate-500">CGPA {{ $candidate->cgpa }}</span>
                                @endif
                                @if ($showBio && $candidate->biography)
                                    <details class="mt-2 w-full text-left text-xs text-slate-600"><summary class="cursor-pointer font-semibold text-ucc-blue">Biography</summary>{{ $candidate->biography }}</details>
                                @endif
                            @endif

                            <span class="absolute right-3 top-3 hidden h-7 w-7 items-center justify-center rounded-full bg-ucc-navy text-white peer-checked:flex" aria-hidden="true">✓</span>
                        </label>
                    @endforeach
                </fieldset>
            </section>
        @endforeach

        <div class="sticky bottom-4 z-10">
            <button type="button" id="reviewBtn" class="btn-ucc w-full py-4 text-lg shadow-lg">Review my ballot</button>
        </div>
    </form>
</div>

{{-- Review dialog --}}
<dialog id="reviewDialog" class="w-full max-w-lg rounded-2xl p-0 backdrop:bg-ucc-navy/60">
    <div class="bg-ucc-navy px-6 py-4 text-white">
        <h2 class="text-lg font-bold">Confirm your ballot</h2>
        <p class="text-sm text-ucc-gold-light">Once submitted your vote cannot be changed.</p>
    </div>
    <ul id="reviewList" class="max-h-[50vh] divide-y overflow-y-auto px-6"></ul>
    <div class="flex gap-3 border-t bg-slate-50 px-6 py-4">
        <button type="button" id="editBtn" class="btn-ucc-outline flex-1">Change</button>
        <button type="button" id="submitBtn" class="btn-ucc-gold flex-1">Submit vote</button>
    </div>
</dialog>
@endsection

@push('scripts')
<script type="module">
    const form = document.getElementById('voteForm');
    const sections = [...document.querySelectorAll('[data-portfolio]')];
    const dialog = document.getElementById('reviewDialog');

    function chosen(section) {
        return section.querySelector('input[type=radio]:checked');
    }

    function refresh() {
        let done = 0;
        sections.forEach((s) => {
            const ok = !!chosen(s);
            done += ok ? 1 : 0;
            document.querySelector(`[data-dot="${s.dataset.portfolio}"]`)?.classList.toggle('bg-ucc-gold', ok);
            if (ok) document.querySelector(`[data-missing="${s.dataset.portfolio}"]`).classList.add('hidden');
        });
        document.getElementById('doneCount').textContent = done;
        document.getElementById('progressBar').style.width = `${(done / sections.length) * 100}%`;
        return done;
    }

    form.addEventListener('change', (e) => {
        refresh();
        // Move on to the next unanswered portfolio.
        const next = sections.find((s) => !chosen(s));
        if (e.target.type === 'radio' && next) setTimeout(() => next.scrollIntoView({ behavior: 'smooth', block: 'start' }), 250);
    });

    document.getElementById('reviewBtn').addEventListener('click', () => {
        const missing = sections.filter((s) => !chosen(s));
        missing.forEach((s) => document.querySelector(`[data-missing="${s.dataset.portfolio}"]`).classList.remove('hidden'));
        if (missing.length) {
            missing[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }

        const list = document.getElementById('reviewList');
        list.replaceChildren();
        sections.forEach((s) => {
            const card = chosen(s).closest('[data-choice]');
            const li = document.createElement('li');
            li.className = 'flex items-center gap-3 py-3';
            if (card.dataset.image) {
                const img = document.createElement('img');
                img.src = card.dataset.image;
                img.alt = '';
                img.className = 'h-10 w-10 rounded-lg object-cover';
                li.append(img);
            }
            const text = document.createElement('div');
            const p = document.createElement('p');
            p.className = 'text-xs font-semibold uppercase text-slate-500';
            p.textContent = s.dataset.name;
            const c = document.createElement('p');
            c.className = card.dataset.label === 'Skipped' ? 'font-semibold text-slate-500' : 'font-bold text-ucc-navy';
            c.textContent = card.dataset.label + (card.dataset.number ? ` (#${card.dataset.number})` : '');
            text.append(p, c);
            li.append(text);
            list.append(li);
        });
        dialog.showModal();
    });

    // ---- Election ended while voting -------------------------------------
    const closedDialog = document.getElementById('closedDialog');
    const endsAt = @json(optional($poll->endsAt())->toIso8601String());
    const clockOffset = new Date(@json(now()->toIso8601String())) - Date.now(); // server minus device clock
    const serverNow = () => Date.now() + clockOffset;
    let closed = false;

    function showClosed(title = 'Voting has ended') {
        if (closed) return;
        closed = true;
        dialog.close();
        document.getElementById('reviewBtn').disabled = true;
        form.querySelectorAll('input').forEach((i) => (i.disabled = true));
        closedDialog.querySelector('[data-closed-title]').textContent = title;
        closedDialog.showModal();
    }
    closedDialog.addEventListener('cancel', (e) => e.preventDefault()); // Esc cannot dismiss it

    const hasEnded = () => endsAt && serverNow() >= new Date(endsAt).getTime();
    setInterval(() => { if (hasEnded()) showClosed(); }, 1000);

    document.getElementById('editBtn').addEventListener('click', () => dialog.close());
    document.getElementById('submitBtn').addEventListener('click', (e) => {
        if (hasEnded()) return showClosed();
        e.target.disabled = true;
        e.target.textContent = 'Submitting…';
        form.submit();
    });

    refresh();

    // Reverb: the Electoral Commission closed or paused this election.
    window.uccLive?.onPollStatusChange((data) => {
        if (Number(data.pollId) === {{ $poll->id }} && data.status !== 'active') {
            showClosed(data.status === 'inactive' ? 'Voting has been paused' : 'Voting has ended');
        }
    });
</script>
@endpush
