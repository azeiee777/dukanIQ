<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#F7F7F5">
<meta name="color-scheme" content="light dark">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="DukanIQ">
<meta name="format-detection" content="telephone=no">

<title>{{ isset($pageTitle) ? $pageTitle . ' · ' : '' }}DukanIQ</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@500&display=swap" rel="stylesheet">

<script>
    // Before first paint: theme (stored choice, else OS) and desktop sidebar state.
    (function () {
        var root = document.documentElement;
        var stored = localStorage.getItem('theme');
        var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        root.classList.toggle('dark', dark);
        if (dark) document.querySelector('meta[name="theme-color"]').setAttribute('content', '#0B0B0E');
        if (localStorage.getItem('dukaniq_sidebar') === 'collapsed') root.classList.add('sidebar-collapsed');
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
