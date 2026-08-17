@props(['type', 'label' => null])

@php
    // Literal class strings so Tailwind picks every variant up at build time.
    $styles = [
        'income' => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'fa-arrow-down'],
        'expense' => ['bg-rose-50 text-rose-700 ring-rose-200', 'fa-arrow-up'],
        'transfer' => ['bg-indigo-50 text-indigo-700 ring-indigo-200', 'fa-right-left'],
        'lend' => ['bg-amber-50 text-amber-700 ring-amber-200', 'fa-hand-holding-dollar'],
        'borrow' => ['bg-purple-50 text-purple-700 ring-purple-200', 'fa-hand-holding-heart'],
        'collect' => ['bg-teal-50 text-teal-700 ring-teal-200', 'fa-arrow-rotate-left'],
        'repay' => ['bg-orange-50 text-orange-700 ring-orange-200', 'fa-rotate-right'],
    ];
    [$classes, $icon] = $styles[$type] ?? ['bg-gray-100 text-gray-700 ring-gray-200', 'fa-circle'];
@endphp

<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold ring-1 ring-inset whitespace-nowrap {{ $classes }}">
    <i class="fas {{ $icon }} text-[9px]"></i>{{ $label ?? ucfirst($type) }}
</span>
