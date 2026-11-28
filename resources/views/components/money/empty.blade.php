@props([
    'icon' => 'fa-inbox',
    'title' => 'Nothing here yet',
    'message' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<div class="py-12 px-6 text-center">
    <span class="mx-auto w-12 h-12 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center">
        <i class="fas {{ $icon }} text-lg"></i>
    </span>
    <p class="mt-3 text-sm font-semibold text-gray-800">{{ $title }}</p>
    @if ($message)
        <p class="mt-1 text-xs text-gray-500 max-w-sm mx-auto">{{ $message }}</p>
    @endif
    @if ($actionLabel && $actionHref)
        <a href="{{ $actionHref }}"
            class="mt-4 inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800">
            <i class="fas fa-plus"></i>{{ $actionLabel }}
        </a>
    @endif
</div>
