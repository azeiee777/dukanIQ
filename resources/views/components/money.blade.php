@props(['value' => 0, 'decimals' => 0, 'sign' => false, 'abs' => false])
@php
    // Indian digit grouping (12,34,567.89) without depending on ext-intl,
    // matching the JS side's toLocaleString('en-IN').
    $number = (float) $value;
    $negative = $number < 0 && ! $abs;
    [$int, $frac] = array_pad(explode('.', number_format(abs($number), (int) $decimals, '.', '')), 2, null);
    $head = substr($int, 0, -3);
    if ($head !== '') {
        $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $head) . ',' . substr($int, -3);
    }
    $prefix = $negative ? '−' : ($sign && $number > 0 ? '+' : '');
@endphp
{{ $prefix }}₹{{ $int }}{{ $frac !== null ? '.' . $frac : '' }}
