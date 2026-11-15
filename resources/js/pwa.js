export function registerPwa(Alpine) {
    let deferred = null;

    Alpine.store('pwa', {
        canInstall: false,
        dismissed: (() => {
            try {
                return localStorage.getItem('chapde-install-dismissed') === '1';
            } catch {
                return false;
            }
        })(),
        async install() {
            if (!deferred) return;
            deferred.prompt();
            await deferred.userChoice;
            deferred = null;
            this.canInstall = false;
        },
        dismiss() {
            this.dismissed = true;
            try {
                localStorage.setItem('chapde-install-dismissed', '1');
            } catch {}
        },
    });

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferred = e;
        Alpine.store('pwa').canInstall = true;
    });

    if ('serviceWorker' in navigator && location.protocol === 'https:') {
        // A club copy lives in a folder (e.g. /clubone/): its worker only controls that folder.
        const base = document.querySelector('meta[name="app-base"]')?.content || '/';
        navigator.serviceWorker.register(base + 'sw.js', { scope: base }).catch(() => {});
    }
}
