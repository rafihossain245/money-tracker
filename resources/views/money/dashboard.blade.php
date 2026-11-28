@extends('layout.app')

@section('meta-information')
    <title>Money Dashboard</title>
@endsection

@section('main-content')
    @php
        $trendMax = max(1, $trend->max(fn($m) => max($m['income'], $m['expense'])));
        $categoryMax = max(1, (float) $byCategory->max('total'));
    @endphp

    @include('money._reminders')

    <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 px-5 py-6 text-white shadow-lg sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-12 -top-20 -z-10 h-64 w-64 rounded-full border-[28px] border-white/5"></div>
        <div class="pointer-events-none absolute bottom-[-7rem] right-36 -z-10 h-56 w-56 rounded-full bg-emerald-400/10 blur-2xl"></div>
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold text-emerald-100">
                    <i class="fas fa-sparkles"></i>Money overview
                </p>
                <h1 class="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">আপনার টাকার হিসাব, এক নজরে</h1>
                <p class="mt-1 text-sm text-emerald-100/80">{{ now()->format('l, d F Y') }} · {{ now()->format('F Y') }} overview</p>
                <div class="mt-6">
                    <p class="text-sm font-medium text-emerald-100/80">Available balance</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">{{ taka($available) }}</p>
                    <p class="mt-2 text-xs text-emerald-100/75">
                        Across {{ $accounts->count() }} active {{ \Illuminate\Support\Str::plural('account', $accounts->count()) }}
                        @if ($total != $available) · {{ taka($total) }} including parked money @endif
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('money.day') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/15">
                    <i class="fas fa-calendar-day"></i>Today's sheet
                </a>
                <a href="{{ route('money.transactions.create') }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-emerald-900 shadow-sm hover:bg-emerald-50">
                    <i class="fas fa-plus"></i>Add entry
                </a>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2 border-t border-white/15 pt-4 text-xs text-emerald-100/90">
            <span><i class="fas fa-arrow-down mr-1.5 text-emerald-300"></i>Today in: <strong class="text-white">{{ taka($todaySummary['income'] + $todaySummary['borrowed'] + $todaySummary['collected']) }}</strong></span>
            <span><i class="fas fa-arrow-up mr-1.5 text-rose-300"></i>Today out: <strong class="text-white">{{ taka($todaySummary['expense'] + $todaySummary['lent'] + $todaySummary['repaid'] + $todaySummary['fees'] + $todaySummary['vat']) }}</strong></span>
            <a class="font-semibold text-white underline decoration-white/40 underline-offset-4 hover:decoration-white"
                href="{{ route('money.transactions.index', ['period' => 'today']) }}">View today's transactions</a>
        </div>
    </section>

    <div class="mb-3 mt-6 flex flex-wrap items-end justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-gray-900">{{ now()->format('F') }} at a glance</h2>
            <p class="text-xs text-gray-500">Income, spending and monthly progress</p>
        </div>
        <a href="{{ route('money.reports.monthly') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Open monthly report <i class="fas fa-arrow-right ml-1"></i></a>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-money.stat label="Income this month" :value="taka($summary['income'])" icon="fa-arrow-down" tone="cyan"
            :sub="$summary['entries'] . ' entries logged'" />
        <x-money.stat label="Expense this month" :value="taka($summary['expense'])" icon="fa-arrow-up" tone="rose"
            :sub="$summary['fees'] + $summary['vat'] > 0 ? 'Charges + VAT: ' . taka($summary['fees'] + $summary['vat']) : 'No charges or VAT paid'" />
        <x-money.stat label="Net this month" :value="taka($summary['net'])" icon="fa-scale-balanced"
            :tone="$summary['net'] >= 0 ? 'emerald' : 'rose'"
            :sub="$summary['net'] >= 0 ? 'Saved so far' : 'Spent more than earned'"
            :href="route('money.reports.monthly')" />
    </div>

    {{-- The lending side of the notebook --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
        <x-money.stat label="আমি পাবো (receivable)" :value="taka($lending['receivable'])" icon="fa-hand-holding-dollar"
            tone="amber" sub="Money lent out, not yet back" :href="route('money.people.index')" />

        <x-money.stat label="আমি দিবো (payable)" :value="taka($lending['payable'])" icon="fa-file-invoice-dollar"
            tone="indigo" sub="What I owe others" :href="route('money.people.index')" />

        <x-money.stat label="Real position" :value="taka($available + $lending['net'])" icon="fa-sack-dollar"
            :tone="$available + $lending['net'] >= 0 ? 'emerald' : 'rose'"
            sub="Cash in hand adjusted for loans" />
    </div>

    <div class="mb-3 mt-7 flex flex-wrap items-end justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-gray-900">Your money &amp; people</h2>
            <p class="text-xs text-gray-500">Wallet balances and outstanding amounts</p>
        </div>
    </div>
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Accounts --}}
        <x-money.card title="Accounts" subtitle="Balance in each wallet" class="overflow-hidden border-gray-200 shadow-sm lg:col-span-2" :padded="false">
            <x-slot:action>
                <a href="{{ route('money.accounts.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Manage</a>
            </x-slot:action>

            @forelse ($accounts as $account)
                <a href="{{ route('money.accounts.ledger', $account) }}"
                    class="group flex items-center gap-3 px-5 py-3 border-b border-gray-100 last:border-0 hover:bg-emerald-50/40 transition">
                    <span class="w-9 h-9 rounded-lg flex items-center justify-center text-white shrink-0"
                        style="background: {{ $account->displayColor() }}">
                        <i class="fas {{ $account->displayIcon() }} text-sm"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900 truncate group-hover:text-emerald-800">{{ $account->name }}</p>
                        <p class="text-xs text-gray-500">
                            {{ $account->typeLabel() }}
                            @unless ($account->include_in_total)
                                · <span class="text-amber-700 font-semibold">not counted</span>
                            @endunless
                        </p>
                    </div>
                    <p class="text-sm font-bold {{ (float) $account->current_balance < 0 ? 'text-rose-600' : 'text-gray-900' }} whitespace-nowrap">
                        {{ taka($account->current_balance) }}
                    </p>
                </a>
            @empty
                <x-money.empty icon="fa-wallet" title="No accounts yet"
                    message="Add Cash, DBBL, bKash — whatever you actually keep money in. Every entry has to come from or land in one."
                    action-label="Add an account" :action-href="route('money.accounts.index')" />
            @endforelse
        </x-money.card>

        {{-- People --}}
        <x-money.card title="কে কত পাবে / দিবে" subtitle="Outstanding with people" class="overflow-hidden border-gray-200 shadow-sm" :padded="false">
            <x-slot:action>
                <a href="{{ route('money.people.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">All</a>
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
                <a href="{{ route('money.transactions.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">See all</a>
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
                    <a href="{{ route('money.budgets.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Set</a>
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
                        <a href="{{ route('money.budgets.index') }}" class="text-emerald-700 font-semibold hover:underline">Set one</a>
                        to see how much room is left.
                    </p>
                @endforelse
            </x-money.card>

            {{-- Savings goals --}}
            <x-money.card title="Savings goals">
                <x-slot:action>
                    <a href="{{ route('money.goals.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">All</a>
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
                        <a href="{{ route('money.goals.index') }}" class="text-emerald-700 font-semibold hover:underline">Add one</a>
                        to give the savings a target.
                    </p>
                @endforelse
            </x-money.card>
        </div>
    </div>
@endsection
