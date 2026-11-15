/** Web Push subscription: Alpine.store('push') */
export function registerPush(Alpine) {
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    Alpine.store('push', {
        supported,
        state: supported ? Notification.permission : 'unsupported', // default|granted|denied|unsupported
        subscribed: false,
        busy: false,

        async init() {
            if (!supported || location.protocol !== 'https:') return;
            const reg = await navigator.serviceWorker.ready;
            this.subscribed = !!(await reg.pushManager.getSubscription());
        },

        async enable() {
            const key = document.querySelector('meta[name="vapid-key"]')?.content;
            if (!supported || !key) return;
            this.busy = true;
            try {
                const perm = await Notification.requestPermission();
                this.state = perm;
                if (perm !== 'granted') return;
                const reg = await navigator.serviceWorker.ready;
                const sub = (await reg.pushManager.getSubscription()) || (await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(key),
                }));
                const base = document.querySelector('meta[name="app-base"]')?.content || '/';
                await fetch(base + 'push/subscribe', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(sub.toJSON()),
                });
                this.subscribed = true;
            } finally {
                this.busy = false;
            }
        },
    });
}

function urlBase64ToUint8Array(base64) {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}
