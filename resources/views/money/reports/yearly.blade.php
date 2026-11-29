@extends('layout.app')

@section('meta-information')
    <title>Yearly Report — {{ $year }}</title>
@endsection

@section('main-content')
    @php
        $max = max(1, $months->max(fn ($m) => max($m['income'], $m['expense'])));
        $versus = function (float $now, float $before) {
            if ($before <= 0) {
                return 'No comparison';
            }
            $pct = round(($now - $before) / $before * 100);

            return ($pct >= 0 ? '▲ ' : '▼ ') . abs($pct) . '% vs ' . 'last year';
        };
        $button = 'inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20';
    @endphp

    <x-money.hero :title="(string) $year" :subtitle="$summary['entries'] . ' entries · বছরের report'" icon="fa-calendar" color="brand"
        :stats="[
            ['Income', taka($summary['income']), 'in'],
            ['Expense', taka($summary['expense']), 'out'],
            ['Saved', taka($summary['net']), $summary['net'] >= 0 ? 'in' : 'out'],
            ['Charges + VAT', taka($summary['fees'] + $summary['vat']), 'plain'],
        ]">
        <x-slot:meta>
            <div class="border-white/15 text-xs text-slate-300 lg:ml-auto lg:border-l lg:pl-8">
                <p><span class="font-semibold text-slate-400">Income</span> {{ $versus($summary['income'], $previous['income']) }}</p>
                <p><span class="font-semibold text-slate-400">Expense</span> {{ $versus($summary['expense'], $previous['expense']) }}</p>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('money.reports.yearly', ['year' => $year - 1]) }}" class="{{ $button }}" aria-label="Previous year"><i class="fas fa-chevron-left"></i></a>
            <a href="{{ route('money.reports.yearly', ['year' => $year + 1]) }}" class="{{ $button }}" aria-label="Next year"><i class="fas fa-chevron-right"></i></a>
            <a href="{{ route('money.reports.monthly') }}" class="{{ $button }}">Monthly</a>
            <a href="{{ route('money.reports.yearly.print', ['year' => $year]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800"><i class="fas fa-print"></i>Print</a>
        </x-slot:actions>
    </x-money.hero>

    <x-money.card title="Month by month" subtitle="মাসে ক্লিক করলে সেই মাসের report" :padded="false">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100 text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 text-left font-semibold sm:px-5">Month</th>
                        <th class="hidden w-1/3 px-3 py-2.5 md:table-cell"><span class="sr-only">Income against expense</span></th>
                        <th class="px-3 py-2.5 text-right font-semibold">Income</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Expense</th>
                        <th class="hidden px-3 py-2.5 text-right font-semibold sm:table-cell">Charges</th>
                        <th class="px-3 py-2.5 text-right font-semibold sm:px-5">Saved</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($months as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-3 py-2.5 sm:px-5">
                                <a href="{{ route('money.reports.monthly', ['month' => $row['month']]) }}" class="font-semibold text-slate-900 hover:text-brand-700 hover:underline">{{ $row['label'] }}</a>
                            </td>
                            <td class="hidden px-3 py-2.5 md:table-cell" aria-hidden="true">
                                <div class="h-1.5 rounded-full bg-emerald-500" style="width: {{ $row['income'] / $max * 100 }}%"></div>
                                <div class="mt-1 h-1.5 rounded-full bg-rose-400" style="width: {{ $row['expense'] / $max * 100 }}%"></div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-emerald-700">{{ taka($row['income']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-rose-700">{{ taka($row['expense']) }}</td>
                            <td class="hidden whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-slate-600 sm:table-cell">{{ taka($row['charges']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right font-bold tabular-nums sm:px-5 {{ $row['net'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ taka($row['net']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-money.card>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        @foreach (['Expenses by category' => [$expenseByCategory, $summary['expense'], 'No expenses this year'], 'Income by source' => [$incomeByCategory, $summary['income'], 'No income this year']] as $heading => [$rows, $total, $nothing])
            <x-money.card :title="$heading">
                @forelse ($rows as $row)
                    <div class="mb-3 last:mb-0">
                        <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                            <span class="truncate font-semibold text-gray-700">{{ $row->name }}</span>
                            <span class="whitespace-nowrap text-gray-600">{{ taka($row->total) }} ({{ $total > 0 ? round($row->total / $total * 100) : 0 }}%)</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-slate-700" style="width: {{ $total > 0 ? max(2, $row->total / $total * 100) : 0 }}%; @if ($row->color) background: {{ $row->color }} @endif"></div>
                        </div>
                    </div>
                @empty
                    <x-money.empty icon="fa-chart-pie" :title="$nothing" />
                @endforelse
            </x-money.card>
        @endforeach
    </div>
@endsection
