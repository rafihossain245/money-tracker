@props([
    'title' => '',
    // Optional Alpine expression for a title that changes between add and edit.
    'titleExpr' => null,
    'state' => 'open',
    'width' => 'max-w-lg',
])

{{-- Alpine-driven dialog, a sheet from the bottom on a phone. `state` names the
     boolean in the enclosing x-data, so one page can host more than one. --}}
<div x-show="{{ $state }}" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
    role="dialog" aria-modal="true" aria-label="{{ $title }}" @if ($titleExpr) x-bind:aria-label="{{ $titleExpr }}" @endif
    x-effect="if ({{ $state }}) setTimeout(() => ($el.querySelector('input:not([type=hidden]), select, textarea') || $el.querySelector('button'))?.focus(), 60)"
    x-on:keydown.escape.window="{{ $state }} = false">
    <div class="fixed inset-0 bg-slate-900/50" x-on:click="{{ $state }} = false"></div>

    <div class="relative flex min-h-full items-end justify-center pt-10 sm:items-center sm:p-4">
        <div class="relative w-full {{ $width }} rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
            <header class="flex items-center justify-between gap-3 px-4 pt-3 sm:px-5">
                <h2 class="text-lg font-bold text-slate-900" @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $title }}</h2>
                <button type="button" x-on:click="{{ $state }} = false" aria-label="Close" class="icon-btn bg-gray-100">
                    <i class="fas fa-xmark"></i>
                </button>
            </header>

            <div class="p-4 sm:p-5" style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom))">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
