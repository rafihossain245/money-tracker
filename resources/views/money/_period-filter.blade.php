{{-- Collapsible date range above a statement. Needs $from, $to and $url(array). --}}
@php
    $lastMonth = now()->subMonthNoOverflow();
    $presets = [
        'This month' => ['from' => now()->startOfMonth()->toDateString()],
        'Last month' => ['from' => $lastMonth->copy()->startOfMonth()->toDateString(), 'to' => $lastMonth->copy()->endOfMonth()->toDateString()],
        'This year' => ['from' => now()->startOfYear()->toDateString()],
        'All' => [],
    ];
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
@endphp

<div x-data="{ open: {{ $from || $to || $errors->hasAny(['from', 'to']) ? 'true' : 'false' }} }" class="mb-4 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <button type="button" @click="open = !open" :aria-expanded="open"
        class="flex w-full items-center justify-between border-l-4 border-emerald-700 bg-gray-50 px-4 py-3 text-left">
        <span class="text-sm font-bold text-gray-800"><i class="fas fa-filter mr-2"></i>Date Range</span>
        <i class="fas fa-chevron-down text-gray-500 transition" :class="open && 'rotate-180'"></i>
    </button>
    <form method="GET" action="{{ $url([]) }}" x-show="open" x-cloak class="space-y-4 p-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="from" class="mb-1 block text-sm font-medium text-gray-700">Date From</label>
                <input id="from" type="date" name="from" value="{{ $from?->toDateString() }}" class="{{ $input }}">
            </div>
            <div>
                <label for="to" class="mb-1 block text-sm font-medium text-gray-700">Date To</label>
                <input id="to" type="date" name="to" value="{{ $to?->toDateString() }}" class="{{ $input }}">
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach ($presets as $name => $query)
                    <a href="{{ $url($query) }}" class="rounded-full border border-gray-300 px-3 py-1 text-xs font-semibold text-gray-700 hover:border-emerald-600 hover:text-emerald-800">{{ $name }}</a>
                @endforeach
            </div>
            <div class="flex gap-2">
                <a href="{{ $url([]) }}" class="rounded-lg border border-gray-300 bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200"><i class="fas fa-undo mr-1"></i>Reset</a>
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800"><i class="fas fa-search mr-1"></i>Apply</button>
            </div>
        </div>
    </form>
</div>
