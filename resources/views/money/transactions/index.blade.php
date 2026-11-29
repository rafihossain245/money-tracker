@extends('layout.app')

@section('meta-information')
    <title>Transactions</title>
@endsection

@section('main-content')
    @php
        $filterInput = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
        $filterParams = request()->only(['period', 'from', 'to', 'type', 'account_id', 'category_id', 'person_id', 'q']);
        $hasFilters = request()->hasAny(['period', 'from', 'to', 'type', 'account_id', 'category_id', 'person_id', 'q']);
        $periodLabels = [
            'today' => 'Today',
            'yesterday' => 'Yesterday',
            'this_week' => 'This week',
            'this_month' => 'This month',
            'custom' => 'Custom dates',
            'all_time' => 'All time',
        ];
    @endphp

    <x-money.hero title="Transactions" icon="fa-right-left"
        :subtitle="$from->format('d M Y') . ' – ' . $to->format('d M Y') . ' · ' . number_format($summary['entries']) . ' matching ' . \Illuminate\Support\Str::plural('entry', $summary['entries'])"
        :stats="[
            ['Income', taka($summary['income']), 'in'],
            ['Expense', taka($summary['expense']), 'out'],
            ['Lent out', taka($summary['lent']), 'accent'],
            ['Charges + VAT', taka($summary['fees'] + $summary['vat']), 'plain'],
            ['Net', taka($summary['net']), $summary['net'] >= 0 ? 'in' : 'out'],
        ]">
        <x-slot:actions>
            <a href="{{ route('money.transactions.create') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">
                <i class="fas fa-plus"></i>Add entry
            </a>
            <a href="{{ route('money.reports.export', $filterParams) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20">
                <i class="fas fa-file-csv"></i>Export CSV
            </a>
        </x-slot:actions>
    </x-money.hero>

    @php
        $lastMonth = now()->subMonthNoOverflow();
        $lastRange = ['from' => $lastMonth->copy()->startOfMonth()->toDateString(), 'to' => $lastMonth->copy()->endOfMonth()->toDateString()];
        $isLast = $period === 'custom' && $from->toDateString() === $lastRange['from'] && $to->toDateString() === $lastRange['to'];
        $narrow = array_filter(request()->only(['type', 'account_id', 'category_id', 'person_id', 'q']));
        $more = count(array_diff_key($narrow, ['q' => 1]));
        $presets = [
            ['Today', ['period' => 'today'], $period === 'today'],
            ['Yesterday', ['period' => 'yesterday'], $period === 'yesterday'],
            ['This week', ['period' => 'this_week'], $period === 'this_week'],
            ['This month', ['period' => 'this_month'], $period === 'this_month'],
            ['Last month', ['period' => 'custom'] + $lastRange, $isLast],
            ['All', ['period' => 'all_time'], $period === 'all_time'],
        ];
        $field = 'h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100';
    @endphp

    <form method="GET" action="{{ route('money.transactions.index') }}" role="search" x-data="{ more: {{ $more ? 'true' : 'false' }} }"
        class="mb-4 space-y-3 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm">
        {{-- Pressing Apply means "these dates". --}}
        <input type="hidden" name="period" value="custom">

        <div class="flex flex-wrap items-center gap-2">
            <div class="relative min-w-0 flex-1 basis-56">
                <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Search transactions"
                    placeholder="Search title, note, person, account or amount…" class="{{ $field }} w-full pl-9">
            </div>

            <div class="flex max-w-full overflow-x-auto rounded-lg border border-gray-300 [scrollbar-width:none]" role="group" aria-label="Period">
                @foreach ($presets as [$name, $query, $active])
                    <a href="{{ route('money.transactions.index', $query + $narrow) }}" @if ($active) aria-current="true" @endif
                        class="flex h-10 shrink-0 items-center border-r border-gray-200 px-3 text-xs font-semibold last:border-r-0 {{ $active ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-gray-50' }}">{{ $name }}</a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="date" name="from" value="{{ $from->toDateString() }}" aria-label="Date from" class="{{ $field }}">
                <span class="text-xs text-slate-500">to</span>
                <input type="date" name="to" value="{{ $to->toDateString() }}" aria-label="Date to" class="{{ $field }}">
                <button type="submit" class="h-10 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">Apply</button>
                <button type="button" @click="more = !more" :aria-expanded="more"
                    class="flex h-10 items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-slate-700 hover:bg-gray-50">
                    <i class="fas fa-sliders"></i>Filters
                    @if ($more)<span class="rounded-full bg-brand-700 px-1.5 text-xs text-white">{{ $more }}</span>@endif
                </button>
                <a href="{{ route('money.transactions.print', $filterParams) }}" target="_blank" rel="noopener"
                    class="flex h-10 items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-slate-700 hover:bg-gray-50">
                    <i class="fas fa-print"></i>Print
                </a>
            </div>
        </div>

        <div x-show="more" x-cloak class="border-t border-gray-100 pt-3">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="type" class="mb-1 block text-xs font-semibold text-gray-700">Transaction type</label>
                    <select id="type" name="type" class="{{ $filterInput }}">
                        <option value="">All types</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>
                                {{ \Illuminate\Support\Str::before($label, ' (') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="account_id" class="mb-1 block text-xs font-semibold text-gray-700">Account</label>
                    <select id="account_id" name="account_id" class="{{ $filterInput }}">
                        <option value="">All accounts</option>
                        @foreach ($filterAccounts as $account)
                            <option value="{{ $account->id }}" @selected(($filters['account_id'] ?? '') == $account->id)>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="category_id" class="mb-1 block text-xs font-semibold text-gray-700">Category</label>
                    <select id="category_id" name="category_id" class="{{ $filterInput }}">
                        <option value="">All categories</option>
                        @foreach ($filterCategories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>
                                {{ $category->fullName() }} · {{ ucfirst($category->type) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="person_id" class="mb-1 block text-xs font-semibold text-gray-700">Person</label>
                    <select id="person_id" name="person_id" class="{{ $filterInput }}">
                        <option value="">All people</option>
                        @foreach ($filterPeople as $person)
                            <option value="{{ $person->id }}" @selected(($filters['person_id'] ?? '') == $person->id)>
                                {{ $person->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if ($hasFilters)
            <a href="{{ route('money.transactions.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 underline">Clear all filters</a>
        @endif
    </form>

    <x-money.card :padded="false" class="overflow-hidden">
        @forelse ($transactions as $txn)
            <div class="border-b border-gray-100 last:border-0">
                <x-money.txn-row :txn="$txn" show-date />
            </div>
        @empty
            <x-money.empty icon="fa-receipt" title="No transactions found"
                :message="$hasFilters ? 'Try another date range or clear one or more filters.' : 'No entries recorded in this period yet.'"
                action-label="Add an entry" :action-href="route('money.transactions.create')" />
        @endforelse

        @if ($transactions->hasPages())
            <div class="border-t border-gray-100 px-5 py-4">
                {{ $transactions->links() }}
            </div>
        @endif
    </x-money.card>
@endsection
