import Alpine from 'alpinejs';

window.Alpine = Alpine;

let deferredPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    window.dispatchEvent(new Event('pwa-installable'));
});

const standalone = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

Alpine.data('installApp', () => ({
    canInstall: !!deferredPrompt && !standalone(),
    ios: /iphone|ipad|ipod/i.test(navigator.userAgent) && !standalone(),
    init() {
        window.addEventListener('pwa-installable', () => { this.canInstall = !standalone(); });
    },
    async install() {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        this.canInstall = false;
    },
}));

Alpine.start();

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// PIN lock: after being hidden longer than the timeout, reload so the server shows the PIN screen.
const timeout = Number(document.body.dataset.pinTimeout || 0) * 60000;
if (timeout) {
    let hiddenAt = null;
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            hiddenAt = Date.now();
        } else if (hiddenAt && Date.now() - hiddenAt > timeout) {
            location.reload();
        }
    });
    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });
}
