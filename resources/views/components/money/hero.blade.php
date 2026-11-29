{{-- The head of a screen: what it is, what you can do, and its figures.
     `stats` is a list of [label, value, tone]. The dark balance card belongs to
     the dashboard alone, so every other screen opens light. --}}
@props(['title', 'subtitle' => null, 'icon' => null, 'color' => null, 'stats' => []])

@php
    $tones = [
        'in' => 'text-emerald-700',
        'out' => 'text-rose-700',
        'accent' => 'text-brand-700',
        'plain' => 'text-slate-900',
    ];
@endphp

<section {{ $attributes->merge(['class' => 'mb-4']) }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            {{-- Only an account or person gets a mark; a page title needs none. --}}
            @if ($color && $color !== 'brand')
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-white" style="background: {{ $color }}">
                    <i class="fas {{ $icon ?? 'fa-wallet' }}"></i>
                </span>
            @endif
            <div class="min-w-0">
                <h1 class="text-xl font-bold leading-tight text-slate-900 sm:text-2xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="text-sm text-slate-600">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @isset($meta)
        <div class="mt-3">{{ $meta }}</div>
    @endisset

    @if ($stats)
        <dl class="stat-grid mt-3 overflow-hidden rounded-2xl border border-gray-200 bg-gray-200">
            @foreach ($stats as [$label, $value, $tone])
                <div class="bg-white px-4 py-3">
                    <dt class="text-sm text-slate-600">{{ $label }}</dt>
                    <dd class="figure text-lg font-bold {{ $tones[$tone] ?? $tones['plain'] }}">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    @endif
</section>
