@props(['title' => null, 'subtitle' => null, 'padded' => true])

<section {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-gray-200 shadow-sm']) }}>
    @if ($title || isset($action))
        <header class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-100">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-bold text-gray-900">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-gray-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($action)
                <div class="shrink-0 flex items-center gap-2">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padded ? 'p-5' : '' }}">
        {{ $slot }}
    </div>
</section>
