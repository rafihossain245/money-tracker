@extends('layout.app')

@section('meta-information')
    <title>Accounts</title>
@endsection

@section('main-content')
    @php
        $period = array_filter(['from' => $from?->toDateString(), 'to' => $to?->toDateString()]);
        $url = fn (array $query = []) => route('money.accounts.index', $query);
        // The print page takes both ends of a range.
        $printUrl = route('money.transactions.print', $from || $to
            ? ['period' => 'custom', 'from' => ($from ?? $to)->toDateString(), 'to' => ($to ?? now())->toDateString()]
            : ['period' => 'all_time']);

        $day = now()->startOfDay();
        $presets = [
            'Today' => [$day, $day],
            'Yesterday' => [$day->copy()->subDay(), $day->copy()->subDay()],
            'This week' => [$day->copy()->startOfWeek(\Carbon\CarbonInterface::SUNDAY), $day->copy()->endOfWeek(\Carbon\CarbonInterface::SATURDAY)],
            'Last 14 days' => [$day->copy()->subDays(13), null],
            'This month' => [$day->copy()->startOfMonth(), $day->copy()->endOfMonth()],
            'All' => [null, null],
        ];
        $showing = match (true) {
            ! $from && ! $to => 'All time',
            $from?->isSameDay($day->copy()->subDays(13)) && ! $to => 'Last 14 days',
            default => ($from?->format('d M Y') ?? 'Beginning') . ' – ' . ($to?->format('d M Y') ?? 'today'),
        };
        $net = $in - $out;
        $th = 'border-b border-gray-200 px-3 py-3 text-xs font-semibold text-slate-500';
    @endphp

    @include('money.accounts._strip', ['selected' => null])

    <div class="section-head">
        <h2>সব account-এর লেনদেন</h2>
        <a href="{{ route('money.transactions.create') }}" x-data x-on:click.prevent="$dispatch('open-entry', 'expense')" class="section-link"><i class="fas fa-plus mr-1"></i>নতুন</a>
    </div>

    <details class="surface mb-3 overflow-hidden">
        <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-2 px-4 py-2 text-sm text-slate-700">
            <span class="font-semibold">{{ $showing }} · {{ $rows->count() }} টা</span>
            <span class="figure">{{ ($net >= 0 ? '+' : '') . taka($net, 2) }} <i class="fas fa-chevron-down ml-1 text-xs"></i></span>
        </summary>
        <dl class="stat-grid border-t border-gray-100 bg-gray-100">
            @foreach ([
                [__('terms.cash_in'), taka($in, 2), 'text-emerald-700'],
                [__('terms.cash_out'), taka($out, 2), 'text-rose-700'],
                [__('terms.closing').' (সব account)', taka($closing, 2), 'text-slate-900'],
                ['আজ এসেছে', taka($today['in'], 2), 'text-emerald-700'],
                ['আজ গেছে', taka($today['out'], 2), 'text-rose-700'],
            ] as [$name, $value, $tone])
                <div class="bg-white px-4 py-3"><dt class="text-sm text-slate-600">{{ $name }}</dt><dd class="figure text-base font-bold {{ $tone }}">{{ $value }}</dd></div>
            @endforeach
        </dl>
        <p class="px-4 py-2 text-xs text-slate-500">এই ব্যালেন্সে হিসাবের বাইরের আর বন্ধ account-ও আছে, তাই ব্যবহারযোগ্য টাকার চেয়ে আলাদা হতে পারে।</p>
    </details>

    <div id="ledger" x-data="{ entry: null }" class="surface scroll-mt-20 overflow-hidden">
        @include('money._ledger-toolbar', ['shown' => $visible->total(), 'total' => $rows->count(), 'presets' => $presets, 'allQuery' => ['all' => 1]])

        <div class="relative overflow-x-auto">
            <table class="stack-table w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="{{ $th }} text-left">তারিখ</th>
                        <th class="{{ $th }} text-left">Account</th>
                        <th class="{{ $th }} text-left">বিবরণ</th>
                        <th class="{{ $th }} text-left">কার সাথে</th>
                        <th class="{{ $th }} text-right">{{ __('terms.cash_in') }}</th>
                        <th class="{{ $th }} text-right">{{ __('terms.cash_out') }}</th>
                        <th class="{{ $th }} text-right">সব মিলিয়ে ব্যালেন্স</th>
                        <th class="{{ $th }} text-center"><span class="sr-only">বিস্তারিত</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($visible as $row)
                        @php
                            $txn = $row['txn'];
                            $card = \App\Support\EntryCard::for($txn, url()->full());
                            $detail = collect([
                                $txn->category?->fullName(),
                                $txn->isTransfer() ? taka($txn->amount, 2) . ' moved' : null,
                                (float) $txn->fee > 0 ? 'charge ' . taka($txn->fee, 2) : null,
                                (float) $txn->vat > 0 ? 'VAT ' . taka($txn->vat, 2) : null,
                                $txn->note,
                            ])->filter()->implode(' · ');
                            $beneficiary = $txn->person?->name ?? ($txn->isTransfer() ? $txn->toAccount?->name : null);
                        @endphp
                        <tr class="cursor-pointer align-top hover:bg-gray-50" x-on:click="if (! $event.target.closest('a, button')) entry = @js($card)">
                            <td class="s-date whitespace-nowrap px-3 py-3 text-slate-700">{{ $txn->txn_date->format('d M Y') }}</td>
                            <td class="s-who min-w-52 px-3 py-3">
                                @foreach ($row['sides'] as $side)
                                    <div class="{{ $loop->first ? '' : 'mt-2' }}">
                                        <a href="{{ route('money.accounts.ledger', $side['account']) }}" class="font-semibold text-slate-900 hover:text-brand-700 hover:underline">{{ $side['account']->name }}</a>
                                        @php $came = $side['after'] >= $side['before']; @endphp
                                        <span class="ml-1 rounded-full px-1.5 py-0.5 text-[11px] font-semibold {{ $came ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800' }}">{{ $came ? 'In' : 'Out' }}</span>
                                        <div class="text-xs tabular-nums text-slate-500">Opening {{ bd_number($side['before'], 2) }} · Closing {{ bd_number($side['after'], 2) }}</div>
                                    </div>
                                @endforeach
                            </td>
                            <td class="s-main min-w-56 px-3 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-900">{{ $txn->title }}</span>
                                    <x-money.type-badge :type="$txn->type" :label="$txn->shortTypeLabel()" />
                                </div>
                                @if ($detail)<div class="mt-0.5 text-xs text-slate-500">{{ $detail }}</div>@endif
                                @if ($txn->reference)<div class="mt-0.5 font-mono text-xs text-slate-500">{{ $txn->reference }}</div>@endif
                            </td>
                            <td class="s-skip px-3 py-3 font-medium text-slate-800">{{ $beneficiary ?? '—' }}</td>
                            <td class="{{ $row['delta'] > 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] > 0 ? 'text-emerald-700' : 'text-slate-300' }}">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '—' }}</td>
                            <td class="{{ $row['delta'] < 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] < 0 ? 'text-rose-700' : 'text-slate-300' }}">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '—' }}</td>
                            <td class="s-balance whitespace-nowrap px-3 py-3 text-right font-bold tabular-nums text-slate-900">{{ bd_number($row['balance'], 2) }}</td>
                            <td class="s-act px-3 py-2 text-center">
                                <a href="{{ $card['edit'] }}" x-on:click.prevent="entry = @js($card)"
                                    aria-label="Edit {{ $txn->title }}" title="Details and edit"
                                    class="icon-btn"><i class="fas fa-chevron-right text-xs"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="s-wide px-3 py-10 text-center text-sm text-slate-500">
                                {{ $q !== '' ? 'Nothing matches that search.' : 'No transactions in this period.' }}
                                <a href="{{ route('money.accounts.index', ['all' => 1]) }}" class="font-semibold text-brand-700 underline">Show all time</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('money._ledger-pages')
        @include('money._entry-workspace')
    </div>

    @include('money._entry-modal', ['entryTitle' => 'Money Tracker', 'entryReturnTo' => route('money.accounts.index')])
@endsection
