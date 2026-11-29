@extends('layout.app')

@section('meta-information')
    <title>Money Dashboard</title>
@endsection

@section('main-content')
    @php
        $trendMax = max(1, $trend->max(fn($m) => max($m['income'], $m['expense'])));
        $categoryMax = max(1, (float) $byCategory->max('total'));
    @endphp

    <x-money.hero title="আপনার টাকার হিসাব" :subtitle="now()->format('l, d F Y')" icon="fa-wallet" color="brand"
        :stats="[
            ['Today in', taka($todaySummary['income'] + $todaySummary['borrowed'] + $todaySummary['collected']), 'in'],
            ['Today out', taka($todaySummary['expense'] + $todaySummary['lent'] + $todaySummary['repaid'] + $todaySummary['fees'] + $todaySummary['vat']), 'out'],
            ['Active accounts', $accounts->count(), 'plain'],
            ['With parked money', taka($total), 'plain'],
        ]">
        <x-slot:meta>
            <div class="border-white/15 lg:border-l lg:pl-8">
                <p class="text-xs font-semibold text-slate-400">Available balance</p>
                <p class="text-3xl font-bold tabular-nums sm:text-4xl">{{ taka($available) }}</p>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('money.transactions.create') }}"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 py-3 sm:flex-none sm:py-2.5 text-sm font-semibold text-white hover:bg-brand-800">
                <i class="fas fa-plus"></i>Add entry
            </a>
            <a href="{{ route('money.day') }}"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-white px-4 py-3 sm:flex-none sm:py-2.5 text-sm font-semibold text-slate-900 hover:bg-gray-100">
                <i class="fas fa-calendar-day"></i>Today's sheet
            </a>
        </x-slot:actions>
    </x-money.hero>

    @include('money._reminders')

    @php
        $position = $available + $lending['net'];
        $charges = $summary['fees'] + $summary['vat'];
        $spentShare = $summary['income'] > 0 ? (int) round(($summary['expense'] + $charges) / $summary['income'] * 100) : null;
        $tile = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-brand-300 active:bg-gray-50';
        $total_card = 'col-span-2 flex items-center justify-between gap-3';
    @endphp

    <div class="grid grid-cols-1 gap-x-5 gap-y-6 xl:grid-cols-2">
        <section>
            <div class="mb-2 flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">{{ now()->format('F') }} মাস</h2>
                <a href="{{ route('money.reports.monthly') }}" class="py-1 text-sm font-semibold text-brand-700 hover:underline">Report</a>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('money.reports.monthly') }}" class="{{ $tile }}">
                    <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-600"><i class="fas fa-arrow-down text-xs text-emerald-700"></i>আয়</span>
                    <span class="mt-1 block break-all text-xl font-bold tabular-nums text-emerald-700">{{ taka($summary['income']) }}</span>
                    <span class="block text-xs text-slate-500">{{ $summary['entries'] }} entries</span>
                </a>
                <a href="{{ route('money.reports.monthly') }}" class="{{ $tile }}">
                    <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-600"><i class="fas fa-arrow-up text-xs text-rose-700"></i>খরচ</span>
                    <span class="mt-1 block break-all text-xl font-bold tabular-nums text-rose-700">{{ taka($summary['expense']) }}</span>
                    <span class="block text-xs text-slate-500">{{ $charges > 0 ? '+ charge ' . taka($charges) : 'No charges' }}</span>
                </a>
                <a href="{{ route('money.reports.monthly') }}" class="{{ $tile }} col-span-2">
                    <span class="{{ $total_card }}">
                        <span class="text-sm font-semibold text-slate-600">{{ $summary['net'] >= 0 ? 'এই মাসে থাকল' : 'আয়ের চেয়ে বেশি খরচ' }}</span>
                        <span class="break-all text-xl font-bold tabular-nums {{ $summary['net'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">{{ taka($summary['net']) }}</span>
                    </span>
                    @if ($spentShare !== null)
                        <span class="mt-2.5 block h-2 overflow-hidden rounded-full bg-gray-100">
                            <span class="block h-full rounded-full {{ $spentShare > 100 ? 'bg-rose-600' : 'bg-brand-500' }}" style="width: {{ min(100, $spentShare) }}%"></span>
                        </span>
                        <span class="mt-1 block text-xs text-slate-500">আয়ের {{ $spentShare }}% খরচ হয়েছে</span>
                    @endif
                </a>
            </div>
        </section>

        <section>
            <div class="mb-2 flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">ধার-দেনা</h2>
                <a href="{{ route('money.people.index') }}" class="py-1 text-sm font-semibold text-brand-700 hover:underline">People</a>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('money.people.index') }}" class="{{ $tile }}">
                    <span class="block text-sm font-semibold text-slate-600">আমি পাবো</span>
                    <span class="mt-1 block break-all text-xl font-bold tabular-nums text-emerald-700">{{ taka($lending['receivable']) }}</span>
                </a>
                <a href="{{ route('money.people.index') }}" class="{{ $tile }}">
                    <span class="block text-sm font-semibold text-slate-600">আমি দিবো</span>
                    <span class="mt-1 block break-all text-xl font-bold tabular-nums text-rose-700">{{ taka($lending['payable']) }}</span>
                </a>
                <a href="{{ route('money.people.index') }}" class="{{ $tile }} {{ $total_card }}">
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-600">Real position</span>
                        <span class="block text-xs text-slate-500">Balance + পাবো − দিবো</span>
                    </span>
                    <span class="break-all text-xl font-bold tabular-nums {{ $position >= 0 ? 'text-slate-900' : 'text-rose-700' }}">{{ taka($position) }}</span>
                </a>
            </div>
        </section>
    </div>

    <div class="mb-3 mt-7 flex flex-wrap items-end justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-gray-900">Your money &amp; people</h2>
            <p class="text-xs text-gray-500">Wallet balances and outstanding amounts</p>
        </div>
        <a href="{{ route('money.accounts.index') }}" class="py-1 text-sm font-semibold text-brand-700 hover:underline">Manage accounts</a>
    </div>
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Accounts --}}
        <section class="lg:col-span-2">
            @if ($accounts->isEmpty())
                <x-money.card>
                    <x-money.empty icon="fa-wallet" title="No accounts yet"
                        message="Add Cash, DBBL, bKash — whatever you actually keep money in. Every entry has to come from or land in one."
                        action-label="Add an account" :action-href="route('money.accounts.index')" />
                </x-money.card>
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($accounts as $account)
                        <a href="{{ route('money.accounts.ledger', $account) }}"
                            class="group rounded-2xl border border-t-4 border-gray-200 bg-white p-3.5 shadow-sm transition hover:shadow-md active:bg-gray-50"
                            style="border-top-color: {{ $account->displayColor() }}">
                            <span class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                                <i class="fas {{ $account->displayIcon() }} text-xs" style="color: {{ $account->displayColor() }}"></i>
                                <span class="truncate group-hover:text-brand-800">{{ $account->name }}</span>
                            </span>
                            <span class="mt-1 block break-all text-lg font-bold tabular-nums {{ (float) $account->current_balance < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ taka($account->current_balance) }}</span>
                            <span class="block text-xs text-slate-500">
                                {{ $account->typeLabel() }}
                                @unless ($account->include_in_total)
                                    · <span class="font-semibold text-amber-700">not counted</span>
                                @endunless
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- People --}}
        <x-money.card title="কে কত পাবে / দিবে" subtitle="Outstanding with people" class="overflow-hidden border-gray-200 shadow-sm" :padded="false">
            <x-slot:action>
                <a href="{{ route('money.people.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">All</a>
            </x-slot:action>

            @forelse ($people as $person)
                <a href="{{ route('money.people.ledger', $person->id) }}"
                    class="flex items-center gap-3 px-5 py-3 border-b border-gray-50 last:border-0 hover:bg-gray-50/80 transition">
                    <span class="w-8 h-8 rounded-full bg-gray-100 text-gray-600 text-xs font-bold flex items-center justify-center shrink-0">
                        {{ mb_substr($person->name, 0, 1) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $person->name }}</p>
                        <p class="text-xs {{ $person->balance > 0 ? 'text-amber-700' : 'text-indigo-600' }}">
                            {{ $person->balance > 0 ? 'পাবো' : 'দিবো' }}
                        </p>
                    </div>
                    <p class="text-sm font-bold {{ $person->balance > 0 ? 'text-amber-700' : 'text-indigo-600' }} whitespace-nowrap">
                        {{ taka(abs($person->balance)) }}
                    </p>
                </a>
            @empty
                <x-money.empty icon="fa-user-group" title="All settled"
                    message="Nobody owes you and you owe nobody — or nothing has been recorded yet." />
            @endforelse
        </x-money.card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        {{-- Six-month trend, drawn with plain divs so the page needs no chart library --}}
        <x-money.card title="Last 6 months" subtitle="Income vs expense">
            <div class="flex items-end justify-between gap-2 h-44">
                @foreach ($trend as $month)
                    <div class="flex-1 flex flex-col items-center gap-1 min-w-0">
                        <div class="w-full flex items-end justify-center gap-1 h-36">
                            <div class="w-1/2 max-w-6 bg-emerald-500 rounded-t transition-all"
                                style="height: {{ max(2, $month['income'] / $trendMax * 100) }}%"
                                title="Income {{ taka($month['income']) }}"></div>
                            <div class="w-1/2 max-w-6 bg-rose-400 rounded-t transition-all"
                                style="height: {{ max(2, $month['expense'] / $trendMax * 100) }}%"
                                title="Expense {{ taka($month['expense']) }}"></div>
                        </div>
                        <span class="text-[10px] text-gray-500 truncate w-full text-center">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="flex items-center justify-center gap-4 mt-3 text-[11px] text-gray-600">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>Income</span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-400"></span>Expense</span>
            </div>
        </x-money.card>

        {{-- Where this month's money went --}}
        <x-money.card title="Where the money went" subtitle="{{ now()->format('F Y') }} expenses by category">
            @forelse ($byCategory as $row)
                <div class="mb-3 last:mb-0">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-gray-700 truncate pr-2">{{ $row->name }}</span>
                        <span class="text-gray-600 whitespace-nowrap">{{ taka($row->total) }}</span>
                    </div>
                    <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                        <div class="h-full rounded-full"
                            style="width: {{ max(2, $row->total / $categoryMax * 100) }}%; background: {{ $row->color ?: '#e11d48' }}"></div>
                    </div>
                </div>
            @empty
                <x-money.empty icon="fa-chart-pie" title="No spending this month"
                    message="Log an expense and the split shows up here." />
            @endforelse
        </x-money.card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-4">
        {{-- Recent activity --}}
        <x-money.card title="Recent entries" class="lg:col-span-2" :padded="false">
            <x-slot:action>
                <a href="{{ route('money.transactions.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">See all</a>
            </x-slot:action>

            @forelse ($recent as $txn)
                <div class="border-b border-gray-50 last:border-0">
                    <x-money.txn-row :txn="$txn" show-date :return-to="route('money.dashboard')" />
                </div>
            @empty
                <x-money.empty icon="fa-receipt" title="No entries yet"
                    message="Start with today's sheet — write the day down the way you would on paper."
                    action-label="Add first entry" :action-href="route('money.transactions.create')" />
            @endforelse
        </x-money.card>

        <div class="space-y-4">
            {{-- Budgets --}}
            <x-money.card title="Budgets" subtitle="{{ now()->format('F') }} so far">
                <x-slot:action>
                    <a href="{{ route('money.budgets.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Set</a>
                </x-slot:action>

                @forelse ($budgets as $budget)
                    <div class="mb-3 last:mb-0">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-gray-700 truncate pr-2">{{ $budget->category?->name ?? '—' }}</span>
                            <span class="{{ $budget->over ? 'text-rose-600 font-bold' : 'text-gray-600' }} whitespace-nowrap">
                                {{ short_taka($budget->spent) }} / {{ short_taka($budget->amount) }}
                            </span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $budget->over ? 'bg-rose-500' : ($budget->percent > 80 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                style="width: {{ $budget->percent }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-500 py-2">
                        No budget set for {{ now()->format('F') }}.
                        <a href="{{ route('money.budgets.index') }}" class="text-brand-700 font-semibold hover:underline">Set one</a>
                        to see how much room is left.
                    </p>
                @endforelse
            </x-money.card>

            {{-- Savings goals --}}
            <x-money.card title="Savings goals">
                <x-slot:action>
                    <a href="{{ route('money.goals.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">All</a>
                </x-slot:action>

                @forelse ($goals as $goal)
                    <div class="mb-3 last:mb-0">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-gray-700 truncate pr-2">{{ $goal->name }}</span>
                            <span class="text-gray-600 whitespace-nowrap">{{ $goal->progressPercent() }}%</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full rounded-full bg-cyan-500" style="width: {{ $goal->progressPercent() }}%"></div>
                        </div>
                        <p class="mt-1 text-[11px] text-gray-500">
                            {{ taka($goal->progressAmount()) }} of {{ taka($goal->target_amount) }}
                            @if ($goal->remaining() > 0) · {{ taka($goal->remaining()) }} to go @endif
                        </p>
                    </div>
                @empty
                    <p class="text-xs text-gray-500 py-2">
                        No goal yet.
                        <a href="{{ route('money.goals.index') }}" class="text-brand-700 font-semibold hover:underline">Add one</a>
                        to give the savings a target.
                    </p>
                @endforelse
            </x-money.card>
        </div>
    </div>
@endsection
