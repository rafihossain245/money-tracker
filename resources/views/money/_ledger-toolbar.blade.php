{{-- One row of filters over a ledger. Needs $from, $to, $q, $url(array),
     $printUrl, $shown and $total. --}}
@php
    $today = now()->startOfDay();
    $lastMonth = $today->copy()->subMonthNoOverflow();
    // A screen that does not open on everything passes what "All" must send.
    $allQuery ??= [];
    $presets ??= [
        'Today' => [$today, $today],
        'Yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
        'This week' => [$today->copy()->startOfWeek(\Carbon\CarbonInterface::SUNDAY), $today->copy()->endOfWeek(\Carbon\CarbonInterface::SATURDAY)],
        'This month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        'Last month' => [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()],
        'All' => [null, null],
    ];
    $field = 'h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100';
@endphp

<form method="GET" action="{{ $url([]) }}" role="search"
    class="flex flex-wrap items-center gap-2 border-b border-gray-200 p-3">
    @if (! $from && ! $to)
        @foreach ($allQuery as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
    @endif

    {{-- A new search or date keeps the chosen page size, and starts on page one. --}}
    @if (request('per_page'))
        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
    @endif

    <div class="relative min-w-0 flex-1 basis-56">
        <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
        <input type="search" name="q" value="{{ $q }}" aria-label="Search entries" placeholder="Search description, reference or amount…"
            class="{{ $field }} w-full pl-9">
    </div>

    <div class="flex max-w-full overflow-x-auto rounded-lg border border-gray-300 bg-white" role="group" aria-label="Period">
        @foreach ($presets as $name => [$start, $end])
            @php $active = $from?->toDateString() === $start?->toDateString() && $to?->toDateString() === $end?->toDateString(); @endphp
            <a href="{{ $url(array_filter(['from' => $start?->toDateString(), 'to' => $end?->toDateString(), 'q' => $q]) + ($start || $end ? [] : $allQuery)) }}"
                @if ($active) aria-current="true" @endif
                class="flex h-10 shrink-0 items-center border-r border-gray-200 px-3 text-xs font-semibold last:border-r-0 {{ $active ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-gray-50' }}">{{ $name }}</a>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <input type="date" name="from" value="{{ $from?->toDateString() }}" aria-label="Date from" class="{{ $field }}">
        <span class="text-xs text-slate-500">to</span>
        <input type="date" name="to" value="{{ $to?->toDateString() }}" aria-label="Date to" class="{{ $field }}">
        <button type="submit" class="h-10 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">Apply</button>
        <a href="{{ $printUrl }}" target="_blank" rel="noopener"
            class="flex h-10 items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-slate-700 hover:bg-gray-50">
            <i class="fas fa-print"></i>Print
        </a>
    </div>

    @if ($q !== '')
        <p class="w-full text-xs text-slate-600">
            Showing {{ $shown }} of {{ $total }} entries for “{{ $q }}”. Totals cover the whole period.
            <a href="{{ $url(array_filter(['from' => $from?->toDateString(), 'to' => $to?->toDateString()]) ?: $allQuery) }}" class="font-semibold text-brand-700 underline">Clear search</a>
        </p>
    @endif
</form>
