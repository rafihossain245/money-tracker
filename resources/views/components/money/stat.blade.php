@props([
    'label',
    'value',
    'sub' => null,
    'icon' => 'fa-coins',
    // Full class strings rather than an interpolated colour name, so Tailwind's
    // scanner can actually see them.
    'tone' => 'slate',
    'href' => null,
])

@php
    $tones = [
        'emerald' => ['bg-emerald-50', 'text-emerald-700', 'text-emerald-700', 'border-emerald-100'],
        'rose' => ['bg-rose-50', 'text-rose-700', 'text-rose-600', 'border-rose-100'],
        'indigo' => ['bg-indigo-50', 'text-indigo-700', 'text-indigo-600', 'border-indigo-100'],
        'amber' => ['bg-amber-50', 'text-amber-700', 'text-amber-700', 'border-amber-100'],
        'cyan' => ['bg-cyan-50', 'text-cyan-700', 'text-cyan-600', 'border-cyan-100'],
        'slate' => ['bg-slate-100', 'text-slate-700', 'text-slate-600', 'border-slate-200'],
    ];
    [$iconBg, $iconText, $valueText, $border] = $tones[$tone] ?? $tones['slate'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    class="block bg-white rounded-xl border {{ $border }} shadow-sm p-4 {{ $href ? 'hover:shadow-md hover:-translate-y-0.5 transition' : '' }}">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</p>
            <p class="mt-1 text-lg sm:text-2xl font-bold {{ $valueText }} break-all">{{ $value }}</p>
            @if ($sub)
                <p class="mt-0.5 text-xs text-gray-500">{{ $sub }}</p>
            @endif
        </div>
        <span class="shrink-0 w-8 h-8 sm:w-10 sm:h-10rounded-lg {{ $iconBg }} {{ $iconText }} flex items-center justify-center">
            <i class="fas {{ $icon }}"></i>
        </span>
    </div>
</{{ $tag }}>
