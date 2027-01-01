<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#0f7a55">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Expenses">
<script>
    (function () {
        var m = matchMedia('(prefers-color-scheme: dark)');
        window.getTheme = function () { try { var q = new URLSearchParams(location.search).get('theme'); if (q === 'light' || q === 'dark') return q; return localStorage.getItem('theme') || 'system'; } catch (e) { return 'system'; } };
        window.applyTheme = function () {
            var t = window.getTheme(), dark = t === 'dark' || (t === 'system' && m.matches);
            document.documentElement.classList.toggle('dark', dark);
            var c = document.querySelector('meta[name=theme-color]');
            if (c) c.content = dark ? '#1f2329' : '#0f7a55';
        };
        m.addEventListener('change', window.applyTheme);
        window.applyTheme();
    })();
</script>
@auth
<meta name="robots" content="noindex, nofollow">
@endauth
@stack('meta')
<link rel="icon" type="image/png" href="/icons/icon-192.png">
