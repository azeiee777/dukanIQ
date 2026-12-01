<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#F6F7F9">
<meta name="color-scheme" content="light dark">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="DukanIQ">
<meta name="format-detection" content="telephone=no">

<title>{{ isset($pageTitle) ? $pageTitle . ' · ' : '' }}{{ config('app.name', 'DukanIQ') }}</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">

<script>
    // Apply the theme before first paint (no flash). A stored choice wins;
    // otherwise follow the OS. Logic is mirrored in resources/js/app.js.
    (function () {
        var stored = localStorage.getItem('theme');
        var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', dark);
        if (dark) {
            document.querySelector('meta[name="theme-color"]').setAttribute('content', '#0A0B12');
        }
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
