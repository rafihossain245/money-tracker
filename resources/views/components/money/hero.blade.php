{{-- The dark balance panel that heads a screen, with a strip of figures set
     into its foot. `stats` is a list of [label, value, tone]. --}}
@props(['title', 'subtitle' => null, 'icon' => 'fa-wallet', 'color' => null, 'stats' => []])

@php
    $tones = [
        'in' => 'text-emerald-700',
        'out' => 'text-rose-700',
        'accent' => 'text-brand-700',
        'plain' => 'text-slate-900',
    ];
    // Columns chosen so the strip never ends in a hole.
    $columns = [5 => 'sm:grid-cols-5', 6 => 'sm:grid-cols-3 xl:grid-cols-6', 7 => 'sm:grid-cols-4 xl:grid-cols-7'][count($stats)] ?? 'sm:grid-cols-4';
@endphp

<section {{ $attributes->merge(['class' => 'relative mb-4 overflow-hidden rounded-2xl bg-slate-900 text-white shadow-xl shadow-slate-900/10']) }}>
    <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-32 h-80 w-80 rounded-full bg-brand-500/30 blur-3xl"></div>

    <div class="relative flex flex-wrap items-center gap-x-8 gap-y-4 p-5 sm:p-6">
        <div class="flex min-w-0 flex-1 basis-64 items-center gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-base sm:h-14 sm:w-14 sm:rounded-2xl sm:text-xl ring-1 ring-white/15 {{ $color === 'brand' ? 'bg-brand-700' : '' }}"
                @if ($color && $color !== 'brand') style="background: {{ $color }}" @endif>
                <i class="fas {{ $icon }}"></i>
            </span>
            <div class="min-w-0">
                <h1 class="break-words text-2xl font-bold leading-tight">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="text-sm text-slate-300">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        {{ $meta ?? '' }}

        @isset($actions)
            <div class="flex w-full flex-wrap gap-2 sm:w-auto lg:ml-auto">{{ $actions }}</div>
        @endisset
    </div>

    @if ($stats)
        <dl class="relative m-2 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-gray-200 {{ $columns }}">
            @foreach ($stats as [$label, $value, $tone])
                <div class="bg-white px-4 py-3 {{ $loop->last && count($stats) % 2 ? 'col-span-2 sm:col-span-1' : '' }}">
                    <dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt>
                    <dd class="break-all text-lg font-bold tabular-nums {{ $tones[$tone] ?? $tones['plain'] }}">{{ $value }}</dd>
                </div>
            @endforeach
            @if (count($stats) === 7)
                {{-- Fills the last cell where seven figures sit four to a row. --}}
                <div class="hidden bg-white sm:block xl:hidden"></div>
            @endif
        </dl>
    @endif
</section>
