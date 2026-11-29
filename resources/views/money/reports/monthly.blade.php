@extends('layout.app')

@section('meta-information')
    <title>Monthly Report — {{ $month->format('F Y') }}</title>
@endsection

@section('main-content')
    @php
        $expenseMax = max(1, (float) $expenseByCategory->max('total'));
        $incomeMax = max(1, (float) $incomeByCategory->max('total'));
        $dailyMax = max(1, $daily->max(fn($d) => max($d['income'], $d['expense'])));
        $trendMax = max(1, $trend->max(fn($m) => max($m['income'], $m['expense'])));

        $change = function (float $now, float $before): ?array {
            if ($before <= 0) {
                return null;
            }
            $pct = round(($now - $before) / $before * 100);
            return ['pct' => abs($pct), 'up' => $pct >= 0];
        };

        $incomeChange = $change($summary['income'], $previous['income']);
        $expenseChange = $change($summary['expense'], $previous['expense']);
    @endphp

    @php
        $versus = fn (?array $c) => $c ? ($c['up'] ? '▲' : '▼') . ' ' . $c['pct'] . '% vs last month' : 'No comparison';
        $kept = $summary['income'] > 0 ? round($summary['net'] / $summary['income'] * 100) : null;
    @endphp

    <x-money.hero :title="$month->format('F Y')" :subtitle="$summary['entries'] . ' entries · মাসের report'" icon="fa-chart-column" color="brand"
        :stats="[
            [__('terms.income'), taka($summary['income']), 'in'],
            [__('terms.expense'), taka($summary['expense']), 'out'],
            [$summary['net'] >= 0 ? __('terms.net') : __('terms.net_short'), taka($summary['net']), $summary['net'] >= 0 ? 'plain' : 'out'],
            [__('terms.charges'), taka($summary['fees'] + $summary['vat']), 'plain'],
        ]">
        <x-slot:meta>
            <div class="flex flex-wrap gap-x-4 text-sm text-slate-600">
                <p><span class="font-semibold text-slate-800">Income</span> {{ $versus($incomeChange) }}</p>
                <p><span class="font-semibold text-slate-800">Expense</span> {{ $versus($expenseChange) }}</p>
                <p><span class="font-semibold text-slate-800">Kept</span> {{ $kept === null ? 'No income logged' : $kept . '% of income' }}</p>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('money.reports.monthly', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-secondary" aria-label="Previous month"><i class="fas fa-chevron-left"></i></a>
            <form method="GET">
                <input type="month" name="month" aria-label="Month shown" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()" class="field w-auto font-semibold">
            </form>
            <a href="{{ route('money.reports.monthly', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-secondary" aria-label="Next month"><i class="fas fa-chevron-right"></i></a>
            <a href="{{ route('money.reports.yearly', ['year' => $month->year]) }}" class="btn btn-secondary">Yearly</a>
            <a href="{{ route('money.reports.monthly.print', ['month' => $month->format('Y-m')]) }}" target="_blank" rel="noopener" class="btn btn-primary"><i class="fas fa-print"></i>Print</a>
            <a href="{{ route('money.reports.export', ['from' => $month->toDateString(), 'to' => $month->copy()->endOfMonth()->toDateString()]) }}" class="btn btn-secondary"><i class="fas fa-file-csv"></i>Export</a>
        </x-slot:actions>
    </x-money.hero>

    <x-money.card :title="__('terms.debt')" subtitle="আয় বা খরচে ধরা হয় না" :padded="false">
        <dl class="stat-grid bg-gray-100">
            @foreach (['lend' => 'lent', 'collect' => 'collected', 'borrow' => 'borrowed', 'repay' => 'repaid'] as $term => $key)
                <div class="bg-white px-4 py-3"><dt class="text-sm text-slate-600">{{ __('terms.'.$term) }}</dt><dd class="figure text-lg font-bold text-slate-900">{{ taka($summary[$key]) }}</dd></div>
            @endforeach
        </dl>
    </x-money.card>

    {{-- Every day fits the width, so nothing scrolls inside the page. The
         figures themselves are in the list underneath. --}}
    <x-money.card title="দিন ধরে" :subtitle="$month->format('F') . ' মাসের আয় আর খরচ'" class="mt-4">
        <div class="flex h-32 items-end gap-px" aria-hidden="true">
            @foreach ($daily as $entry)
                <div class="flex h-full min-w-0 flex-1 items-end justify-center">
                    <div class="w-1/2 bg-emerald-600" style="height: {{ $entry['income'] > 0 ? max(2, $entry['income'] / $dailyMax * 100) : 0 }}%"></div>
                    <div class="w-1/2 bg-rose-600" style="height: {{ $entry['expense'] > 0 ? max(2, $entry['expense'] / $dailyMax * 100) : 0 }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-1 flex justify-between text-xs text-slate-500" aria-hidden="true"><span>1</span><span>{{ (int) ceil($daily->count() / 2) }}</span><span>{{ $daily->count() }}</span></div>
        <p class="mt-2 flex gap-4 text-sm text-slate-600">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-600"></span>{{ __('terms.income') }}</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-rose-600"></span>{{ __('terms.expense') }}</span>
        </p>
        @php $busy = $daily->filter(fn ($d) => $d['income'] > 0 || $d['expense'] > 0); @endphp
        <details class="mt-3 border-t border-gray-100 pt-2">
            <summary class="flex min-h-11 cursor-pointer items-center text-sm font-semibold text-brand-700">প্রতিদিনের অঙ্ক দেখুন ({{ $busy->count() }} দিন)</summary>
            <ul class="divide-y divide-gray-100">
                @forelse ($busy as $entry)
                    <li>
                        <a href="{{ route('money.day', ['date' => $entry['date']]) }}" class="flex min-h-11 flex-wrap items-center justify-between gap-x-3 py-1 text-sm hover:bg-gray-50">
                            <span class="font-medium text-slate-800">{{ $entry['label'] }}</span>
                            <span class="flex flex-wrap gap-x-3">
                                @if ($entry['income'] > 0)<x-money.amount :value="$entry['income']" sign="in" />@endif
                                @if ($entry['expense'] > 0)<x-money.amount :value="$entry['expense']" sign="out" />@endif
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="py-2 text-sm text-slate-500">এই মাসে কোনো আয় বা খরচ নেই।</li>
                @endforelse
            </ul>
        </details>
    </x-money.card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        <x-money.card title="Expenses by category">
            @forelse ($expenseByCategory as $row)
                <div class="mb-3 last:mb-0">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-gray-700 min-w-0 break-words pr-2">{{ $row->name }}</span>
                        <span class="text-gray-600 whitespace-nowrap">
                            {{ taka($row->total) }}
                            <span class="text-gray-500">
                                ({{ $summary['expense'] > 0 ? round($row->total / $summary['expense'] * 100) : 0 }}%)
                            </span>
                        </span>
                    </div>
                    <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                        <div class="h-full rounded-full"
                            style="width: {{ max(2, $row->total / $expenseMax * 100) }}%; background: {{ $row->color ?: '#e11d48' }}"></div>
                    </div>
                </div>
            @empty
                <x-money.empty icon="fa-chart-pie" title="No expenses this month" />
            @endforelse
        </x-money.card>

        <x-money.card title="Income by source">
            @forelse ($incomeByCategory as $row)
                <div class="mb-3 last:mb-0">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-gray-700 min-w-0 break-words pr-2">{{ $row->name }}</span>
                        <span class="text-gray-600 whitespace-nowrap">
                            {{ taka($row->total) }}
                            <span class="text-gray-500">
                                ({{ $summary['income'] > 0 ? round($row->total / $summary['income'] * 100) : 0 }}%)
                            </span>
                        </span>
                    </div>
                    <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                        <div class="h-full rounded-full"
                            style="width: {{ max(2, $row->total / $incomeMax * 100) }}%; background: {{ $row->color ?: '#16a34a' }}"></div>
                    </div>
                </div>
            @empty
                <x-money.empty icon="fa-chart-pie" title="No income this month" />
            @endforelse
        </x-money.card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        <x-money.card title="Movement by account" subtitle="{{ $month->format('F Y') }}" :padded="false">
            <div class="overflow-x-auto">
                <table class="fold-table w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="text-left font-semibold px-3 py-2.5 sm:px-5">Account</th>
                            <th class="text-right font-semibold px-3 py-2.5 whitespace-nowrap">In</th>
                            <th class="text-right font-semibold px-3 py-2.5 whitespace-nowrap">Out</th>
                            <th class="text-right font-semibold px-3 py-2.5 sm:px-5 whitespace-nowrap">Balance now</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($accountMovement as $account)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-3 py-2.5 sm:px-5">
                                    <a href="{{ route('money.accounts.ledger', $account) }}"
                                        class="font-semibold text-gray-800 hover:text-brand-700 hover:underline">{{ $account->name }}</a>
                                </td>
                                <td data-label="এসেছে" class="px-3 py-2.5 text-right text-emerald-700 whitespace-nowrap">{{ taka($account->moved_in) }}</td>
                                <td data-label="গেছে" class="px-3 py-2.5 text-right text-rose-700 whitespace-nowrap">{{ taka($account->moved_out) }}</td>
                                <td data-label="এখন" class="px-3 py-2.5 sm:px-5 text-right font-bold text-gray-900 whitespace-nowrap">{{ taka($account->current_balance) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-6 text-center text-xs text-gray-500">No accounts to report on.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-money.card>

        <x-money.card title="Last 12 months">
            <div class="overflow-x-auto">
                <div class="flex h-40 items-end justify-between gap-1">
                    @foreach ($trend as $entry)
                        <div class="flex-1 flex flex-col items-center gap-1 min-w-0">
                            <div class="w-full flex items-end justify-center gap-0.5 h-36">
                                <div class="w-1/2 bg-emerald-500 rounded-t"
                                    style="height: {{ max(2, $entry['income'] / $trendMax * 100) }}%"
                                    title="{{ $entry['label'] }} in {{ taka($entry['income']) }}"></div>
                                <div class="w-1/2 bg-rose-400 rounded-t"
                                    style="height: {{ max(2, $entry['expense'] / $trendMax * 100) }}%"
                                    title="{{ $entry['label'] }} out {{ taka($entry['expense']) }}"></div>
                            </div>
                            <span class="w-full text-center text-[10px] text-gray-600">{{ \Illuminate\Support\Str::before($entry['label'], ' ') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-money.card>
    </div>
@endsection
