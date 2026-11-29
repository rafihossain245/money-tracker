{{-- The mark: the stroke of ৳ with a tracking line rising through it to a coin.
     Same drawing as resources/pwa/logo.svg. --}}
@props(['wordmark' => true, 'size' => 'h-10 w-10'])

@php $id = 'logo-' . \Illuminate\Support\Str::random(6); @endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg viewBox="0 0 64 64" class="{{ $size }} shrink-0 drop-shadow-md" @if ($wordmark) aria-hidden="true" @else role="img" aria-label="{{ config('app.name') }}" @endif>
        <defs>
            <linearGradient id="{{ $id }}" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#ff7a2f" />
                <stop offset="1" stop-color="#c22f06" />
            </linearGradient>
        </defs>
        <rect width="64" height="64" rx="18" fill="url(#{{ $id }})" />
        <path d="M25 13v28c0 7 5 11 11 10s10-6 9-12" fill="none" stroke="#fff" stroke-width="6.5" stroke-linecap="round" />
        <path d="M13 32l12-6 9 6 14-13" fill="none" stroke="#ffe5d3" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" />
        <circle cx="49" cy="18" r="6" fill="#ffd166" stroke="#fff" stroke-width="2" />
    </svg>
    @if ($wordmark)
        <span class="leading-none">
            <span class="block text-lg font-bold tracking-tight text-slate-900">Money<span class="text-brand-600">Tracker</span></span>
            <span class="mt-0.5 block text-[11px] font-medium text-slate-500">আমার টাকার হিসাব</span>
        </span>
    @endif
</span>
