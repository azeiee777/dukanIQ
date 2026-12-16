<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#F1F0F7">
<meta name="color-scheme" content="light dark">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="DukanIQ">
<meta name="format-detection" content="telephone=no">
<title>{{ isset($pageTitle) ? $pageTitle . ' | DukanIQ' : 'DukanIQ' }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

<script nonce="{{ Vite::cspNonce() }}">
    // Before first paint: theme (stored choice, else the device) and sidebar state.
    (function () {
        var root = document.documentElement;
        var stored = localStorage.getItem('theme');
        var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        root.classList.toggle('dark', dark);
        if (dark) document.querySelector('meta[name="theme-color"]').setAttribute('content', '#161420');
        if (localStorage.getItem('dukaniq_sidebar') === 'collapsed') root.classList.add('sidebar-collapsed');
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
