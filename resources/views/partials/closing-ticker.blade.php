{{--
    News-style crawl shown when any open election closes within 30 minutes.
    Data comes from /elections/open and refreshes when an election opens or closes (Reverb).
--}}
<div id="closingTicker" class="hidden border-b border-red-800 bg-ucc-red text-white" role="status" aria-live="polite">
    <div class="flex items-stretch">
        <span class="z-10 flex flex-none items-center gap-2 bg-ucc-navy px-3 text-xs font-extrabold uppercase tracking-wider sm:px-4">
            <span class="live-dot"></span> Closing soon
        </span>
        <div class="relative flex-1 overflow-hidden py-2">
            <div class="ticker-track flex w-max whitespace-nowrap text-sm font-semibold" data-ticker-track></div>
        </div>
    </div>
</div>
<script type="module">
    (() => {
        const bar = document.getElementById('closingTicker');
        const track = bar.querySelector('[data-ticker-track]');
        const WINDOW_MS = 30 * 60 * 1000;
        const offset = new Date(@json(now()->toIso8601String())) - Date.now(); // server minus device clock
        const voteUrl = @json(auth()->check() && auth()->user()->role === 'voter' ? route('/display/voting-card') : route('/student'));
        let polls = [];
        let lastKey = '';

        const fmt = (ms) => {
            const m = Math.floor(ms / 60000), s = Math.floor((ms % 60000) / 1000);
            return m > 0 ? `${m} min ${String(s).padStart(2, '0')} s` : `${s} seconds`;
        };

        async function load() {
            try {
                const res = await fetch(@json(route('elections.open')), { headers: { Accept: 'application/json' } });
                polls = res.ok ? await res.json() : [];
            } catch (e) { polls = []; }
        }

        function render() {
            const now = Date.now() + offset;
            const soon = polls
                .map((p) => ({ ...p, left: new Date(p.ends_at).getTime() - now }))
                .filter((p) => p.ends_at && p.left > 0 && p.left <= WINDOW_MS);

            bar.classList.toggle('hidden', soon.length === 0);
            if (!soon.length) return;

            // Rebuild only when the list changes; otherwise just update the countdown text.
            const key = soon.map((p) => p.id).join(',');
            if (key !== lastKey) {
                lastKey = key;
                track.replaceChildren();
                // Two copies so the crawl loops seamlessly.
                for (let copy = 0; copy < 2; copy++) {
                    soon.forEach((p) => {
                        const item = document.createElement('a');
                        item.href = voteUrl;
                        item.className = 'mx-6 inline-flex items-center gap-2 hover:underline';
                        item.innerHTML = '<span aria-hidden="true">⏰</span>';
                        const text = document.createElement('span');
                        text.dataset.poll = p.id;
                        item.append(text);
                        const sep = document.createElement('span');
                        sep.className = 'text-ucc-gold';
                        sep.textContent = '◆';
                        track.append(item, sep);
                    });
                }
            }
            soon.forEach((p) => track.querySelectorAll(`[data-poll="${p.id}"]`).forEach((el) => {
                el.textContent = `${p.title} closes in ${fmt(p.left)} — cast your vote now!`;
            }));
        }

        load().then(render);
        setInterval(render, 1000);
        setInterval(() => load().then(render), 60000);
        window.uccLive?.onPollStatusChange(() => setTimeout(() => load().then(render), 500));
    })();
</script>
