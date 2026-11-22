<script>
    (function () {
        const els = document.querySelectorAll('[data-countdown]');
        if (!els.length) return;
        const tick = () => els.forEach((el) => {
            const ms = new Date(el.dataset.countdown) - Date.now();
            if (ms <= 0) { el.textContent = 'Voting has closed'; return; }
            const d = Math.floor(ms / 864e5), h = Math.floor(ms / 36e5) % 24, m = Math.floor(ms / 6e4) % 60, s = Math.floor(ms / 1e3) % 60;
            el.textContent = 'Closes in ' + (d ? d + 'd ' : '') + String(h).padStart(2, '0') + 'h ' + String(m).padStart(2, '0') + 'm ' + String(s).padStart(2, '0') + 's';
        });
        tick();
        setInterval(tick, 1000);
    })();
</script>
