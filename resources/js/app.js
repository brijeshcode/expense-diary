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

// Theme switch: circular reveal from `el` via View Transitions; instant when unsupported or reduced motion.
window.setTheme = (theme, el) => {
    const run = () => {
        try { localStorage.setItem('theme', theme); } catch (e) {}
        window.applyTheme();
    };
    if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return run();
    const r = el.getBoundingClientRect();
    const x = r.left + r.width / 2, y = r.top + r.height / 2;
    const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    document.startViewTransition(run).ready.then(() => document.documentElement.animate(
        { clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
        { duration: 500, easing: 'ease-in-out', pseudoElement: '::view-transition-new(root)' },
    ));
};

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
