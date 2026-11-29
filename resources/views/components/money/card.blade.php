@props(['title' => null, 'subtitle' => null, 'padded' => true])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm']) }}>
    @if ($title || isset($action))
        <header class="flex items-center justify-between gap-3 border-b border-l-4 border-b-gray-200 border-l-emerald-700 bg-gray-50 px-4 py-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-bold text-gray-900">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-gray-600">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($action)
                <div class="flex shrink-0 items-center gap-2">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padded ? 'p-5' : '' }}">
        {{ $slot }}
    </div>
</section>
