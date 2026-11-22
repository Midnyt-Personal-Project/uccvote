@extends('layouts.admin')

@section('title', 'Live monitor')
@section('eyebrow', 'Strong room')
@section('actions')
    <span id="connection" class="badge-scheduled">Connecting…</span>
@endsection

@section('content')
<div class="grid gap-6 2xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <div id="polls" class="grid gap-6 lg:grid-cols-2"></div>
        <x-ui.empty id="noPolls" class="hidden" title="No live or recently closed elections" icon="signal">Open an election and results will stream in here.</x-ui.empty>

        <x-ui.section title="Turnout by hall" description="Voters who finished every open election.">
            <div id="halls" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"></div>
        </x-ui.section>
    </div>

    <x-ui.section title="Live activity" description="Voters signing in and finishing.">
        <ul id="feed" class="max-h-[70vh] space-y-2 overflow-y-auto text-sm">
            <li class="text-slate-500" data-placeholder>Waiting for activity…</li>
        </ul>
    </x-ui.section>
</div>
@endsection

@push('scripts')
<script type="module">
    let data = { polls: @json($stats), halls: @json($halls) };

    const el = (tag, cls, text) => {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    };

    function renderPolls() {
        const root = document.getElementById('polls');
        root.replaceChildren();
        document.getElementById('noPolls').classList.toggle('hidden', data.polls.length > 0);

        data.polls.forEach((poll) => {
            const card = el('article', 'card-ucc p-5');
            const head = el('div', 'flex items-start justify-between gap-3');
            const title = el('div');
            title.append(el('p', 'text-xs font-bold uppercase tracking-wider text-ucc-blue', poll.type), el('h2', 'text-lg font-bold text-ucc-navy', poll.title));
            const badge = el('span', poll.status === 'active' ? 'badge-live' : 'badge-closed');
            if (poll.status === 'active') badge.append(el('span', 'live-dot'));
            badge.append(document.createTextNode(poll.status === 'active' ? ' Live' : ' Closed'));
            head.append(title, badge);

            const kpis = el('div', 'mt-4 grid grid-cols-2 gap-3 text-center');
            [['Ballots cast', poll.ballots], ['Portfolio skips', poll.skipped]].forEach(([k, v]) => {
                const box = el('div', 'rounded-xl bg-slate-100 p-3');
                box.append(el('p', 'text-xs text-slate-500', k), el('p', 'text-3xl font-extrabold text-ucc-navy', Number(v).toLocaleString()));
                kpis.append(box);
            });
            card.append(head, kpis);

            if (poll.tallies_hidden) {
                card.append(el('p', 'mt-4 rounded-xl bg-ucc-cream p-3 text-sm text-ucc-navy', 'Results are hidden until this election closes.'));
            } else {
                Object.entries(poll.tallies).forEach(([portfolio, rows]) => {
                    const total = rows.reduce((n, r) => n + r.votes, 0) || 1;
                    const leader = rows.find((r) => !r.is_skip);
                    const section = el('section', 'mt-5');
                    section.append(el('h3', 'mb-2 text-xs font-bold uppercase tracking-wide text-slate-500', portfolio));
                    rows.forEach((r) => {
                        const pct = Math.round((r.votes / total) * 100);
                        const row = el('div', 'mb-3 flex items-center gap-3');
                        const img = el('img', 'h-9 w-9 flex-none rounded-lg bg-slate-200 object-cover');
                        img.src = r.photo || '/images/skip.svg';
                        img.alt = '';
                        const body = el('div', 'min-w-0 flex-1');
                        const line = el('div', 'flex justify-between gap-2 text-sm');
                        const name = el('span', r.is_skip ? 'italic text-slate-500' : 'truncate font-semibold text-ucc-navy', (r.number ? `#${r.number} ` : '') + r.name);
                        if (leader && r.id === leader.id && r.votes > 0) name.append(el('span', 'ml-1 text-ucc-gold', '★'));
                        line.append(name, el('span', 'flex-none tabular-nums text-slate-700', `${r.votes.toLocaleString()} · ${pct}%`));
                        const bar = el('div', 'mt-1 h-2 overflow-hidden rounded-full bg-slate-200');
                        const fill = el('div', `h-full rounded-full transition-all duration-700 ${r.is_skip ? 'bg-slate-400' : 'bg-ucc-gold'}`);
                        fill.style.width = pct + '%';
                        bar.append(fill);
                        body.append(line, bar);
                        row.append(img, body);
                        section.append(row);
                    });
                    card.append(section);
                });
            }
            root.append(card);
        });
    }

    function renderHalls() {
        const root = document.getElementById('halls');
        root.replaceChildren();
        data.halls.forEach((h) => {
            const pct = h.total ? Math.round((h.voted / h.total) * 100) : 0;
            const card = el('div', 'flex items-center gap-3 rounded-xl border border-slate-200 p-3');
            const img = el('img', 'h-11 w-11 flex-none rounded-full object-cover');
            img.src = h.logo;
            img.alt = '';
            const body = el('div', 'min-w-0 flex-1');
            const line = el('div', 'flex justify-between text-sm');
            line.append(el('span', 'truncate font-semibold text-ucc-navy', h.name), el('span', 'tabular-nums text-slate-600', `${pct}%`));
            const bar = el('div', 'mt-1 h-2 overflow-hidden rounded-full bg-slate-200');
            const fill = el('div', 'h-full rounded-full bg-ucc-navy transition-all duration-700');
            fill.style.width = pct + '%';
            bar.append(fill);
            body.append(line, bar, el('p', 'mt-1 text-xs text-slate-500', `${h.voted.toLocaleString()} voted · ${h.verified.toLocaleString()} verified · ${h.total.toLocaleString()} registered`));
            card.append(img, body);
            root.append(card);
        });
    }

    function addFeed(text, tone) {
        const feed = document.getElementById('feed');
        feed.querySelector('[data-placeholder]')?.remove();
        const li = el('li', `flex items-center gap-2 rounded-lg px-3 py-2 ${tone}`);
        li.append(el('span', 'text-xs tabular-nums text-slate-500', new Date().toLocaleTimeString()), el('span', null, text));
        feed.prepend(li);
        while (feed.children.length > 60) feed.lastChild.remove();
    }

    let pending;
    function refreshSoon() {
        clearTimeout(pending);
        pending = setTimeout(async () => {
            try {
                const res = await window.axios.get(@json(route('elections.live.stats')));
                data = res.data;
                renderPolls();
                renderHalls();
            } catch (e) { /* keep last numbers */ }
        }, 800);
    }

    renderPolls();
    renderHalls();

    const status = document.getElementById('connection');
    window.Echo?.connector?.pusher?.connection?.bind('state_change', ({ current }) => {
        const live = current === 'connected';
        status.className = live ? 'badge-live' : 'badge-closed';
        status.textContent = live ? '● Live' : 'Reconnecting…';
    });

    window.uccLive?.onTurnout(refreshSoon);
    window.uccLive?.onPollStatusChange(refreshSoon);
    window.Echo?.private('strongrooms')
        .listen('.VoteUpdated', refreshSoon)
        .listen('.user.logged.in', (e) => addFeed(`${e.schoolId} signed in (${e.hall ?? '—'})`, 'bg-ucc-cream'))
        .listen('.user.logged.out', (e) => { addFeed(`${e.schoolId} finished voting`, 'bg-green-50'); refreshSoon(); });
    setInterval(refreshSoon, 30000);
</script>
@endpush
