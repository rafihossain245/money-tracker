@props([
    'title' => '',
    // Optional Alpine expression for a title that changes between add and edit.
    'titleExpr' => null,
    'state' => 'open',
    'width' => 'max-w-lg',
])

{{-- Alpine-driven dialog. `state` names the boolean in the enclosing x-data, so
     one page can host more than one of these. --}}
<div x-show="{{ $state }}" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
    x-on:keydown.escape.window="{{ $state }} = false">
    <div class="fixed inset-0 bg-gray-900/50" x-on:click="{{ $state }} = false"></div>

    <div class="relative min-h-full flex items-start justify-center p-4">
        <div class="relative bg-white rounded-xl shadow-2xl w-full {{ $width }} my-8">
            <header class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-100">
                <h2 class="text-sm font-bold text-gray-900"
                    @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $title }}</h2>
                <button type="button" x-on:click="{{ $state }} = false"
                    class="w-7 h-7 rounded-md text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </header>

            <div class="p-5">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
