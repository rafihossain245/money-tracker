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

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-2">
            <a href="{{ route('money.reports.monthly', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Previous month"
                class="w-9 h-9 rounded-lg border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 flex items-center justify-center">
                <i class="fas fa-chevron-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold text-gray-900">{{ $month->format('F Y') }}</h1>
                <p class="text-sm text-gray-500">{{ $summary['entries'] }} entries recorded</p>
            </div>
            <a href="{{ route('money.reports.monthly', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Next month"
                class="w-9 h-9 rounded-lg border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 flex items-center justify-center">
                <i class="fas fa-chevron-right text-xs"></i>
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET">
                <input type="month" name="month" aria-label="Month shown" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none">
            </form>
            <a href="{{ route('money.reports.monthly.print', ['month' => $month->format('Y-m')]) }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <i class="fas fa-print"></i>Print
            </a>
            <a href="{{ route('money.reports.export', ['from' => $month->toDateString(), 'to' => $month->copy()->endOfMonth()->toDateString()]) }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <i class="fas fa-file-csv"></i>Export
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-money.stat label="Income" :value="taka($summary['income'])" icon="fa-arrow-down" tone="emerald"
            :sub="$incomeChange ? ($incomeChange['up'] ? '▲' : '▼') . ' ' . $incomeChange['pct'] . '% vs last month' : 'No comparison'" />
        <x-money.stat label="Expense" :value="taka($summary['expense'])" icon="fa-arrow-up" tone="rose"
            :sub="$expenseChange ? ($expenseChange['up'] ? '▲' : '▼') . ' ' . $expenseChange['pct'] . '% vs last month' : 'No comparison'" />
        <x-money.stat label="Saved" :value="taka($summary['net'])" icon="fa-piggy-bank"
            :tone="$summary['net'] >= 0 ? 'emerald' : 'rose'"
            :sub="$summary['income'] > 0 ? round($summary['net'] / $summary['income'] * 100) . '% of income kept' : 'No income logged'" />
        <x-money.stat label="Charges + VAT" :value="taka($summary['fees'] + $summary['vat'])" icon="fa-receipt" tone="amber"
            :sub="'Charges ' . taka($summary['fees']) . ' · VAT ' . taka($summary['vat'])" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mt-4">
        <x-money.stat label="Lent out" :value="taka($summary['lent'])" icon="fa-hand-holding-dollar" tone="amber" />
        <x-money.stat label="Collected back" :value="taka($summary['collected'])" icon="fa-arrow-rotate-left" tone="cyan" />
        <x-money.stat label="Borrowed" :value="taka($summary['borrowed'])" icon="fa-hand-holding-heart" tone="indigo" />
        <x-money.stat label="Debt repaid" :value="taka($summary['repaid'])" icon="fa-rotate-right" tone="slate" />
    </div>

    {{-- Day-by-day bars for the month --}}
    <x-money.card title="Day by day" subtitle="Income against expense, {{ $month->format('F') }}" class="mt-4">
        <div class="overflow-x-auto">
            <div class="flex items-end gap-1 h-40 min-w-[600px]">
                @foreach ($daily as $entry)
                    <div class="flex-1 flex flex-col items-center gap-1 group">
                        <div class="w-full flex items-end justify-center gap-0.5 h-32">
                            <div class="w-1/2 bg-emerald-500 rounded-t group-hover:bg-emerald-600"
                                style="height: {{ $entry['income'] > 0 ? max(2, $entry['income'] / $dailyMax * 100) : 0 }}%"
                                title="{{ $entry['label'] }} · in {{ taka($entry['income']) }}"></div>
                            <div class="w-1/2 bg-rose-400 rounded-t group-hover:bg-rose-500"
                                style="height: {{ $entry['expense'] > 0 ? max(2, $entry['expense'] / $dailyMax * 100) : 0 }}%"
                                title="{{ $entry['label'] }} · out {{ taka($entry['expense']) }}"></div>
                        </div>
                        <a href="{{ route('money.day', ['date' => $entry['date']]) }}"
                            class="text-[9px] text-gray-500 hover:text-emerald-700">{{ \Illuminate\Support\Carbon::parse($entry['date'])->format('j') }}</a>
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
                            <th class="text-left font-semibold px-5 py-2.5">Account</th>
                            <th class="text-right font-semibold px-3 py-2.5 whitespace-nowrap">In</th>
                            <th class="text-right font-semibold px-3 py-2.5 whitespace-nowrap">Out</th>
                            <th class="text-right font-semibold px-5 py-2.5 whitespace-nowrap">Balance now</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($accountMovement as $account)
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-5 py-2.5">
                                    <a href="{{ route('money.accounts.ledger', $account) }}"
                                        class="font-semibold text-gray-800 hover:text-emerald-700 hover:underline">{{ $account->name }}</a>
                                </td>
                                <td class="px-3 py-2.5 text-right text-emerald-700 whitespace-nowrap">{{ taka($account->moved_in) }}</td>
                                <td class="px-3 py-2.5 text-right text-rose-600 whitespace-nowrap">{{ taka($account->moved_out) }}</td>
                                <td class="px-5 py-2.5 text-right font-bold text-gray-900 whitespace-nowrap">{{ taka($account->current_balance) }}</td>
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
