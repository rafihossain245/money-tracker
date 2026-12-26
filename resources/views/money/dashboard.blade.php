@extends('layout.app')

@section('meta-information')
    <title>Home</title>
@endsection

@section('main-content')
    @php
        $cashIn = $todaySummary['income'] + $todaySummary['borrowed'] + $todaySummary['collected'];
        $cashOut = $todaySummary['expense'] + $todaySummary['lent'] + $todaySummary['repaid'] + $todaySummary['fees'] + $todaySummary['vat'];
        $parked = $total - $available;
        $position = $available + $lending['net'];
        $charges = $summary['fees'] + $summary['vat'];
        $spentShare = $summary['income'] > 0 ? (int) round(($summary['expense'] + $charges) / $summary['income'] * 100) : null;

        // A very long balance gets smaller type rather than breaking in two.
        $length = mb_strlen(taka($available));
        $balanceSize = $length > 17 ? 'text-xl sm:text-3xl' : ($length > 12 ? 'text-3xl' : 'text-4xl');

        $quick = [
            [__('terms.expense'), 'fa-arrow-up', ['type' => 'expense']],
            [__('terms.income'), 'fa-arrow-down', ['type' => 'income']],
            ['Transfer', 'fa-right-left', ['type' => 'transfer']],
        ];
        $quickClass = 'flex min-h-16 flex-col items-center justify-center gap-1 rounded-2xl border border-gray-200 bg-white px-1 text-xs font-semibold text-slate-800 transition-colors hover:border-brand-300';

        // Until the first entry, a section that could only say ৳0 waits its turn.
        $blank = $entries === 0;
        $showAccounts = ! $blank || $accounts->isEmpty() || $accounts->contains(fn ($account) => (float) $account->current_balance != 0);
        $showLending = ! $blank || $lending['receivable'] > 0 || $lending['payable'] > 0;
        // One month has nothing to be compared with.
        $showTrend = $trend->filter(fn ($month) => $month['income'] > 0 || $month['expense'] > 0)->count() > 1;
    @endphp

    <div x-data="{ entry: null, breakdown: false, lending: false }" class="mx-auto flex max-w-2xl flex-col gap-5 lg:grid lg:max-w-none lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:items-start">

        {{-- On a phone both columns dissolve and `order` sets the reading order. --}}
        <div class="contents lg:flex lg:flex-col lg:gap-5">
            <section class="order-1 overflow-hidden rounded-3xl bg-brand-900 text-white" aria-label="{{ __('terms.available') }}">
                <div class="px-5 pb-4 pt-2">
                    <div class="flex flex-wrap items-center justify-between gap-x-2">
                        <h1 class="text-sm font-medium text-brand-200">{{ __('terms.available') }}</h1>
                        <button type="button" x-on:click="breakdown = true" class="inline-flex min-h-11 items-center gap-1 rounded-lg text-sm font-semibold text-brand-200 hover:text-white focus-visible:outline-2 focus-visible:outline-white">
                            পুরো হিসাব <i class="fas fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                    <p class="figure font-bold {{ $balanceSize }} {{ $available < 0 ? 'text-rose-300' : '' }}">{{ taka($available) }}</p>
                </div>
                {{-- Today the way a khata has it: the date in the margin, a line for
                     each, the amounts down the right. --}}
                <div class="flex border-t border-white/15">
                    <a href="{{ route('money.day') }}" class="flex w-16 shrink-0 flex-col items-center justify-center border-r-4 border-double border-brand-400 py-2 text-brand-100 hover:bg-white/10 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-white">
                        <span class="text-xl font-bold leading-tight">{{ now()->format('d') }}</span>
                        <span class="text-xs">{{ now()->format('M') }}</span>
                        <span class="sr-only">Day Book</span>
                    </a>
                    @if ($blank)
                        <p class="flex min-h-16 flex-1 items-center px-4 text-sm text-brand-100">আজ এখনো কিছু লেখা হয়নি</p>
                    @else
                        <dl class="min-w-0 flex-1 divide-y divide-white/15">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 px-4 py-2">
                                <dt class="text-sm text-brand-100">আজ {{ __('terms.cash_in') }}</dt>
                                <dd class="figure text-lg font-bold text-emerald-300">{{ taka($cashIn) }}</dd>
                            </div>
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 px-4 py-2">
                                <dt class="text-sm text-brand-100">আজ {{ __('terms.cash_out') }}</dt>
                                <dd class="figure text-lg font-bold text-rose-300">{{ taka($cashOut) }}</dd>
                            </div>
                        </dl>
                    @endif
                </div>
            </section>

            <nav aria-label="দ্রুত যোগ করুন" data-write class="order-2 grid grid-cols-4 gap-2">
                @foreach ($quick as [$label, $icon, $query])
                    <a href="{{ route('money.transactions.create', $query) }}" class="{{ $quickClass }}">
                        <i class="fas {{ $icon }} text-base text-brand-700"></i>{{ $label }}
                    </a>
                @endforeach
                <button type="button" x-on:click="lending = true" class="{{ $quickClass }}">
                    <i class="fas fa-handshake text-base text-brand-700"></i>{{ __('terms.debt') }}
                </button>
            </nav>

            @unless ($blank)
                <section class="order-4">
                    <div class="section-head">
                        <h2>{{ now()->format('F') }} মাস</h2>
                        <a href="{{ route('money.reports.monthly') }}" class="section-link">Report</a>
                    </div>
                    <div class="surface p-4">
                        <dl class="flex flex-wrap gap-x-6 gap-y-3">
                            <div class="flex-1"><dt class="text-sm text-slate-600">{{ __('terms.income') }}</dt><dd class="figure text-lg font-bold text-emerald-700">{{ taka($summary['income']) }}</dd></div>
                            <div class="flex-1"><dt class="text-sm text-slate-600">{{ __('terms.expense') }}</dt><dd class="figure text-lg font-bold text-rose-700">{{ taka($summary['expense']) }}</dd></div>
                            <div class="flex-1"><dt class="text-sm text-slate-600">{{ __('terms.charges') }}</dt><dd class="figure text-lg font-bold text-slate-900">{{ taka($charges) }}</dd></div>
                        </dl>
                        <div class="mt-3 flex flex-wrap items-baseline justify-between gap-2 border-t border-gray-100 pt-3">
                            <span class="text-sm font-semibold text-slate-700">{{ $summary['net'] >= 0 ? __('terms.net') : __('terms.net_short') }}</span>
                            <span class="figure text-xl font-bold {{ $summary['net'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ taka($summary['net']) }}</span>
                        </div>
                        @if ($spentShare === null)
                            <p class="mt-1 text-xs text-slate-500">এই মাসে এখনো কোনো আয় লেখা হয়নি।</p>
                        @else
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $spentShare) }}" aria-label="আয়ের কতটা খরচ হয়েছে">
                                <div class="h-full rounded-full {{ $spentShare > 100 ? 'bg-rose-600' : 'bg-brand-500' }}" style="width: {{ min(100, $spentShare) }}%"></div>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">আয়ের {{ $spentShare }}% খরচ আর চার্জে গেছে</p>
                        @endif
                    </div>
                </section>
            @endunless

            {{-- The first-steps list already asks for the first entry. --}}
            @if (! $blank || ! $steps)
                <section class="order-5">
                    <div class="section-head">
                        <h2>সাম্প্রতিক লেনদেন</h2>
                        <a href="{{ route('money.transactions.index') }}" class="section-link">সব দেখুন</a>
                    </div>
                    <div class="surface divide-y divide-gray-100 overflow-hidden">
                        @forelse ($recent->take(6) as $txn)
                            <x-money.txn-row :txn="$txn" show-date :return-to="route('money.dashboard')" />
                        @empty
                            <x-money.empty icon="fa-receipt" title="এখনো কিছু লেখা হয়নি"
                                :message="auth()->user()->canWrite() ? 'আজকের একটা খরচ দিয়ে শুরু করুন।' : null"
                                action-label="প্রথম লেনদেন" :action-href="route('money.transactions.create')" />
                        @endforelse
                    </div>
                </section>
            @endif

            @includeWhen($showTrend, 'money._home-fold', [
                'id' => 'home-trend',
                'title' => 'গত ৬ মাসের আয় ও খরচ',
                'place' => 'order-10',
                'link' => ['বছরের report', route('money.reports.yearly')],
                'body' => 'money._home-trend',
            ])
        </div>

        <div class="contents lg:flex lg:flex-col lg:gap-5">
            @if ($dueRecurring->isNotEmpty() || $dueLoans->isNotEmpty())
                <div class="order-3">@include('money._reminders')</div>
            @endif

            {{-- First thing to see on an empty ledger; after that, below what the person has. --}}
            @includeWhen($steps, 'money._home-start', ['place' => $blank ? 'order-first' : 'order-3'])

            @if ($showAccounts)
                <section class="order-6">
                    <div class="section-head">
                        <h2>আমার account</h2>
                        <a href="{{ route('money.accounts.index') }}" class="section-link">সব দেখুন ({{ $accounts->count() }})</a>
                    </div>
                    <div class="surface divide-y divide-gray-100 overflow-hidden">
                        @forelse ($accounts->take(5) as $account)
                            <a href="{{ route('money.accounts.ledger', $account) }}" class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-gray-50">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm text-white" style="background: {{ $account->displayColor() }}"><i class="fas {{ $account->displayIcon() }}"></i></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block break-words text-sm font-semibold text-slate-900">{{ $account->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $account->typeLabel() }}@unless ($account->include_in_total) · <span class="font-semibold text-amber-700">{{ __('terms.not_counted') }}</span>@endunless</span>
                                </span>
                                <x-money.amount :value="$account->current_balance" class="text-sm font-bold {{ (float) $account->current_balance < 0 ? 'text-rose-700' : 'text-slate-900' }}" />
                            </a>
                        @empty
                            <x-money.empty icon="fa-wallet" title="কোনো account নেই" message="Cash, bank বা bKash, যেখানে টাকা রাখেন।"
                                action-label="Account যোগ করুন" :action-href="route('money.accounts.index')" />
                        @endforelse
                    </div>
                </section>
            @endif

            @if ($showLending)
                <section class="order-7">
                    <div class="section-head">
                        <h2>{{ __('terms.debt') }}</h2>
                        <a href="{{ route('money.people.index') }}" class="section-link">সব মানুষ</a>
                    </div>
                    <div class="surface overflow-hidden">
                        <dl class="flex flex-wrap gap-px bg-gray-100">
                            <div class="flex-1 bg-white px-4 py-3"><dt class="text-sm text-slate-600">{{ __('terms.receivable') }}</dt><dd class="figure text-lg font-bold text-emerald-700">{{ taka($lending['receivable']) }}</dd></div>
                            <div class="flex-1 bg-white px-4 py-3"><dt class="text-sm text-slate-600">{{ __('terms.payable') }}</dt><dd class="figure text-lg font-bold text-rose-700">{{ taka($lending['payable']) }}</dd></div>
                        </dl>
                        @foreach ($people->take(2) as $person)
                            <a href="{{ route('money.people.ledger', $person->id) }}" class="flex min-h-12 items-center justify-between gap-3 border-t border-gray-100 px-4 py-2 text-sm hover:bg-gray-50">
                                <span class="min-w-0 break-words font-medium text-slate-900">{{ $person->name }}</span>
                                <span class="text-right"><span class="block text-xs text-slate-500">{{ __($person->balance > 0 ? 'terms.receivable' : 'terms.payable') }}</span>
                                    <x-money.amount :value="abs($person->balance)" class="font-bold {{ $person->balance > 0 ? 'text-emerald-700' : 'text-rose-700' }}" /></span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($budgets->isNotEmpty() || $goals->isNotEmpty())
                <section class="order-8 space-y-3">
                    @if ($budgets->isNotEmpty())
                        <div>
                            <div class="section-head"><h2>Budget</h2><a href="{{ route('money.budgets.index') }}" class="section-link">সব দেখুন</a></div>
                            <div class="surface space-y-3 p-4">
                                @foreach ($budgets->take(3) as $budget)
                                    <div>
                                        <div class="mb-1 flex flex-wrap justify-between gap-2 text-sm">
                                            <span class="min-w-0 break-words font-medium text-slate-800">{{ $budget->category?->name ?? '—' }}</span>
                                            <span class="figure {{ $budget->over ? 'font-bold text-rose-700' : 'text-slate-600' }}">{{ taka($budget->spent) }} / {{ taka($budget->amount) }}</span>
                                        </div>
                                        <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                                            <div class="h-full rounded-full {{ $budget->over ? 'bg-rose-600' : ($budget->percent >= 80 ? 'bg-amber-500' : 'bg-slate-700') }}" style="width: {{ $budget->percent }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($goals->isNotEmpty())
                        <div>
                            <div class="section-head"><h2>জমানোর লক্ষ্য</h2><a href="{{ route('money.goals.index') }}" class="section-link">সব দেখুন</a></div>
                            <div class="surface space-y-3 p-4">
                                @foreach ($goals->take(2) as $goal)
                                    <div>
                                        <div class="mb-1 flex flex-wrap justify-between gap-2 text-sm">
                                            <span class="min-w-0 break-words font-medium text-slate-800">{{ $goal->name }}</span>
                                            <span class="figure text-slate-600">{{ taka($goal->progressAmount()) }} / {{ taka($goal->target_amount) }}</span>
                                        </div>
                                        <div class="h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-brand-500" style="width: {{ $goal->progressPercent() }}%"></div></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>
            @endif

            @includeWhen($byCategory->isNotEmpty(), 'money._home-fold', [
                'id' => 'home-categories',
                'title' => now()->format('F').' মাসে খরচ কোথায় গেল',
                'place' => 'order-9',
                'link' => ['Report', route('money.reports.monthly')],
                'body' => 'money._home-categories',
            ])
        </div>

        {{-- Every total, with what it covers. --}}
        <x-money.modal state="breakdown" title="পুরো হিসাব" width="max-w-md">
            <dl class="divide-y divide-gray-100">
                @foreach ([
                    [__('terms.available'), $available, 'চালু account, যেগুলো হিসাবে ধরা হয়'],
                    [__('terms.excluded'), $parked, 'চালু account, যেগুলো হিসাবের বাইরে রেখেছেন'],
                    [__('terms.all_active'), $total, 'উপরের দুটো মিলিয়ে'],
                    [__('terms.receivable'), $lending['receivable'], 'ধার দিয়েছেন, এখনো ফেরত আসেনি'],
                    [__('terms.payable'), $lending['payable'], 'আপনার দেনা'],
                    [__('terms.adjusted'), $position, 'ব্যবহারযোগ্য টাকা + পাবো − দেবো। বাইরে রাখা টাকা এতে নেই'],
                ] as [$label, $value, $help])
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <dt class="min-w-0 flex-1 basis-40"><span class="block text-sm font-semibold text-slate-900">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $help }}</span></dt>
                        <dd class="figure text-base font-bold {{ $value < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ taka($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-money.modal>

        <x-money.modal state="lending" title="ধার-দেনা" width="max-w-sm">
            <div class="grid grid-cols-2 gap-2">
                @foreach (['lend' => 'fa-hand-holding-dollar', 'borrow' => 'fa-hand-holding-heart', 'collect' => 'fa-arrow-rotate-left', 'repay' => 'fa-rotate-right'] as $type => $icon)
                    <a href="{{ route('money.transactions.create', ['type' => $type]) }}" class="{{ $quickClass }} min-h-20 text-sm">
                        <i class="fas {{ $icon }} text-lg text-brand-700"></i>{{ __('terms.'.$type) }}
                    </a>
                @endforeach
            </div>
        </x-money.modal>

        @include('money._entry-workspace')
    </div>
@endsection
