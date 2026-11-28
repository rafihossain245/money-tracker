@extends('layout.app')

@section('meta-information')
    <title>Transactions</title>
@endsection

@section('main-content')
    @php
        $filterInput = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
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

    <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700">Your money activity</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-950">Transactions</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}
                <span class="mx-1 text-gray-300">·</span>
                {{ number_format($summary['entries']) }} matching {{ \Illuminate\Support\Str::plural('entry', $summary['entries']) }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('money.transactions.print', $filterParams) }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:border-gray-400 hover:bg-gray-50">
                <i class="fas fa-print text-gray-500"></i>Print
            </a>
            <a href="{{ route('money.reports.export', $filterParams) }}"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:border-gray-400 hover:bg-gray-50">
                <i class="fas fa-file-csv text-gray-500"></i>Export CSV
            </a>
            <a href="{{ route('money.transactions.create') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800">
                <i class="fas fa-plus"></i>Add entry
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 mb-4 xl:grid-cols-5">
        <x-money.stat label="Income" :value="taka($summary['income'])" icon="fa-arrow-down" tone="emerald" />
        <x-money.stat label="Expense" :value="taka($summary['expense'])" icon="fa-arrow-up" tone="rose" />
        <x-money.stat label="Lent out" :value="taka($summary['lent'])" icon="fa-hand-holding-dollar" tone="amber" />
        <x-money.stat label="Charges + VAT" :value="taka($summary['fees'] + $summary['vat'])" icon="fa-receipt" tone="slate"
            :sub="'Fee ' . taka($summary['fees']) . ' · VAT ' . taka($summary['vat'])" />
        <x-money.stat label="Net" :value="taka($summary['net'])" icon="fa-scale-balanced"
            :tone="$summary['net'] >= 0 ? 'emerald' : 'rose'" />
    </div>

    <x-money.card class="mb-4 border-gray-200 shadow-sm">
        <form method="GET" action="{{ route('money.transactions.index') }}" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-gray-900">Find a transaction</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Combine date, account, type and search filters.</p>
                </div>
                @if ($hasFilters)
                    <a href="{{ route('money.transactions.index') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-rose-600">
                        <i class="fas fa-xmark"></i>Clear filters
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="period" class="mb-1 block text-xs font-semibold text-gray-700">Date range</label>
                    <select id="period" name="period" class="{{ $filterInput }}">
                        @foreach ($periodLabels as $value => $label)
                            <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="from" class="mb-1 block text-xs font-semibold text-gray-700">From</label>
                    <input id="from" type="date" name="from" value="{{ $from->toDateString() }}"
                        oninput="document.getElementById('period').value = 'custom'" class="{{ $filterInput }}">
                </div>
                <div>
                    <label for="to" class="mb-1 block text-xs font-semibold text-gray-700">To</label>
                    <input id="to" type="date" name="to" value="{{ $to->toDateString() }}"
                        oninput="document.getElementById('period').value = 'custom'" class="{{ $filterInput }}">
                </div>
                <div>
                    <label for="q" class="mb-1 block text-xs font-semibold text-gray-700">Search anything</label>
                    <div class="relative">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-500"></i>
                        <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                            placeholder="Title, note, person, account…" class="{{ $filterInput }} pl-9">
                    </div>
                </div>
            </div>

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

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-3">
                <p class="text-xs text-gray-500">Searches descriptions, notes, references, accounts, categories, people and exact amounts.</p>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                    <i class="fas fa-filter"></i>Apply filters
                </button>
            </div>
        </form>
    </x-money.card>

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
