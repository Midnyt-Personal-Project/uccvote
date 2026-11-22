<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Public Room · UCC e-Vote</title>
    <link rel="icon" href="{{ asset('images/logo60.jpg') }}" type="image/jpeg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .flash { animation: room-flash 1.2s ease-out; }
        @keyframes room-flash { 0% { background: rgba(245, 184, 0, .55); } 100% { background: transparent; } }
        .wall-in { animation: wall-in .4s ease-out; }
        @keyframes wall-in { from { transform: scale(.6); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .wall-out { transition: transform .35s, opacity .35s; transform: scale(.4); opacity: 0; }
        /* Portfolios rotate one at a time; the fixed height stops the screen jumping. */
        #polls { min-height: 34rem; }
        .slide-in { animation: slide-in .5s cubic-bezier(.2,.7,.3,1); }
        @keyframes slide-in { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    </style>
</head>
<body class="min-h-screen bg-ucc-navy-dark text-white antialiased">
    <header class="border-b border-white/10 bg-ucc-navy">
        <div class="flex flex-wrap items-center gap-3 px-4 py-3 sm:px-6">
            <img src="{{ asset('images/ucc.png') }}" alt="University of Cape Coast crest" class="h-11 w-11 flex-none rounded-full bg-white object-contain p-0.5">
            <div class="min-w-0 flex-1 leading-tight">
                <p class="text-xs font-bold uppercase tracking-widest text-ucc-gold">Public Room</p>
                <h1 class="truncate text-lg font-extrabold sm:text-xl">{{ $scopeLabel }}</h1>
            </div>
            <span id="clock" class="hidden font-mono text-lg tabular-nums text-white/80 sm:inline"></span>
            <span id="connection" class="badge bg-white/10 text-white">Connecting…</span>
            <button type="button" id="fullscreen" class="hidden rounded-lg border border-white/20 px-3 py-1.5 text-sm font-semibold hover:bg-white/10 sm:inline-flex">Full screen</button>
            @php $staffHome = ['admin' => route('/dashboard'), 'super_moderator' => route('nomination-management'), 'moderator' => route('/verification'), 'verification_officer' => route('/verification')][auth()->user()->role] ?? null; @endphp
            @if ($staffHome)
                <a href="{{ $staffHome }}" class="rounded-lg border border-white/20 px-3 py-1.5 text-sm font-semibold hover:bg-white/10">Staff area</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-lg bg-ucc-red px-3 py-1.5 text-sm font-semibold hover:brightness-110">Log out</button></form>
        </div>
        <div class="ucc-stripe"></div>
        @include('partials.closing-ticker')
    </header>

    @include('partials.pending-nominations', ['dark' => true])

    @if ($masked)
        <p class="bg-ucc-gold px-4 py-2 text-center text-sm font-semibold text-ucc-navy">Candidate names are shown as codes, listed alphabetically. Vote counts update live.</p>
    @endif

    <main class="grid gap-6 p-4 sm:p-6 xl:grid-cols-[1fr_440px]">
        <div id="polls" class="space-y-6"></div>

        <aside class="space-y-3">
            <div class="rounded-2xl bg-white/5 p-4 ring-1 ring-white/10 xl:sticky xl:top-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-bold">Voters now</h2>
                    <span id="wallCount" class="badge bg-white/10 text-white">0</span>
                </div>
                <div class="mt-2 flex flex-wrap gap-3 text-xs text-white/70">
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-ucc-blue ring-2 ring-sky-300"></span>Verified</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-green-500 ring-2 ring-green-300"></span>Signed in &amp; voting</span>
                    <span class="flex items-center gap-1.5">Disappears when done</span>
                </div>
                <ul id="wall" class="mt-4 grid max-h-[76vh] grid-cols-2 gap-4 overflow-y-auto sm:grid-cols-3 xl:grid-cols-3"></ul>
                <p id="wallEmpty" class="mt-4 text-sm text-white/60">No voters signed in or verified yet today.</p>
            </div>
        </aside>
    </main>

<script type="module">
    let data = @json($data);
    const masked = @json($masked);
    const halls = @json($halls);
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined && text !== null) n.textContent = text; return n; };
    const previous = new Map(); // candidate id -> last shown value, to flash changes

    // ---- Portfolio carousel ----------------------------------------------
    // Only one portfolio is on screen at a time; the slideshow moves on to the
    // next one every SLIDE_MS so the whole ballot never shows at once.
    const SLIDE_MS = 12000;
    let polls = data.polls;
    let slides = [];
    let index = 0;
    let timer = null;

    const slideKey = (s) => `${s.poll.id}:${s.portfolio.name}`;

    function buildSlides() {
        slides = polls.flatMap((poll) => poll.portfolios.map((portfolio) => ({ poll, portfolio })));
    }

    function renderSlide({ animate = true } = {}) {
        const root = document.getElementById('polls');
        root.replaceChildren();

        if (!slides.length) {
            root.append(el('div', 'rounded-2xl bg-white/5 p-10 text-center text-white/70 ring-1 ring-white/10', 'No election is running for your hall right now.'));
            return;
        }

        index = ((index % slides.length) + slides.length) % slides.length;
        const { poll, portfolio } = slides[index];

        const wrap = el('div', animate ? 'slide-in' : '');

        // White banner: election type, title and the running totals.
        const banner = el('div', 'rounded-2xl bg-white p-4 text-ucc-navy shadow-lg sm:p-5');
        const head = el('div', 'flex flex-wrap items-start justify-between gap-3');
        const t = el('div', 'min-w-0');
        t.append(
            el('p', 'text-[11px] font-extrabold uppercase tracking-[0.2em] text-ucc-blue', poll.type),
            el('h2', 'mt-0.5 text-2xl font-extrabold leading-tight text-ucc-navy sm:text-3xl', poll.title),
        );
        const badge = el('span', poll.status === 'active' ? 'badge-live' : 'badge-closed');
        if (poll.status === 'active') badge.append(el('span', 'live-dot'));
        badge.append(document.createTextNode(poll.status === 'active' ? ' Live' : ' Closed'));
        head.append(t, badge);
        banner.append(head);

        const stats = el('div', 'mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3');
        const stat = (label, value) => {
            const box = el('div', 'rounded-xl bg-slate-50 px-3 py-2 text-center ring-1 ring-slate-200');
            box.append(
                el('p', 'text-[10px] font-bold uppercase tracking-wider text-slate-500', label),
                el('p', 'text-2xl font-extrabold tabular-nums text-ucc-navy sm:text-3xl', Number(value || 0).toLocaleString()),
            );
            return box;
        };
        stats.append(
            stat('Ballots cast', poll.ballots),
            stat('Total voters', poll.voters),
            stat('Verified', poll.verified),
            stat('Skipped', poll.skipped),
        );
        banner.append(stats);
        wrap.append(banner);

        const card = el('section', 'mt-4 rounded-2xl bg-white/5 p-4 ring-1 ring-white/10 sm:p-6');
        const title = el('div', 'mb-4 flex flex-wrap items-baseline justify-between gap-2');
        title.append(el('h3', 'text-base font-extrabold uppercase tracking-wider text-ucc-gold sm:text-lg', portfolio.name));
        if (slides.length > 1) {
            title.append(el('span', 'text-sm font-semibold tabular-nums text-white/40', `${index + 1} / ${slides.length}`));
        }
        card.append(title);

        const grid = el('div', 'grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 2xl:grid-cols-4');
        portfolio.candidates.forEach((c) => {
            const value = c.votes;
            const changed = previous.has(c.id) && previous.get(c.id) !== value;
            previous.set(c.id, value);

            const tile = el('div', `relative overflow-hidden rounded-2xl ${c.is_skip ? 'bg-white/5 ring-1 ring-dashed ring-white/20' : 'bg-white text-ucc-navy'} ${changed ? 'flash' : ''}`);
            const img = el('img', `aspect-square w-full object-cover ${c.is_skip ? 'opacity-60 p-6' : ''}`);
            img.src = c.photo; img.alt = c.name; img.loading = 'lazy';
            img.onerror = () => { img.src = '/images/ucc.png'; };
            tile.append(img);

            const body = el('div', 'p-3 sm:p-4');
            body.append(el('p', `line-clamp-2 min-h-[2.75rem] font-bold leading-snug ${c.is_skip ? 'italic text-white/80' : 'text-ucc-navy'} ${masked ? 'font-mono text-lg tracking-[0.15em]' : 'text-base sm:text-lg'}`, c.name));
            const line = el('div', 'mt-1 flex items-baseline justify-between gap-2');
            line.append(el('span', 'text-3xl font-extrabold tabular-nums', Number(c.votes).toLocaleString()), el('span', `text-sm font-semibold ${c.is_skip ? 'text-white/60' : 'text-slate-500'}`, `${c.pct}%`));
            const bar = el('div', `mt-2 h-2.5 overflow-hidden rounded-full ${c.is_skip ? 'bg-white/10' : 'bg-slate-200'}`);
            const fill = el('div', `h-full rounded-full transition-all duration-700 ${c.is_skip ? 'bg-white/50' : 'bg-ucc-gold'}`);
            fill.style.width = `${c.pct}%`;
            bar.append(fill);
            body.append(line, bar);
            tile.append(body);
            grid.append(tile);
        });
        card.append(grid);
        wrap.append(card);
        root.append(wrap);

        if (slides.length > 1) {
            const dots = el('div', 'mt-4 flex flex-wrap items-center justify-center gap-1.5');
            slides.forEach((s, i) => {
                const dot = el('button', `h-2 rounded-full transition-all ${i === index ? 'w-8 bg-ucc-gold' : 'w-2 bg-white/25 hover:bg-white/50'}`);
                dot.type = 'button';
                dot.title = `${s.poll.title} · ${s.portfolio.name}`;
                dot.setAttribute('aria-label', dot.title);
                dot.addEventListener('click', () => { index = i; renderSlide(); restartTimer(); });
                dots.append(dot);
            });
            root.append(dots);
        }
    }

    function nextSlide() {
        index += 1;
        renderSlide();
    }

    function restartTimer() {
        clearInterval(timer);
        timer = slides.length > 1 ? setInterval(nextSlide, SLIDE_MS) : null;
    }

    /** New stats from the room feed — keep the current portfolio on screen. */
    function applyPolls(next) {
        const current = slides[index] ? slideKey(slides[index]) : null;
        polls = next;
        buildSlides();
        if (current) {
            const found = slides.findIndex((s) => slideKey(s) === current);
            if (found >= 0) index = found;
        }
        renderSlide({ animate: false });
        if (!timer && slides.length > 1) restartTimer();
    }

    // ---- Voter wall ------------------------------------------------------
    const wall = new Map(); // schoolId -> li
    function wallCount() {
        document.getElementById('wallCount').textContent = wall.size;
        document.getElementById('wallEmpty').classList.toggle('hidden', wall.size > 0);
    }
    function upsertVoter(v) {
        const list = document.getElementById('wall');
        if (v.state === 'done') {
            const li = wall.get(v.schoolId);
            if (li) { li.classList.add('wall-out'); setTimeout(() => li.remove(), 380); wall.delete(v.schoolId); wallCount(); }
            return;
        }
        let li = wall.get(v.schoolId);
        if (!li) {
            li = el('li', 'wall-in flex flex-col items-center text-center');
            const img = el('img', 'h-20 w-20 rounded-full bg-white/10 object-cover ring-4');
            img.alt = '';
            img.onerror = () => { img.src = '/images/ucc.png'; };
            li.append(img, el('p', 'mt-1 w-full truncate text-sm font-semibold'), el('p', 'w-full truncate font-mono text-[11px] text-white/60'));
            list.prepend(li);
            wall.set(v.schoolId, li);
        }
        const [img, name, id] = li.children;
        img.src = v.image || '/images/ucc.png';
        img.className = `h-20 w-20 rounded-full bg-white/10 object-cover ring-4 ${v.state === 'voting' ? 'ring-green-400' : 'ring-sky-400'}`;
        name.textContent = v.name;
        id.textContent = v.schoolId;
        wallCount();
    }
    data.wall.forEach(upsertVoter);
    buildSlides();
    renderSlide();
    restartTimer();

    // ---- Live updates ----------------------------------------------------
    let pending;
    function refreshSoon() {
        clearTimeout(pending);
        pending = setTimeout(async () => {
            try {
                const res = await window.axios.get(@json(route('room.stats')));
                applyPolls(res.data.polls);
            } catch (e) { /* keep showing the last numbers */ }
        }, 700);
    }
    window.uccLive?.onTurnout(refreshSoon);
    window.uccLive?.onPollStatusChange(refreshSoon);
    halls.forEach((h) => window.Echo?.private(`room.hall.${h}`).listen('.voter.presence', upsertVoter));
    setInterval(refreshSoon, 20000); // safety net if the socket drops

    const status = document.getElementById('connection');
    window.Echo?.connector?.pusher?.connection?.bind('state_change', ({ current }) => {
        const live = current === 'connected';
        status.className = live ? 'badge-live' : 'badge bg-white/10 text-white';
        status.textContent = live ? '● Live' : 'Reconnecting…';
    });

    const clock = document.getElementById('clock');
    setInterval(() => (clock.textContent = new Date().toLocaleTimeString()), 1000);
    document.getElementById('fullscreen').addEventListener('click', () => document.documentElement.requestFullscreen?.());
</script>
</body>
</html>
