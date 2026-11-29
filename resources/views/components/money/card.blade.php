@props(['title' => null, 'subtitle' => null, 'padded' => true])

<section {{ $attributes->merge(['class' => 'surface overflow-hidden']) }}>
    @if ($title || isset($action))
        <header class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 sm:px-5">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-sm text-slate-600">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($action)
                <div class="flex shrink-0 items-center gap-2">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padded ? 'p-4 sm:p-5' : '' }}">
        {{ $slot }}
    </div>
</section>
