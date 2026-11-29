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
        $side = fn (float $amount) => abs($amount) < 0.01 ? '' : ($amount > 0 ? 'পাবো' : 'দিবো');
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

    <a href="{{ route('money.people.index') }}" class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
        <i class="fas fa-arrow-left"></i>All people
    </a>

    <x-money.hero :title="$person->name" icon="fa-user"
        :subtitle="collect([$person->relation, $person->phone])->filter()->implode(' · ')"
        :stats="[
            ['Given today', taka($today['in'], 2), 'accent'],
            ['Taken today', taka($today['out'], 2), 'plain'],
            ['Entries', $rows->count(), 'plain'],
            [$from ? 'Brought forward' : 'Opening balance', $money($brought), 'plain'],
            ['আমি দিয়েছি', bd_number($in, 2), 'accent'],
            ['আমি নিয়েছি', bd_number($out, 2), 'plain'],
            ['Closing balance', $money($closing), 'accent'],
        ]">
        <x-slot:meta>
            <div class="border-white/15 lg:border-l lg:pl-8">
                <p class="text-xs font-semibold text-slate-400">Current position</p>
                <p class="text-2xl font-bold tabular-nums">
                    {{ abs($balance) < 0.01 ? 'Settled' : 'আমি ' . $side($balance) . ' ' . taka(abs($balance), 2) }}
                </p>
            </div>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('money.transactions.create', ['type' => $nextType, 'person_id' => $person->id]) }}"
                class="{{ $action }} bg-brand-700 text-white hover:bg-brand-800"><i class="fas fa-plus"></i>Record payment</a>
            <a href="{{ $printUrl }}" target="_blank" rel="noopener"
                class="{{ $action }} bg-white text-slate-900 hover:bg-gray-100"><i class="fas fa-print"></i>Statement</a>
        </x-slot:actions>
    </x-money.hero>

    <div id="ledger" x-data="{ entry: null }" class="scroll-mt-20 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        @include('money._ledger-toolbar', ['shown' => $visible->total(), 'total' => $rows->count()])

        <div class="overflow-x-auto">
            <table class="stack-table w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="{{ $th }} text-left">#</th>
                        <th class="{{ $th }} text-left">Date</th>
                        <th class="{{ $th }} text-left">Reference</th>
                        <th class="{{ $th }} text-left">Description / Note</th>
                        <th class="{{ $th }} text-left">Account</th>
                        <th class="{{ $th }} text-right">আমি দিয়েছি</th>
                        <th class="{{ $th }} text-right">আমি নিয়েছি</th>
                        <th class="{{ $th }} text-right">Balance</th>
                        <th class="{{ $th }} text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="s-sum bg-brand-50 font-bold text-slate-900">
                        <td class="s-head px-3 py-3" colspan="5"><i class="fas fa-flag-checkered mr-1.5"></i>Closing balance</td>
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
                        <tr class="align-top hover:bg-gray-50">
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
                            <td class="{{ $row['delta'] > 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] > 0 ? 'text-brand-700' : 'text-slate-300' }}">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '—' }}</td>
                            <td class="{{ $row['delta'] < 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] < 0 ? 'text-indigo-700' : 'text-slate-300' }}">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '—' }}</td>
                            <td class="s-balance whitespace-nowrap px-3 py-3 text-right font-bold tabular-nums text-slate-900">{{ $money($row['balance']) }}</td>
                            <td class="s-act px-3 py-2 text-center">
                                <a href="{{ $card['edit'] }}" x-on:click.prevent="entry = @js($card)"
                                    aria-label="Edit {{ $txn->title }}" title="Details and edit"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-slate-600 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700"><i class="fas fa-pen text-xs"></i></a>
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
                        <td class="px-3 py-3" colspan="5">{{ $from ? 'Balance brought forward' : 'Opening balance' }}</td>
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
