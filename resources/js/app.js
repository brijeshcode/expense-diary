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

// Horizontal swipe for x-data: {...swipe(onLeft, onRight)} + @touchstart="swStart" @touchend="swEnd". Ignores vertical moves, [data-no-swipe] and horizontally scrollable starts.
window.swipe = (onLeft, onRight) => ({
    sw: null,
    swStart(e) {
        for (let el = e.target; el && el !== e.currentTarget; el = el.parentElement) {
            if (el.hasAttribute('data-no-swipe') || (el.scrollWidth > el.clientWidth && /auto|scroll/.test(getComputedStyle(el).overflowX))) { this.sw = null; return; }
        }
        this.sw = [e.changedTouches[0].clientX, e.changedTouches[0].clientY];
    },
    swEnd(e) {
        if (!this.sw) return;
        const dx = e.changedTouches[0].clientX - this.sw[0], dy = e.changedTouches[0].clientY - this.sw[1];
        this.sw = null;
        if (Math.abs(dx) < 40 || Math.abs(dy) > Math.abs(dx) * 0.6) return;
        (dx < 0 ? onLeft : onRight)?.();
    },
});

Alpine.start();

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// PIN lock. Server enforces it; this catches browser close (sessionStorage dies with it) and idle/sleep on one page.
const store = (k, v) => { try { return v === undefined ? sessionStorage.getItem(k) : sessionStorage.setItem(k, v); } catch (e) { return null; } };
const timeout = Number(document.body.dataset.pinTimeout || 0) * 60000;
if (!timeout) {
    store('pin_unlocked', '1');
} else {
    let locking = false;
    const lock = () => {
        if (locking) return;
        locking = true;
        const f = Object.assign(document.createElement('form'), { method: 'POST', action: '/pin/lock' });
        f.innerHTML = `<input type="hidden" name="_token" value="${document.querySelector('meta[name=csrf-token]')?.content}">`;
        document.body.append(f);
        f.submit();
    };
    // Timers freeze during sleep, so a stale pin_seen means the device slept or the tab was away.
    const check = () => {
        const seen = Number(store('pin_seen') || Date.now());
        if (Date.now() - seen > timeout) return lock();
        if (!document.hidden) store('pin_seen', String(Date.now()));
    };
    if (!store('pin_unlocked')) lock(); else check();
    setInterval(check, 10000);
    ['visibilitychange', 'focus', 'pageshow'].forEach((e) => window.addEventListener(e, check));
    ['pointerdown', 'keydown'].forEach((e) => window.addEventListener(e, check, true));
    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });
}

// Count-up for [data-count] money (once, ~700ms). The server-rendered text is the final value and stays if motion is reduced.
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-count]').forEach((el) => {
        const m = el.textContent.match(/^(-?₹)([\d,]+)(\.\d+)?$/);
        if (!m) return;
        const end = Number(m[2].replace(/,/g, '')), frac = m[3] || '', start = performance.now();
        const tick = (now) => {
            const p = Math.min(1, (now - start) / 700);
            const v = Math.round(end * (1 - Math.pow(1 - p, 3)));
            el.textContent = m[1] + (p === 1 ? m[2] : v.toLocaleString('en-IN')) + frac;
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
}
