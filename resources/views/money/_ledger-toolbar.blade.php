{{-- Filters over a statement. Needs $from, $to, $q, $url(array), $printUrl,
     $shown and $total. --}}
@php
    $today = now()->startOfDay();
    $lastMonth = $today->copy()->subMonthNoOverflow();
    // A screen that does not open on everything passes what "All" must send.
    $allQuery ??= [];
    $presets ??= [
        'All' => [null, null],
        'Today' => [$today, $today],
        'Yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
        'This week' => [$today->copy()->startOfWeek(\Carbon\CarbonInterface::SUNDAY), $today->copy()->endOfWeek(\Carbon\CarbonInterface::SATURDAY)],
        'This month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        'Last month' => [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()],
    ];
@endphp

<form method="GET" action="{{ $url([]) }}" role="search" x-data="{ dates: false }" class="space-y-2 border-b border-gray-100 p-3">
    @if (! $from && ! $to)
        @foreach ($allQuery as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
    @endif

    <div class="flex items-center gap-2">
        <div class="relative min-w-0 flex-1">
            <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
            <input type="search" name="q" value="{{ $q }}" aria-label="Search entries" placeholder="নাম, reference বা পরিমাণ" class="field pl-9">
        </div>
        <button type="button" x-on:click="dates = !dates" :aria-expanded="dates" class="btn btn-secondary"><i class="fas fa-calendar-days"></i><span class="sr-only sm:not-sr-only">তারিখ</span></button>
        <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="btn btn-secondary" aria-label="Print"><i class="fas fa-print"></i><span class="hidden sm:inline">Print</span></a>
    </div>

    <div class="scroll-x" role="group" aria-label="Period">
        @foreach ($presets as $name => [$start, $end])
            @php $active = $from?->toDateString() === $start?->toDateString() && $to?->toDateString() === $end?->toDateString(); @endphp
            <a href="{{ $url(array_filter(['from' => $start?->toDateString(), 'to' => $end?->toDateString(), 'q' => $q]) + ($start || $end ? [] : $allQuery)) }}"
                @if ($active) aria-current="true" @endif class="chip {{ $active ? 'chip-on' : '' }}">{{ $name }}</a>
        @endforeach
    </div>

    <div x-show="dates" x-cloak class="flex flex-wrap items-end gap-2">
        <div class="flex-1 basis-32"><label class="field-label" for="ledger-from">তারিখ থেকে</label><input id="ledger-from" type="date" name="from" value="{{ $from?->toDateString() }}" aria-label="Date from" class="field"></div>
        <div class="flex-1 basis-32"><label class="field-label" for="ledger-to">পর্যন্ত</label><input id="ledger-to" type="date" name="to" value="{{ $to?->toDateString() }}" aria-label="Date to" class="field"></div>
        <button type="submit" class="btn btn-primary">Apply</button>
    </div>

    @if ($q !== '')
        <p class="text-sm text-slate-600">
            Showing {{ $shown }} of {{ $total }} entries for “{{ $q }}”. মোট হিসাব পুরো সময়ের।
            <a href="{{ $url(array_filter(['from' => $from?->toDateString(), 'to' => $to?->toDateString()]) ?: $allQuery) }}" class="font-semibold text-brand-700 underline">Search সরান</a>
        </p>
    @endif
</form>
