@extends('layout.app')

@section('meta-information')
    <title>Transactions</title>
@endsection

@section('main-content')
    @php
        $filterParams = request()->only(['period', 'from', 'to', 'type', 'account_id', 'category_id', 'person_id', 'q']);
        $hasFilters = request()->hasAny(['period', 'from', 'to', 'type', 'account_id', 'category_id', 'person_id', 'q']);
        $lastMonth = now()->subMonthNoOverflow();
        $lastRange = ['from' => $lastMonth->copy()->startOfMonth()->toDateString(), 'to' => $lastMonth->copy()->endOfMonth()->toDateString()];
        $isLast = $period === 'custom' && $from->toDateString() === $lastRange['from'] && $to->toDateString() === $lastRange['to'];
        $narrow = array_filter(request()->only(['type', 'account_id', 'category_id', 'person_id', 'q']));
        $more = count(array_diff_key($narrow, ['q' => 1]));
        $presets = [
            ['This month', ['period' => 'this_month'], $period === 'this_month'],
            ['Today', ['period' => 'today'], $period === 'today'],
            ['Yesterday', ['period' => 'yesterday'], $period === 'yesterday'],
            ['This week', ['period' => 'this_week'], $period === 'this_week'],
            ['Last month', ['period' => 'custom'] + $lastRange, $isLast],
            ['All', ['period' => 'all_time'], $period === 'all_time'],
        ];
        // The page's own order is kept; the dates only add headings to it.
        $days = $transactions->getCollection()->groupBy(fn ($txn) => $txn->txn_date->toDateString());
        $charges = $summary['fees'] + $summary['vat'];
    @endphp

    @include('money._history-tabs')

    <div class="mx-auto max-w-3xl" x-data="{ entry: null, sheet: false }">
        <form method="GET" action="{{ route('money.transactions.index') }}" role="search" class="mb-3 space-y-2">
            {{-- Pressing Apply means "these dates". --}}
            <input type="hidden" name="period" value="custom">

            <div class="flex items-center gap-2">
                <div class="relative min-w-0 flex-1">
                    <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Search transactions"
                        placeholder="নাম, note বা পরিমাণ" class="field pl-9">
                </div>
                <button type="button" x-on:click="sheet = true" :aria-expanded="sheet" class="btn btn-secondary">
                    <i class="fas fa-sliders"></i>Filter
                    @if ($more)<span class="rounded-full bg-brand-700 px-1.5 text-xs text-white">{{ $more }}</span>@endif
                </button>
            </div>

            <div class="scroll-x" role="group" aria-label="Period">
                @foreach ($presets as [$name, $query, $active])
                    <a href="{{ route('money.transactions.index', $query + $narrow) }}" @if ($active) aria-current="true" @endif
                        class="chip {{ $active ? 'chip-on' : '' }}">{{ $name }}</a>
                @endforeach
            </div>

            {{-- A sheet from the bottom on a phone, a panel in place on a wider screen. --}}
            <div x-show="sheet" x-cloak x-on:keydown.escape.window="sheet = false">
                <div class="fixed inset-0 z-40 bg-slate-900/50 sm:hidden" x-on:click="sheet = false"></div>
                <div class="fixed inset-x-0 bottom-0 z-40 max-h-[80vh] overflow-y-auto rounded-t-3xl bg-white p-4 sm:static sm:z-auto sm:max-h-none sm:rounded-2xl sm:border sm:border-gray-200"
                    style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
                    <div class="mb-2 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-900">Filter</h2>
                        <button type="button" x-on:click="sheet = false" aria-label="Close" class="icon-btn"><i class="fas fa-xmark"></i></button>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="from" class="field-label">তারিখ থেকে</label>
                            <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" aria-label="Date from" class="field">
                        </div>
                        <div>
                            <label for="to" class="field-label">পর্যন্ত</label>
                            <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" aria-label="Date to" class="field">
                        </div>
                        <div>
                            <label for="type" class="field-label">ধরন</label>
                            <select id="type" name="type" class="field">
                                <option value="">All types</option>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ __('terms.'.$value) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="account_id" class="field-label">Account</label>
                            <select id="account_id" name="account_id" class="field">
                                <option value="">All accounts</option>
                                @foreach ($filterAccounts as $account)
                                    <option value="{{ $account->id }}" @selected(($filters['account_id'] ?? '') == $account->id)>{{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="category_id" class="field-label">Category</label>
                            <select id="category_id" name="category_id" class="field">
                                <option value="">All categories</option>
                                @foreach ($filterCategories as $category)
                                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->fullName() }} · {{ ucfirst($category->type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="person_id" class="field-label">মানুষ</label>
                            <select id="person_id" name="person_id" class="field">
                                <option value="">All people</option>
                                @foreach ($filterPeople as $person)
                                    <option value="{{ $person->id }}" @selected(($filters['person_id'] ?? '') == $person->id)>{{ $person->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3 w-full sm:w-auto">Apply</button>
                </div>
            </div>
        </form>

        {{-- One line of totals; the rest is there when asked for. --}}
        <div class="surface mb-3 px-4 py-3" x-data="{ all: false }">
            <p class="text-sm text-slate-600">{{ $from->format('d M') }} – {{ $to->format('d M Y') }} · {{ number_format($summary['entries']) }} টা লেনদেন
                @if ($hasFilters)
                    · <a href="{{ route('money.transactions.index') }}" class="font-semibold text-brand-700 underline">Filter সরান</a>
                @endif
            </p>
            <dl class="mt-1 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                <div><dt class="inline text-slate-600">{{ __('terms.income') }}</dt> <dd class="figure inline font-bold text-emerald-700">{{ taka($summary['income']) }}</dd></div>
                <div><dt class="inline text-slate-600">{{ __('terms.expense') }}</dt> <dd class="figure inline font-bold text-rose-700">{{ taka($summary['expense']) }}</dd></div>
                <button type="button" x-on:click="all = !all" :aria-expanded="all" class="font-semibold text-brand-700" x-text="all ? 'কম দেখুন' : 'আরও হিসাব'">আরও হিসাব</button>
            </dl>
            <div x-show="all" x-cloak class="mt-2 border-t border-gray-100 pt-2">
                <dl class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                    <div><dt class="inline text-slate-600">{{ __('terms.charges') }}</dt> <dd class="figure inline font-bold">{{ taka($charges) }}</dd></div>
                    <div><dt class="inline text-slate-600">{{ $summary['net'] >= 0 ? __('terms.net') : __('terms.net_short') }}</dt> <dd class="figure inline font-bold {{ $summary['net'] < 0 ? 'text-rose-700' : '' }}">{{ taka($summary['net']) }}</dd></div>
                    <div><dt class="inline text-slate-600">{{ __('terms.lend') }}</dt> <dd class="figure inline font-bold">{{ taka($summary['lent']) }}</dd></div>
                </dl>
                <p class="mt-1 text-xs text-slate-500">ধার দেওয়া-নেওয়া আয় বা খরচে ধরা হয় না।</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <a href="{{ route('money.transactions.print', $filterParams) }}" target="_blank" rel="noopener" class="btn btn-secondary"><i class="fas fa-print"></i>Print</a>
                    <a href="{{ route('money.reports.export', $filterParams) }}" class="btn btn-secondary"><i class="fas fa-file-csv"></i>Export CSV</a>
                </div>
            </div>
        </div>

        @forelse ($days as $date => $entries)
            @php $day = \Illuminate\Support\Carbon::parse($date); @endphp
            <section class="mb-3">
                <h2 class="mb-1 flex items-center justify-between px-1 text-sm font-semibold text-slate-600">
                    <span>{{ $day->isToday() ? 'আজ' : ($day->isYesterday() ? 'গতকাল' : $day->format('l')) }}, {{ $day->format('d M Y') }}</span>
                    <a href="{{ route('money.day', ['date' => $date]) }}" class="font-medium text-brand-700 hover:underline">Day Book</a>
                </h2>
                <div class="surface divide-y divide-gray-100 overflow-hidden">
                    @foreach ($entries as $txn)
                        <x-money.txn-row :txn="$txn" />
                    @endforeach
                </div>
            </section>
        @empty
            <x-money.card>
                <x-money.empty icon="fa-receipt" title="কিছু পাওয়া যায়নি"
                    :message="$hasFilters ? 'অন্য তারিখ দিন বা filter সরান।' : 'এই সময়ে কোনো লেনদেন লেখা হয়নি।'"
                    action-label="নতুন লেনদেন" :action-href="route('money.transactions.create')" />
            </x-money.card>
        @endforelse

        @if ($transactions->hasPages())
            <div class="mt-3">{{ $transactions->links() }}</div>
        @endif

        @include('money._entry-workspace')
    </div>
@endsection
