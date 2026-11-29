{{-- One amount of money, kept on one line. `sign` adds + or − in front and the
     matching colour: "in", "out" or "none" for a move between own accounts. --}}
@props(['value', 'sign' => null, 'decimals' => null])

@php
    $value = (float) $value;
    // Paisa are shown whenever there are any, so no figure is quietly rounded.
    $places = $decimals ?? (abs($value - round($value)) > 0.001 ? 2 : 0);
    $prefix = ['in' => '+', 'out' => '−'][$sign] ?? '';
    $tone = ['in' => 'text-emerald-700', 'out' => 'text-rose-700', 'none' => 'text-slate-600'][$sign] ?? '';
@endphp

<span {{ $attributes->class(['figure', $tone]) }}>{{ $prefix }}{{ taka($prefix ? abs($value) : $value, $places) }}</span>
