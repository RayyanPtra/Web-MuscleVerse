// Leaderboard: muat ulang hasil room tiap 30 detik selama permainan masih berjalan.
(() => {
    const box = document.querySelector('[data-room-url]');
    if (!box) return;

    const INTERVAL = 30000;
    let timer = null;

    const schedule = () => {
        clearTimeout(timer);
        if (box.dataset.roomLive === '1' && !document.hidden) timer = setTimeout(refresh, INTERVAL);
    };

    async function refresh() {
        try {
            const res = await fetch(box.dataset.roomUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            box.innerHTML = data.html;
            box.dataset.roomLive = data.live ? '1' : '0';
        } catch (err) {
            console.warn('Gagal memuat ulang hasil room', err);
        }
        schedule();
    }

    // Hemat request: berhenti saat tab tidak dilihat, lanjut saat dibuka lagi
    document.addEventListener('visibilitychange', () => (document.hidden ? clearTimeout(timer) : refresh()));
    schedule();
})();
