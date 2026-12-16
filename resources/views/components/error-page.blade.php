{{-- Self-contained: no database, session or build files, so it works when they do not. --}}
@props(['title', 'body', 'action' => 'Back to DukanIQ', 'href' => '/'])
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>{{ $title }} | DukanIQ</title>
    <style>
        :root { color-scheme: light dark; } * { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 20px; background: #f1f0f7; color: #101014; font: 400 1.05rem/1.6 system-ui, sans-serif; }
        main { width: min(100%, 560px); padding: clamp(28px, 7vw, 52px); border-radius: 30px; background: #e3dcff; } svg { width: 130px; height: 130px; display: block; margin-bottom: 20px; }
        h1 { margin: 0; font-size: clamp(2rem, 8vw, 3rem); line-height: 1.05; letter-spacing: -.045em; font-weight: 600; } p { margin: 14px 0 26px; }
        a { display: inline-block; padding: 13px 22px; border-radius: 12px; background: #5a3ff0; color: #fff; font-weight: 600; text-decoration: none; }
        @media (prefers-color-scheme: dark) { body { background: #161420; color: #f4f3fa; } main { background: #332b63; } }
    </style>
</head>
<body><main><x-buddy who="receipt" /><h1>{{ $title }}</h1><p>{{ $body }}</p><a href="{{ $href }}">{{ $action }}</a></main></body>
</html>
