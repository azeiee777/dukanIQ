{{-- The DukanIQ cast, one per area of the shop. Plain inline SVG: no image files to download.
     Pupils follow the pointer (app.js) and lids blink (app.css). --}}
@props(['who' => 'coin'])

@php
    $g = 'b' . substr(md5(uniqid('', true)), 0, 6);
    // [eye x, eye y, eye radius] for both eyes, then lid colour and blink offset.
    [$eyes, $lid, $delay] = [
        'coin' => [[[41, 50, 15], [77, 50, 15]], '#f6a313', '0s'],
        'crate' => [[[42, 55, 14.5], [78, 55, 14.5]], '#e8603f', '-1.6s'],
        'khata' => [[[49, 48, 14], [83, 48, 14]], '#119a6a', '-2.9s'],
        'receipt' => [[[44, 43, 14.5], [78, 43, 14.5]], '#f0ecfb', '-4.1s'],
        'lock' => [[[43, 68, 14], [77, 68, 14]], '#5a3ff0', '-0.8s'],
    ][$who];
@endphp

<svg {{ $attributes->class(['buddy']) }} viewBox="0 0 120 120" aria-hidden="true" focusable="false" data-buddy style="--blink: {{ $delay }}">
    @switch($who)
        @case('coin')
            <defs><radialGradient id="{{ $g }}" cx=".34" cy=".2" r=".95"><stop stop-color="#ffe08a"/><stop offset=".5" stop-color="#ffb31a"/><stop offset="1" stop-color="#dd7f06"/></radialGradient></defs>
            <ellipse cx="63" cy="62" rx="50" ry="51" fill="#b86404"/>
            <circle cx="59" cy="60" r="50" fill="url(#{{ $g }})"/>
            <circle cx="59" cy="60" r="42" fill="none" stroke="#fff2c4" stroke-opacity=".65" stroke-width="2.5"/>
            <path d="M44 76c5 10 25 10 30 0" fill="#7a3b00" stroke="#7a3b00" stroke-width="3" stroke-linejoin="round"/>
            <path d="M50 80.5c5 3 13 3 18 0-1 4-17 4-18 0" fill="#ff7d5f"/>
            <ellipse cx="38" cy="22" rx="13" ry="5" fill="#fff" opacity=".5" transform="rotate(-32 38 22)"/>
            @break
        @case('crate')
            <defs><linearGradient id="{{ $g }}" x1="0" y1="0" x2=".5" y2="1"><stop stop-color="#ff9a7c"/><stop offset=".55" stop-color="#f2694a"/><stop offset="1" stop-color="#cf4526"/></linearGradient></defs>
            <path d="M20 30 34 12h56l12 18z" fill="#b93a1d"/><path d="M34 12h56l4 6H30z" fill="#ffb49e"/>
            <rect x="10" y="26" width="100" height="86" rx="17" fill="url(#{{ $g }})"/>
            <path d="M50 26h20v15l-10-6-10 6z" fill="#ffe6b0"/>
            <path d="M47 83c5 7 21 7 26 0" fill="none" stroke="#5c1808" stroke-width="4.5" stroke-linecap="round"/>
            <rect x="18" y="32" width="24" height="5" rx="2.5" fill="#fff" opacity=".5"/>
            @break
        @case('khata')
            <defs><linearGradient id="{{ $g }}" x1="0" y1="0" x2=".7" y2="1"><stop stop-color="#4fdca4"/><stop offset=".5" stop-color="#17ab77"/><stop offset="1" stop-color="#087a52"/></linearGradient></defs>
            <rect x="20" y="13" width="92" height="101" rx="13" fill="#065f40"/>
            <rect x="22" y="10" width="86" height="98" rx="10" fill="#f4f1ff"/>
            <rect x="12" y="6" width="92" height="101" rx="14" fill="url(#{{ $g }})"/>
            <path d="M12 20a14 14 0 0 1 14-14h4v101h-4a14 14 0 0 1-14-14z" fill="#066b49"/>
            <path d="M84 6h13v29l-6.5-5-6.5 5z" fill="#ff6a4d"/>
            <path d="M55 74c5 8 19 8 24 0" fill="none" stroke="#043d2a" stroke-width="4.5" stroke-linecap="round"/>
            <rect x="38" y="13" width="26" height="5" rx="2.5" fill="#fff" opacity=".5"/>
            @break
        @case('receipt')
            <defs><linearGradient id="{{ $g }}" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#fff"/><stop offset=".6" stop-color="#f3f0fc"/><stop offset="1" stop-color="#cfc8e8"/></linearGradient></defs>
            <path d="M17 18a12 12 0 0 1 12-12h64a12 12 0 0 1 12 12v92l-11-8-11 8-11-8-11 8-11-8-11 8-11-8-11 8z" fill="#9188b6" transform="translate(3 3)"/>
            <path d="M17 18a12 12 0 0 1 12-12h64a12 12 0 0 1 12 12v92l-11-8-11 8-11-8-11 8-11-8-11 8-11-8-11 8z" fill="url(#{{ $g }})"/>
            <path d="M52 64c4 6 14 6 18 0" fill="none" stroke="#2b2540" stroke-width="4" stroke-linecap="round"/>
            <rect x="35" y="84" width="9" height="12" rx="3" fill="#5a3ff0"/><rect x="49" y="77" width="9" height="19" rx="3" fill="#12a672"/><rect x="63" y="81" width="9" height="15" rx="3" fill="#ffb31a"/><rect x="77" y="73" width="9" height="23" rx="3" fill="#ff6a4d"/>
            @break
        @case('lock')
            <defs><linearGradient id="{{ $g }}" x1="0" y1="0" x2=".5" y2="1"><stop stop-color="#9b86ff"/><stop offset=".5" stop-color="#6a4ff5"/><stop offset="1" stop-color="#3c23c0"/></linearGradient></defs>
            <path d="M35 50V35a25 25 0 0 1 50 0v15" fill="none" stroke="#2a2738" stroke-width="13"/><path d="M32 46V35a28 28 0 0 1 14-24" fill="none" stroke="#8d87a8" stroke-width="3" stroke-linecap="round"/>
            <rect x="11" y="41" width="98" height="72" rx="23" fill="url(#{{ $g }})"/>
            <path d="M48 91c5 7 19 7 24 0" fill="none" stroke="#1b0d63" stroke-width="4.5" stroke-linecap="round"/>
            <rect x="24" y="48" width="26" height="5" rx="2.5" fill="#fff" opacity=".45"/>
            @break
    @endswitch
    @foreach ($eyes as [$x, $y, $r])
        <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}" fill="#fff" stroke="#1b1430" stroke-opacity=".14" stroke-width="1.5"/>
    @endforeach
    <g class="pupils">@foreach ($eyes as [$x, $y, $r])<circle cx="{{ $x + 1 }}" cy="{{ $y + 1 }}" r="{{ $r * .52 }}" fill="#0e0d14"/><circle cx="{{ $x + 1 + $r * .18 }}" cy="{{ $y + 1 - $r * .2 }}" r="{{ $r * .16 }}" fill="#fff"/>@endforeach</g>
    <g class="lids" fill="{{ $lid }}">@foreach ($eyes as [$x, $y, $r])<circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r + 1 }}"/>@endforeach</g>
</svg>
