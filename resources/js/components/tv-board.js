import qrcode from 'qrcode-generator';

/**
 * Projector / TV scoreboard. Polls the static court feed and turns every change
 * into a moment the audience can see: point bursts, scorer ribbons, a shuttle
 * flying across the court, game/match point banners, game and match
 * celebrations, a VS intro when a match starts, and an idle carousel
 * (next match, queue, leaderboard, notices) between matches.
 */
export default ({ url, interval = 1000, labels = {} }) => ({
    data: null,
    online: true,
    clock: '',
    sound: false,
    // Effects
    burst: { 1: 0, 2: 0 },       // increments → re-triggers CSS via :key
    plus: [],                    // floating "+1"s
    ribbon: null,                // { name, team, key }
    fly: null,                   // { from, to, key }
    overlay: null,               // { type: 'start'|'game'|'match', ... }
    overlayTimer: null,
    slide: 0,
    slides: ['next', 'queue', 'leaderboard', 'notices'],
    qrSvg: '',
    swap: null,                  // { team, key } → the serving pair trades courts
    canFullscreen: !!document.documentElement.requestFullscreen, // not on iPhone

    init() {
        this.tick();
        setInterval(() => this.tick(), 1000);
        this.load();
        setInterval(() => this.load(), interval);
        setInterval(() => this.nextSlide(), 8000);
        document.addEventListener('visibilitychange', () => document.hidden || this.load());
    },

    tick() {
        const d = new Date();
        const p = (n) => String(n).padStart(2, '0');
        let h = d.getHours();
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        this.clock = this.bn(`${h}:${p(d.getMinutes())}`) + ' ' + ampm;
    },

    nextSlide() {
        if (this.data?.live) return;
        const available = this.slides.filter((s) => this.hasSlide(s));
        if (!available.length) return;
        const i = available.indexOf(this.slides[this.slide]);
        this.slide = this.slides.indexOf(available[(i + 1) % available.length]);
    },

    hasSlide(s) {
        const d = this.data || {};
        return { next: !!d.next, queue: (d.queue || []).length > 0, leaderboard: (d.leaderboard || []).length > 0, notices: (d.notices || []).length > 0 }[s];
    },

    get currentSlide() {
        const s = this.slides[this.slide];
        if (this.hasSlide(s)) return s;
        return this.slides.find((x) => this.hasSlide(x)) || 'empty';
    },

    async load() {
        try {
            const res = await fetch(`${url}?t=${Date.now()}`, { cache: 'no-store' });
            if (!res.ok) throw new Error();
            const next = await res.json();
            this.react(this.data, next);
            this.data = next;
            this.online = true;
            if (!this.qrSvg && next.join_url) this.makeQr(next.join_url);
        } catch {
            this.online = false;
        }
    },

    /** Compare the previous and new snapshot and fire the matching effects. */
    react(prev, next) {
        if (!prev) return;
        const a = prev.live;
        const b = next.live;

        // A new match started → VS intro
        if (b && (!a || a.id !== b.id) && b.moments?.total === 0) {
            this.show({ type: 'start', match: b }, 4500);
            this.play('start');
            return;
        }
        // The live match finished → winner celebration
        if (a && !b && next.last_result && next.last_result.id === a.id) {
            this.show({ type: 'match', result: next.last_result }, 9000);
            this.confetti(260);
            this.play('match');
            return;
        }
        if (!a || !b || a.id !== b.id) return;

        const before = a.moments?.total ?? 0;
        const after = b.moments?.total ?? 0;
        if (after > before && b.moments?.last) {
            const team = b.moments.last.team;
            this.burst[team]++;
            this.addPlus(team);
            const player = b.teams[team].players.find((p) => p.id === b.moments.last.player);
            this.ribbon = { name: player?.name ?? '', team, key: Date.now(), streak: b.moments.streak?.count ?? 1 };
            this.fly = { to: team, key: Date.now() };
            // Serving side won the rally → its two players switch right/left courts.
            if (b.serve?.swap && b.serve.team === team && a.serve?.team === team && b.teams[team].players.length > 1) {
                this.swap = { team, key: Date.now() };
                setTimeout(() => (this.swap = null), 900);
            }
            setTimeout(() => (this.ribbon = null), 2400);
            this.play('point');
        }
        // Service over (no point, the serve moved on) → short ribbon on the new serving side
        if (after === before && b.serve?.side_out && a.serve && b.serve && (a.serve.server !== b.serve.server || a.serve.team !== b.serve.team)) {
            const name = b.teams[b.serve.team].players.find((p) => p.id === b.serve.server)?.name ?? '';
            this.ribbon = { name: `${labels.serviceOver ?? ''} → ${name}`, team: b.serve.team, key: Date.now(), streak: 0 };
            setTimeout(() => (this.ribbon = null), 2400);
            this.play('start');
        }
        // A game was won (games-won count went up) → game celebration
        const wonBefore = a.games_won || { 1: 0, 2: 0 };
        const wonAfter = b.games_won || { 1: 0, 2: 0 };
        for (const t of [1, 2]) {
            if ((wonAfter[t] ?? 0) > (wonBefore[t] ?? 0) && !b.winner) {
                const g = b.games.find((x) => x.winner === t && !a.games.find((y) => y.no === x.no && y.winner));
                this.show({ type: 'game', team: t, name: b.teams[t].name, game: g }, 4000);
                this.confetti(120);
                this.play('game');
            }
        }
        if (b.winner && !a.winner) {
            this.show({ type: 'game', team: b.winner, name: b.teams[b.winner].name, final: true, game: b.games[b.games.length - 1] }, 4000);
            this.confetti(160);
        }
    },

    show(overlay, ms) {
        clearTimeout(this.overlayTimer);
        this.overlay = { ...overlay, key: Date.now() };
        this.overlayTimer = setTimeout(() => (this.overlay = null), ms);
    },

    addPlus(team) {
        const id = Date.now() + Math.random();
        this.plus.push({ id, team, x: 30 + Math.random() * 40 });
        setTimeout(() => (this.plus = this.plus.filter((p) => p.id !== id)), 1400);
    },

    score(team) {
        return this.data?.live?.current?.[team === 1 ? 't1' : 't2'] ?? 0;
    },

    /**
     * Team players ordered by where they stand, viewed from the side of the court:
     * team 1 (left panel) faces right, so its right court is at the bottom; team 2
     * faces left, so its right court is on top. Server and receiver are diagonal.
     */
    players(team) {
        const live = this.data?.live;
        const ps = [...(live?.teams?.[team]?.players || [])];
        const pos = live?.serve?.positions?.[team];
        if (!pos || ps.length < 2) return ps;
        const rank = (p) => ((p.id === pos.right) === (team === 1) ? 1 : 0);
        return ps.sort((a, b) => rank(a) - rank(b));
    },

    courtOf(team, id) {
        const serve = this.data?.live?.serve;
        if (!serve?.positions) return null;
        if ((this.data.live.teams[team].players || []).length < 2) return serve.court;
        return serve.positions[team]?.right === id ? 'right' : 'left';
    },

    courtLabel(team, id) {
        const c = this.courtOf(team, id);
        return c ? labels[c] ?? c : '';
    },

    swapClass(team, index) {
        if (!this.swap || this.swap.team !== team) return '';
        return index === 0 ? 'tv-swap-up' : 'tv-swap-down';
    },

    /** Last two commentary lines (older one dimmed), keyed so each new line animates in. */
    sayings() {
        const list = this.data?.live?.commentary || [];
        const total = this.data?.live?.moments?.total ?? 0;
        return list.slice(-2).map((c, i, arr) => ({ ...c, latest: i === arr.length - 1, key: `${total}-${list.length}-${i}-${c.text}` }));
    },

        /** The serving side is shown in yellow (team 1 before the serve is known). */
    hi(team) {
        return (this.data?.live?.serve?.team ?? 1) === team;
    },

    isServer(id) {
        return this.data?.live?.serve?.server === id;
    },

    bn(n) {
        return String(n ?? 0).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
    },

    makeQr(text) {
        const qr = qrcode(0, 'M');
        qr.addData(text);
        qr.make();
        this.qrSvg = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
    },

    toggleSound() {
        this.sound = !this.sound;
        if (this.sound) this.play('point');
    },

    fullscreen() {
        if (document.fullscreenElement) document.exitFullscreen();
        else document.documentElement.requestFullscreen?.();
    },

    /** Tiny synthesized sounds (no files to load). */
    play(kind) {
        if (!this.sound) return;
        try {
            this.ctx ??= new (window.AudioContext || window.webkitAudioContext)();
            const notes = { point: [880], game: [660, 880, 1100], match: [523, 659, 784, 1047, 1319], start: [440, 660] }[kind] || [880];
            notes.forEach((f, i) => {
                const o = this.ctx.createOscillator();
                const g = this.ctx.createGain();
                o.type = 'triangle';
                o.frequency.value = f;
                const t = this.ctx.currentTime + i * 0.12;
                g.gain.setValueAtTime(0.0001, t);
                g.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, t + 0.25);
                o.connect(g).connect(this.ctx.destination);
                o.start(t);
                o.stop(t + 0.3);
            });
        } catch {}
    },

    confetti(n) {
        window.celebrate?.(n);
    },
});
