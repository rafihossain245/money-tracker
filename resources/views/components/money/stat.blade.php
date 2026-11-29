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
    // [card, accent bar, value text, icon chip]
    $tones = [
        'emerald' => ['bg-emerald-50', 'border-l-emerald-600', 'text-emerald-800', 'text-emerald-700'],
        'rose' => ['bg-rose-50', 'border-l-rose-600', 'text-rose-700', 'text-rose-700'],
        'indigo' => ['bg-indigo-50', 'border-l-indigo-600', 'text-indigo-700', 'text-indigo-700'],
        'amber' => ['bg-amber-50', 'border-l-amber-600', 'text-amber-800', 'text-amber-700'],
        'cyan' => ['bg-cyan-50', 'border-l-cyan-600', 'text-cyan-800', 'text-cyan-700'],
        'slate' => ['bg-slate-50', 'border-l-slate-500', 'text-slate-800', 'text-slate-600'],
    ];
    [$surface, $accent, $valueText, $iconText] = $tones[$tone] ?? $tones['slate'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => "block rounded-xl border-l-4 px-4 py-4 sm:px-5 {$accent} {$surface} " . ($href ? 'transition hover:-translate-y-0.5 hover:shadow-md' : '')]) }}>
    <div class="flex items-start justify-between gap-2">
        <p class="text-[11px] font-bold uppercase tracking-wide text-gray-600">{{ $label }}</p>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white shadow-sm {{ $iconText }}">
            <i class="fas {{ $icon }} text-sm"></i>
        </span>
    </div>
    <p class="-mt-1 break-all text-lg font-extrabold tabular-nums sm:text-2xl {{ $valueText }}">{{ $value }}</p>
    @if ($sub)
        <p class="mt-0.5 text-xs text-gray-600">{{ $sub }}</p>
    @endif
</{{ $tag }}>
