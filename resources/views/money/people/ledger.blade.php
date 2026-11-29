@extends('layout.app')

@section('meta-information')
    <title>{{ $person->name }} — Statement</title>
@endsection

@section('main-content')
    @php
        $period = array_filter(['from' => $from?->toDateString(), 'to' => $to?->toDateString()]);
        $url = fn (array $query = []) => route('money.people.ledger', ['person' => $person] + $query);
        $printUrl = route('money.people.statement', ['person' => $person] + ($period ?: ['all' => 1]));
        // Positive: they owe me. Negative: I owe them.
        $side = fn (float $amount) => abs($amount) < 0.01 ? '' : ($amount > 0 ? 'পাবো' : 'দেবো');
        $money = fn (float $amount) => trim(bd_number(abs($amount), 2) . ' ' . $side($amount));
        // The way money is most likely to move next.
        $nextType = match (true) {
            $balance > 0.001 => 'collect',
            $balance < -0.001 => 'repay',
            default => 'lend',
        };
        $th = 'border-b border-gray-200 px-3 py-3 text-xs font-semibold text-slate-500';
        $action = 'inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold';
    @endphp

    <a href="{{ route('money.people.index') }}" class="mb-1 inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
        <i class="fas fa-arrow-left"></i>সব মানুষ
    </a>

    <x-money.hero :title="$person->name"
        :subtitle="collect([$person->relation, $person->phone])->filter()->implode(' · ')"
        :stats="[
            [abs($balance) < 0.01 ? __('terms.settled') : __($balance > 0 ? 'terms.receivable' : 'terms.payable'), taka(abs($balance), 2), $balance > 0.001 ? 'in' : ($balance < -0.001 ? 'out' : 'plain')],
            ['আমি দিয়েছি', bd_number($in, 2), 'plain'],
            ['আমি নিয়েছি', bd_number($out, 2), 'plain'],
            [$from ? 'আগের ব্যালেন্স' : __('terms.opening'), $money($brought), 'plain'],
        ]">
        <x-slot:actions>
            @foreach (['lend' => 'fa-hand-holding-dollar', 'borrow' => 'fa-hand-holding-heart', 'collect' => 'fa-arrow-rotate-left', 'repay' => 'fa-rotate-right'] as $type => $icon)
                <a href="{{ route('money.transactions.create', ['type' => $type, 'person_id' => $person->id]) }}"
                    class="btn {{ $type === $nextType ? 'btn-primary' : 'btn-secondary' }}"><i class="fas {{ $icon }}"></i>{{ __('terms.'.$type) }}</a>
            @endforeach
            <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="btn btn-quiet"><i class="fas fa-print"></i>Statement</a>
        </x-slot:actions>
    </x-money.hero>

    <div id="ledger" x-data="{ entry: null }" class="surface scroll-mt-20 overflow-hidden">
        @include('money._ledger-toolbar', ['shown' => $visible->total(), 'total' => $rows->count()])

        <div class="relative overflow-x-auto">
            <table class="stack-table w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="{{ $th }} text-left">#</th>
                        <th class="{{ $th }} text-left">তারিখ</th>
                        <th class="{{ $th }} text-left">Reference</th>
                        <th class="{{ $th }} text-left">বিবরণ</th>
                        <th class="{{ $th }} text-left">Account</th>
                        <th class="{{ $th }} text-right">আমি দিয়েছি</th>
                        <th class="{{ $th }} text-right">আমি নিয়েছি</th>
                        <th class="{{ $th }} text-right">পরে ব্যালেন্স</th>
                        <th class="{{ $th }} text-center"><span class="sr-only">বিস্তারিত</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="s-sum bg-brand-50 font-bold text-slate-900">
                        <td class="s-head px-3 py-3" colspan="5"><i class="fas fa-flag-checkered mr-1.5"></i>{{ __('terms.closing') }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums" data-label="দিয়েছি">{{ bd_number($in, 2) }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums" data-label="নিয়েছি">{{ bd_number($out, 2) }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums" data-label="Balance">{{ $money($closing) }}</td>
                        <td></td>
                    </tr>

                    @forelse ($visible as $i => $row)
                        @php
                            $txn = $row['txn'];
                            $card = \App\Support\EntryCard::for($txn, url()->full());
                        @endphp
                        <tr class="cursor-pointer align-top hover:bg-gray-50" x-on:click="if (! $event.target.closest('a, button')) entry = @js($card)">
                            <td class="s-skip px-3 py-3 text-slate-500">{{ $visible->firstItem() + $i }}</td>
                            <td class="s-date whitespace-nowrap px-3 py-3 text-slate-700">{{ $txn->txn_date->format('d M Y') }}</td>
                            <td class="s-skip px-3 py-3">
                                @if ($txn->reference)
                                    <span class="rounded border border-gray-200 bg-gray-100 px-2 py-0.5 font-mono text-xs text-slate-700">{{ $txn->reference }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="s-main min-w-56 px-3 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-900">{{ $txn->title }}</span>
                                    <x-money.type-badge :type="$txn->type" :label="$txn->shortTypeLabel()" />
                                </div>
                                @if ($txn->due_date)<div class="mt-0.5 text-xs text-amber-800">ফেরতের তারিখ {{ $txn->due_date->format('d M Y') }}</div>@endif
                                @if ($txn->note)<div class="mt-0.5 text-xs text-slate-500">{{ $txn->note }}</div>@endif
                            </td>
                            <td class="s-who px-3 py-3 font-medium text-slate-800">{{ $txn->account?->name ?? '—' }}</td>
                            <td class="{{ $row['delta'] > 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] > 0 ? 'text-rose-700' : 'text-slate-300' }}">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '—' }}</td>
                            <td class="{{ $row['delta'] < 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] < 0 ? 'text-emerald-700' : 'text-slate-300' }}">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '—' }}</td>
                            <td class="s-balance whitespace-nowrap px-3 py-3 text-right font-bold tabular-nums text-slate-900">{{ $money($row['balance']) }}</td>
                            <td class="s-act px-3 py-2 text-center">
                                <a href="{{ $card['edit'] }}" x-on:click.prevent="entry = @js($card)"
                                    aria-label="Edit {{ $txn->title }}" title="Details and edit"
                                    class="icon-btn"><i class="fas fa-chevron-right text-xs"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="s-wide px-3 py-10 text-center text-sm text-slate-500">
                                {{ $q !== '' ? 'Nothing matches that search.' : 'Nothing recorded in this period.' }}
                            </td>
                        </tr>
                    @endforelse

                    @unless ($visible->hasMorePages())
                    <tr class="s-sum bg-slate-50 text-slate-600">
                        <td class="s-skip px-3 py-3">—</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ $from?->format('d M Y') ?? 'B/F' }}</td>
                        <td class="px-3 py-3" colspan="5">{{ $from ? 'আগের ব্যালেন্স' : __('terms.opening') }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right font-bold tabular-nums">{{ $money($brought) }}</td>
                        <td></td>
                    </tr>
                    @endunless
                </tbody>
            </table>
        </div>

        @include('money._ledger-pages')
        @include('money._entry-workspace')
    </div>
@endsection
