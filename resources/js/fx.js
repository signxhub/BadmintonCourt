/** Small UI effects: button ripples and celebration confetti. */
export function registerFx() {
    // Ripple on every button-like element.
    document.addEventListener('pointerdown', (e) => {
        const el = e.target.closest('.btn-primary, .btn-dark, .btn-outline, .btn-ghost, .chip, [data-ripple]');
        if (!el || el.disabled || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const r = el.getBoundingClientRect();
        const size = Math.max(r.width, r.height) * 2;
        const dot = document.createElement('span');
        dot.className = 'fx-ripple';
        dot.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX - r.left - size / 2}px;top:${e.clientY - r.top - size / 2}px`;
        if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
        el.style.overflow = 'hidden';
        el.appendChild(dot);
        setTimeout(() => dot.remove(), 650);
    });

    // Floating "+১" from scoring-pad buttons (data-plus1)
    document.addEventListener('pointerdown', (e) => {
        const el = e.target.closest('[data-plus1]');
        if (!el || el.disabled || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const r = el.getBoundingClientRect();
        const tag = document.createElement('span');
        tag.className = 'fx-plus1';
        tag.textContent = '+১';
        tag.style.left = `${r.right - 56}px`;
        tag.style.top = `${r.top + r.height / 2 - 20}px`;
        document.body.appendChild(tag);
        setTimeout(() => tag.remove(), 900);
    });

    // Confetti in brand colours: window.celebrate() or Livewire $this->dispatch('celebrate').
    window.celebrate = (count = 140) => {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const c = document.createElement('canvas');
        c.className = 'fixed inset-0 z-[150] pointer-events-none';
        c.width = innerWidth * devicePixelRatio;
        c.height = innerHeight * devicePixelRatio;
        c.style.width = '100%';
        c.style.height = '100%';
        document.body.appendChild(c);
        const ctx = c.getContext('2d');
        ctx.scale(devicePixelRatio, devicePixelRatio);
        const colors = ['#FFD300', '#000000', '#FFFFFF', '#FFD300'];
        const parts = Array.from({ length: count }, () => ({
            x: innerWidth / 2 + (Math.random() - 0.5) * 120,
            y: innerHeight * 0.35,
            vx: (Math.random() - 0.5) * 14,
            vy: -Math.random() * 14 - 4,
            s: Math.random() * 7 + 4,
            r: Math.random() * Math.PI,
            vr: (Math.random() - 0.5) * 0.4,
            c: colors[(Math.random() * colors.length) | 0],
        }));
        const start = performance.now();
        const tick = (t) => {
            ctx.clearRect(0, 0, innerWidth, innerHeight);
            for (const p of parts) {
                p.vy += 0.35; p.vx *= 0.99; p.x += p.vx; p.y += p.vy; p.r += p.vr;
                ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r);
                ctx.fillStyle = p.c; ctx.strokeStyle = 'rgba(0,0,0,.25)';
                ctx.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); ctx.strokeRect(-p.s / 2, -p.s / 4, p.s, p.s / 2);
                ctx.restore();
            }
            if (t - start < 2600) requestAnimationFrame(tick); else c.remove();
        };
        requestAnimationFrame(tick);
    };
    document.addEventListener('livewire:init', () => window.Livewire.on('celebrate', () => window.celebrate()));
}

/** iOS Safari ignores user-scalable=no: block pinch gestures explicitly. */
export function disableZoom() {
    const stop = (e) => e.preventDefault();
    document.addEventListener('gesturestart', stop, { passive: false });
    document.addEventListener('gesturechange', stop, { passive: false });
    document.addEventListener('touchmove', (e) => { if (e.touches.length > 1) e.preventDefault(); }, { passive: false });
    // Double-tap zoom is disabled by `touch-action: manipulation` (CSS), which keeps
    // fast repeated taps on the scoring pad working.
}
