/**
 * Polls the static court snapshot (public/feed/court-N.json) and keeps the
 * scoreboard in sync without page reloads.
 */
export default ({ url, interval = 1500 }) => ({
    data: null,
    flash: { 1: false, 2: false },
    online: true,
    timer: null,

    init() {
        this.load();
        this.timer = setInterval(() => this.load(), interval);
        document.addEventListener('visibilitychange', () => document.hidden || this.load());
    },

    destroy() {
        clearInterval(this.timer);
    },

    async load() {
        try {
            const res = await fetch(`${url}?t=${Date.now()}`, { cache: 'no-store' });
            if (!res.ok) throw new Error();
            const next = await res.json();
            const prev = this.data?.live?.current;
            const cur = next?.live?.current;
            if (prev && cur && this.data.live.id === next.live.id) {
                if (cur.t1 > prev.t1) this.pulse(1);
                if (cur.t2 > prev.t2) this.pulse(2);
            }
            this.data = next;
            this.online = true;
        } catch {
            this.online = false;
        }
    },

    pulse(team) {
        this.flash[team] = true;
        setTimeout(() => (this.flash[team] = false), 650);
    },

    score(team) {
        return this.data?.live?.current?.[team === 1 ? 't1' : 't2'] ?? 0;
    },

    bn(n) {
        return String(n ?? 0).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
    },
});
