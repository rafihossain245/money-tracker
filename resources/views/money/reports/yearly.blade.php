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
        $button = 'btn btn-secondary';
    @endphp

    <x-money.hero :title="(string) $year" :subtitle="$summary['entries'] . ' entries · বছরের report'" icon="fa-calendar" color="brand"
        :stats="[
            [__('terms.income'), taka($summary['income']), 'in'],
            [__('terms.expense'), taka($summary['expense']), 'out'],
            [$summary['net'] >= 0 ? __('terms.net') : __('terms.net_short'), taka($summary['net']), $summary['net'] >= 0 ? 'plain' : 'out'],
            [__('terms.charges'), taka($summary['fees'] + $summary['vat']), 'plain'],
        ]">
        <x-slot:meta>
            <div class="flex flex-wrap gap-x-4 text-sm text-slate-600">
                <p><span class="font-semibold text-slate-800">Income</span> {{ $versus($summary['income'], $previous['income']) }}</p>
                <p><span class="font-semibold text-slate-800">Expense</span> {{ $versus($summary['expense'], $previous['expense']) }}</p>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('money.reports.yearly', ['year' => $year - 1]) }}" class="{{ $button }}" aria-label="Previous year"><i class="fas fa-chevron-left"></i></a>
            <a href="{{ route('money.reports.yearly', ['year' => $year + 1]) }}" class="{{ $button }}" aria-label="Next year"><i class="fas fa-chevron-right"></i></a>
            <a href="{{ route('money.reports.monthly') }}" class="{{ $button }}">Monthly</a>
            <a href="{{ route('money.reports.yearly.print', ['year' => $year]) }}" target="_blank" rel="noopener" class="btn btn-primary"><i class="fas fa-print"></i>Print</a>
        </x-slot:actions>
    </x-money.hero>

    <x-money.card title="মাস ধরে" subtitle="মাসে চাপলে সেই মাসের report" :padded="false">
        <div class="overflow-x-auto">
            <table class="fold-table w-full text-sm">
                <thead class="bg-gray-100 text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 text-left font-semibold sm:px-5">Month</th>
                        <th class="hidden w-1/3 px-3 py-2.5 md:table-cell"><span class="sr-only">Income against expense</span></th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('terms.income') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('terms.expense') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('terms.charges') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold sm:px-5">অবশিষ্ট</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($months as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-3 py-2.5 sm:px-5">
                                <a href="{{ route('money.reports.monthly', ['month' => $row['month']]) }}" class="font-semibold text-slate-900 hover:text-brand-700 hover:underline">{{ $row['label'] }}</a>
                            </td>
                            <td class="fold-skip hidden px-3 py-2.5 md:table-cell" aria-hidden="true">
                                <div class="h-1.5 rounded-full bg-emerald-500" style="width: {{ $row['income'] / $max * 100 }}%"></div>
                                <div class="mt-1 h-1.5 rounded-full bg-rose-400" style="width: {{ $row['expense'] / $max * 100 }}%"></div>
                            </td>
                            <td data-label="{{ __('terms.income') }}" class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-emerald-700">{{ taka($row['income']) }}</td>
                            <td data-label="{{ __('terms.expense') }}" class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-rose-700">{{ taka($row['expense']) }}</td>
                            <td data-label="{{ __('terms.charges') }}" class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-slate-600">{{ taka($row['charges']) }}</td>
                            <td data-label="অবশিষ্ট" class="whitespace-nowrap px-3 py-2.5 text-right font-bold tabular-nums sm:px-5 {{ $row['net'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ taka($row['net']) }}</td>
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
