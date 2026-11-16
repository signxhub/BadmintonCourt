import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import pinPad from './components/pin-pad';
import liveBoard from './components/live-board';
import tvBoard from './components/tv-board';
import teamDrag from './components/team-drag';
import { qrReader, qrImage } from './components/bangla-qr';
import ogAuto from './components/og-auto';
import { registerPush } from './push';
import { registerFx, disableZoom } from './fx';
import { registerPwa } from './pwa';

// Toasts: window.toast('…') or Livewire $this->dispatch('toast', message: '…')
Alpine.store('toasts', {
    items: [],
    push(message, type = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, message, type });
        setTimeout(() => this.remove(id), type === 'demo' ? 7000 : 3800);
    },
    remove(id) {
        this.items = this.items.filter((t) => t.id !== id);
    },
});
window.toast = (m, t) => Alpine.store('toasts').push(m, t);
document.addEventListener('livewire:init', () => {
    Livewire.on('toast', (e) => window.toast(e.message ?? e[0]?.message ?? e, e.type ?? 'success'));
});

Alpine.data('pinPad', pinPad);
Alpine.data('liveBoard', liveBoard);
Alpine.data('tvBoard', tvBoard);
Alpine.data('teamDrag', teamDrag);
Alpine.data('qrReader', qrReader);
Alpine.data('qrImage', qrImage);
Alpine.data('ogAuto', ogAuto);
registerPush(Alpine);

// Count-up animation for numbers: <span x-data x-countup="1234">
Alpine.directive('countup', (el, { expression }, { evaluate }) => {
    const target = Number(evaluate(expression)) || 0;
    const bn = document.documentElement.lang === 'bn';
    const fmt = (n) => {
        const s = Math.round(n).toLocaleString('en-IN');
        return bn ? s.replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : s;
    };
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return (el.textContent = fmt(target));
    const start = performance.now();
    const dur = 900;
    const step = (t) => {
        const p = Math.min(1, (t - start) / dur);
        el.textContent = fmt(target * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
});

registerPwa(Alpine);
registerFx();
disableZoom();
window.Livewire = Livewire;
Livewire.start();
