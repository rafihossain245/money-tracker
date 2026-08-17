@extends('layout.app')

@section('meta-information')
    <title>Transactions</title>
@endsection

@section('main-content')
    @php
        $filterInput = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
        $hasFilters = request()->hasAny(['type', 'account_id', 'category_id', 'person_id', 'q']);
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Transactions</h1>
            <p class="text-sm text-gray-500">
                {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} · {{ $transactions->total() }} entries
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('money.reports.export', request()->only(['from', 'to'])) }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <i class="fas fa-file-csv"></i>Export CSV
            </a>
            <a href="{{ route('money.transactions.create') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                <i class="fas fa-plus"></i>Add entry
            </a>
        </div>
    </div>

    {{-- Totals for whatever the filters currently show --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-4">
        <x-money.stat label="Income" :value="taka($summary['income'])" icon="fa-arrow-down" tone="emerald" />
        <x-money.stat label="Expense" :value="taka($summary['expense'])" icon="fa-arrow-up" tone="rose" />
        <x-money.stat label="Lent out" :value="taka($summary['lent'])" icon="fa-hand-holding-dollar" tone="amber" />
        <x-money.stat label="Net" :value="taka($summary['net'])" icon="fa-scale-balanced"
            :tone="$summary['net'] >= 0 ? 'emerald' : 'rose'" />
    </div>

    <x-money.card class="mb-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">From</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $filterInput }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">To</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $filterInput }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Type</label>
                <select name="type" class="{{ $filterInput }}">
                    <option value="">All types</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ \Illuminate\Support\Str::before($label, ' (') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Account</label>
                <select name="account_id" class="{{ $filterInput }}">
                    <option value="">All accounts</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected(request('account_id') == $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Person</label>
                <select name="person_id" class="{{ $filterInput }}">
                    <option value="">Anyone</option>
                    @foreach ($people as $person)
                        <option value="{{ $person->id }}" @selected(request('person_id') == $person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Search</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Title, note, ref…" class="{{ $filterInput }}">
            </div>

            <div class="sm:col-span-2 lg:col-span-6 flex flex-wrap items-center gap-2">
                <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-900 text-white text-sm font-semibold hover:bg-gray-800">
                    <i class="fas fa-filter"></i>Apply
                </button>
                @if ($hasFilters || request()->hasAny(['from', 'to']))
                    <a href="{{ route('money.transactions.index') }}"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50">Reset</a>
                @endif
            </div>
        </form>
    </x-money.card>

    <x-money.card :padded="false">
        @forelse ($transactions as $txn)
            <div class="border-b border-gray-50 last:border-0">
                <x-money.txn-row :txn="$txn" show-date />
            </div>
        @empty
            <x-money.empty icon="fa-receipt" title="No entries match"
                :message="$hasFilters ? 'Try widening the date range or clearing a filter.' : 'Nothing recorded in this period yet.'"
                action-label="Add an entry" :action-href="route('money.transactions.create')" />
        @endforelse

        @if ($transactions->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">
                {{ $transactions->links() }}
            </div>
        @endif
    </x-money.card>
@endsection
