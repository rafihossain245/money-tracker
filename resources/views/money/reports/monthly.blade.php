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
            ['Income', taka($summary['income']), 'in'],
            ['Expense', taka($summary['expense']), 'out'],
            ['Saved', taka($summary['net']), $summary['net'] >= 0 ? 'in' : 'out'],
            ['Charges + VAT', taka($summary['fees'] + $summary['vat']), 'plain'],
        ]">
        <x-slot:meta>
            <div class="border-white/15 text-xs text-slate-300 lg:ml-auto lg:border-l lg:pl-8">
                <p><span class="font-semibold text-slate-400">Income</span> {{ $versus($incomeChange) }}</p>
                <p><span class="font-semibold text-slate-400">Expense</span> {{ $versus($expenseChange) }}</p>
                <p><span class="font-semibold text-slate-400">Kept</span> {{ $kept === null ? 'No income logged' : $kept . '% of income' }}</p>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('money.reports.monthly', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20" aria-label="Previous month"><i class="fas fa-chevron-left"></i></a>
            <form method="GET">
                <input type="month" name="month" aria-label="Month shown" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()" class="rounded-lg border-0 bg-white px-3 py-2 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-brand-400">
            </form>
            <a href="{{ route('money.reports.monthly', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20" aria-label="Next month"><i class="fas fa-chevron-right"></i></a>
            <a href="{{ route('money.reports.yearly', ['year' => $month->year]) }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20">Yearly</a>
            <a href="{{ route('money.reports.monthly.print', ['month' => $month->format('Y-m')]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800"><i class="fas fa-print"></i>Print</a>
            <a href="{{ route('money.reports.export', ['from' => $month->toDateString(), 'to' => $month->copy()->endOfMonth()->toDateString()]) }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20"><i class="fas fa-file-csv"></i>Export</a>
        </x-slot:actions>
    </x-money.hero>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-money.stat label="Lent out" :value="taka($summary['lent'])" icon="fa-hand-holding-dollar" tone="amber" />
        <x-money.stat label="Collected back" :value="taka($summary['collected'])" icon="fa-arrow-rotate-left" tone="cyan" />
        <x-money.stat label="Borrowed" :value="taka($summary['borrowed'])" icon="fa-hand-holding-heart" tone="indigo" />
        <x-money.stat label="Debt repaid" :value="taka($summary['repaid'])" icon="fa-rotate-right" tone="slate" />
    </div>

    {{-- Day-by-day bars for the month --}}
    <x-money.card title="Day by day" subtitle="Income against expense, {{ $month->format('F') }}" class="mt-4">
        <div class="overflow-x-auto">
            <div class="flex h-44 min-w-[600px] items-end gap-1">
                @foreach ($daily as $entry)
                    <div class="flex-1 flex flex-col items-center gap-1 group">
                        <div class="w-full flex items-end justify-center gap-0.5 h-32">
                            <div class="w-1/2 bg-emerald-500 rounded-t group-hover:bg-brand-700"
                                style="height: {{ $entry['income'] > 0 ? max(2, $entry['income'] / $dailyMax * 100) : 0 }}%"
                                title="{{ $entry['label'] }} · in {{ taka($entry['income']) }}"></div>
                            <div class="w-1/2 bg-rose-400 rounded-t group-hover:bg-rose-500"
                                style="height: {{ $entry['expense'] > 0 ? max(2, $entry['expense'] / $dailyMax * 100) : 0 }}%"
                                title="{{ $entry['label'] }} · out {{ taka($entry['expense']) }}"></div>
                        </div>
                        <a href="{{ route('money.day', ['date' => $entry['date']]) }}"
                            class="text-[9px] text-gray-500 hover:text-brand-700">{{ \Illuminate\Support\Carbon::parse($entry['date'])->format('j') }}</a>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="flex items-center justify-center gap-4 mt-3 text-[11px] text-gray-600">
            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>Income</span>
            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-400"></span>Expense</span>
        </div>
    </x-money.card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        <x-money.card title="Expenses by category">
            @forelse ($expenseByCategory as $row)
                <div class="mb-3 last:mb-0">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-gray-700 truncate pr-2">{{ $row->name }}</span>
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
                        <span class="font-semibold text-gray-700 truncate pr-2">{{ $row->name }}</span>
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
                <table class="w-full text-sm">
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
                                <td class="px-3 py-2.5 text-right text-emerald-700 whitespace-nowrap">{{ taka($account->moved_in) }}</td>
                                <td class="px-3 py-2.5 text-right text-rose-600 whitespace-nowrap">{{ taka($account->moved_out) }}</td>
                                <td class="px-3 py-2.5 sm:px-5 text-right font-bold text-gray-900 whitespace-nowrap">{{ taka($account->current_balance) }}</td>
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
                <div class="flex items-end justify-between gap-1.5 h-44 min-w-[420px]">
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
                            <span class="text-[9px] text-gray-500 truncate w-full text-center">{{ $entry['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-money.card>
    </div>
@endsection
