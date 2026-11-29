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
        $trendMax = max(1, $trend->max(fn ($m) => max($m['income'], $m['expense'])));
        $categoryMax = max(1, (float) $byCategory->max('total'));
    @endphp

    <div x-data="{ entry: null, breakdown: false, lending: false }" class="mx-auto flex max-w-2xl flex-col gap-5 lg:grid lg:max-w-none lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:items-start">

        {{-- On a phone both columns dissolve and `order` sets the reading order. --}}
        <div class="contents lg:flex lg:flex-col lg:gap-5">
            <section class="order-1 rounded-3xl bg-slate-900 p-5 text-white" aria-label="{{ __('terms.available') }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h1 class="text-sm font-medium text-slate-300">{{ __('terms.available') }}</h1>
                    <button type="button" x-on:click="breakdown = true" class="inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-brand-200 hover:text-white">
                        পুরো হিসাব <i class="fas fa-chevron-right text-xs"></i>
                    </button>
                </div>
                <p class="figure font-bold {{ $balanceSize }} {{ $available < 0 ? 'text-rose-300' : '' }}">{{ taka($available) }}</p>
                <dl class="mt-4 flex flex-wrap gap-2">
                    <div class="flex-1 rounded-2xl bg-white/10 px-3 py-2">
                        <dt class="text-xs text-slate-300">আজ {{ __('terms.cash_in') }}</dt>
                        <dd class="figure text-lg font-bold text-emerald-300">{{ taka($cashIn) }}</dd>
                    </div>
                    <div class="flex-1 rounded-2xl bg-white/10 px-3 py-2">
                        <dt class="text-xs text-slate-300">আজ {{ __('terms.cash_out') }}</dt>
                        <dd class="figure text-lg font-bold text-rose-300">{{ taka($cashOut) }}</dd>
                    </div>
                </dl>
            </section>

            <nav aria-label="দ্রুত যোগ করুন" class="order-2 grid grid-cols-4 gap-2">
                @foreach ($quick as [$label, $icon, $query])
                    <a href="{{ route('money.transactions.create', $query) }}" class="{{ $quickClass }}">
                        <i class="fas {{ $icon }} text-base text-brand-700"></i>{{ $label }}
                    </a>
                @endforeach
                <button type="button" data-write x-on:click="lending = true" class="{{ $quickClass }}">
                    <i class="fas fa-handshake text-base text-brand-700"></i>{{ __('terms.debt') }}
                </button>
            </nav>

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

            <section class="order-7">
                <div class="section-head">
                    <h2>সাম্প্রতিক লেনদেন</h2>
                    <a href="{{ route('money.transactions.index') }}" class="section-link">সব দেখুন</a>
                </div>
                <div class="surface divide-y divide-gray-100 overflow-hidden">
                    @forelse ($recent->take(6) as $txn)
                        <x-money.txn-row :txn="$txn" show-date :return-to="route('money.dashboard')" />
                    @empty
                        <x-money.empty icon="fa-receipt" title="এখনো কিছু লেখা হয়নি"
                            message="আজকের একটা খরচ দিয়ে শুরু করুন।"
                            action-label="প্রথম লেনদেন" :action-href="route('money.transactions.create')" />
                    @endforelse
                </div>
            </section>

            <section class="order-9">
                <details class="surface overflow-hidden">
                    <summary class="flex min-h-12 cursor-pointer items-center justify-between px-4 text-sm font-semibold text-slate-800">
                        খরচ কোথায় গেল ও ৬ মাসের ধারা <i class="fas fa-chevron-down text-xs text-slate-500"></i>
                    </summary>
                    <div class="space-y-5 border-t border-gray-100 p-4">
                        <div>
                            @forelse ($byCategory->take(5) as $row)
                                <div class="mb-3 last:mb-0">
                                    <div class="mb-1 flex flex-wrap justify-between gap-2 text-sm">
                                        <span class="min-w-0 break-words font-medium text-slate-800">{{ $row->name }}</span>
                                        <span class="figure text-slate-700">{{ taka($row->total) }}</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                                        <div class="h-full rounded-full" style="width: {{ max(2, $row->total / $categoryMax * 100) }}%; background: {{ $row->color ?: '#475569' }}"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">এই মাসে কোনো খরচ নেই।</p>
                            @endforelse
                        </div>
                        <table class="w-full text-sm">
                            <caption class="mb-1 text-left text-sm font-semibold text-slate-800">গত ৬ মাস</caption>
                            <thead class="sr-only"><tr><th>মাস</th><th>তুলনা</th><th>{{ __('terms.income') }}</th><th>{{ __('terms.expense') }}</th></tr></thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($trend as $month)
                                    <tr>
                                        <th scope="row" class="py-1.5 pr-2 text-left font-medium text-slate-600">{{ \Illuminate\Support\Str::before($month['label'], ' ') }}</th>
                                        <td class="hidden w-1/3 sm:table-cell" aria-hidden="true">
                                            <div class="h-1.5 rounded-full bg-emerald-600" style="width: {{ $month['income'] / $trendMax * 100 }}%"></div>
                                            <div class="mt-1 h-1.5 rounded-full bg-rose-600" style="width: {{ $month['expense'] / $trendMax * 100 }}%"></div>
                                        </td>
                                        <td class="figure py-1.5 text-right text-emerald-700">{{ taka($month['income']) }}</td>
                                        <td class="figure py-1.5 pl-3 text-right text-rose-700">{{ taka($month['expense']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
        </div>

        <div class="contents lg:flex lg:flex-col lg:gap-5">
            @if ($dueRecurring->isNotEmpty() || $dueLoans->isNotEmpty())
                <div class="order-3">@include('money._reminders')</div>
            @endif

            <section class="order-5">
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

            <section class="order-6">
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
