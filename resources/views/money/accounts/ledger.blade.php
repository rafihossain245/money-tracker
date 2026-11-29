@extends('layout.app')

@section('meta-information')
    <title>{{ $account->name }} — Statement</title>
@endsection

@section('main-content')
    @php
        $period = array_filter(['from' => $from?->toDateString(), 'to' => $to?->toDateString()]);
        $url = fn (array $query = []) => route('money.accounts.ledger', ['account' => $account] + $query);
        $printUrl = route('money.accounts.statement', ['account' => $account] + ($period ?: ['all' => 1]));
        $latest = $rows->last();
        $th = 'border-b border-gray-200 px-3 py-3 text-xs font-semibold text-slate-500';
        $action = 'inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold';
    @endphp

    @include('money.accounts._strip', ['selected' => $account->id])

    <div x-data="{ milan: {{ $errors->has('actual') ? 'true' : 'false' }} }">
        <x-money.hero :title="$account->name" :icon="$account->displayIcon()" :color="$account->displayColor()"
            :subtitle="collect([$account->typeLabel(), $account->account_number])->filter()->implode(' · ')"
            :stats="[
                ['Received today', taka($today['in'], 2), 'in'],
                ['Paid today', taka($today['out'], 2), 'out'],
                ['Entries', $rows->count(), 'plain'],
                [$from ? 'Brought forward' : 'Opening balance', taka($brought, 2), 'plain'],
                ['Money in', taka($in, 2), 'in'],
                ['Money out', taka($out, 2), 'out'],
                ['Closing balance', taka($closing, 2), 'accent'],
            ]">
            <x-slot:meta>
                <div class="border-white/15 lg:border-l lg:pl-8">
                    <p class="text-xs font-semibold text-slate-400">Current balance</p>
                    <p class="text-2xl font-bold tabular-nums">{{ taka($account->current_balance, 2) }}</p>
                </div>
                @if ($latest)
                    <div class="min-w-0 border-white/15 lg:border-l lg:pl-8">
                        <p class="text-xs font-semibold text-slate-400">Latest transaction</p>
                        <p class="text-lg font-bold tabular-nums {{ $latest['delta'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">
                            {{ $latest['delta'] >= 0 ? '+' : '−' }}{{ taka(abs($latest['delta']), 2) }}
                        </p>
                        <p class="max-w-52 truncate text-xs text-slate-300">{{ $latest['txn']->title }} · {{ $latest['txn']->txn_date->format('d M') }}</p>
                    </div>
                @endif
            </x-slot:meta>

            <x-slot:actions>
                @if ($account->is_active)
                    @php $entry = ['account_id' => $account->id, 'return_account_id' => $account->id]; @endphp
                    <a href="{{ route('money.transactions.create', ['type' => 'income'] + $entry) }}" x-on:click.prevent="$dispatch('open-entry', 'income')"
                        class="{{ $action }} bg-emerald-100 text-emerald-900 hover:bg-emerald-200"><i class="fas fa-plus"></i>Deposit</a>
                    <a href="{{ route('money.transactions.create', ['type' => 'expense'] + $entry) }}" x-on:click.prevent="$dispatch('open-entry', 'expense')"
                        class="{{ $action }} bg-rose-100 text-rose-900 hover:bg-rose-200"><i class="fas fa-minus"></i>Withdraw</a>
                    <button type="button" @click="milan = !milan" :aria-expanded="milan"
                        class="{{ $action }} bg-white/10 text-white ring-1 ring-white/20 hover:bg-white/20"><i class="fas fa-scale-balanced"></i>Balance মিলান</button>
                @endif
                <a href="{{ $printUrl }}" target="_blank" rel="noopener"
                    class="{{ $action }} bg-white text-slate-900 hover:bg-gray-100"><i class="fas fa-print"></i>Print</a>
            </x-slot:actions>
        </x-money.hero>

        @if ($account->is_active)
            <form x-show="milan" x-cloak method="POST" action="{{ route('money.accounts.reconcile', $account) }}"
                onsubmit="this.querySelector('button').disabled = true"
                class="mb-4 flex flex-wrap items-end gap-2 rounded-xl border border-brand-200 bg-brand-50 p-4">
                @csrf
                <div>
                    <label for="actual" class="mb-1 block text-xs font-semibold text-slate-700">আজ আসলে কত আছে?</label>
                    <input id="actual" type="number" step="0.01" name="actual" required class="w-48 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Adjust</button>
                <p class="w-full text-xs text-slate-600">পার্থক্যটা "Balance Adjustment" নামে income বা expense হিসেবে যোগ হবে।</p>
                @error('actual')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
            </form>
        @endif
    </div>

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
                        <th class="{{ $th }} text-left">Party</th>
                        <th class="{{ $th }} text-right">Debit (in)</th>
                        <th class="{{ $th }} text-right">Credit (out)</th>
                        <th class="{{ $th }} text-right">Balance</th>
                        <th class="{{ $th }} text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="s-sum bg-brand-50 font-bold text-slate-900">
                        <td class="s-head px-3 py-3" colspan="5"><i class="fas fa-flag-checkered mr-1.5"></i>Closing balance</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-emerald-700" data-label="In">{{ bd_number($in, 2) }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-rose-700" data-label="Out">{{ bd_number($out, 2) }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums" data-label="Balance">{{ bd_number($closing, 2) }}</td>
                        <td></td>
                    </tr>

                    @forelse ($visible as $i => $row)
                        @php
                            $txn = $row['txn'];
                            // Charges belong to the side the money left from.
                            $source = (int) $txn->account_id === $account->id;
                            $party = $txn->person?->name
                                ?? ($txn->isTransfer() ? ($source ? $txn->toAccount?->name : $txn->account?->name) : null);
                            $detail = collect([
                                $txn->category?->fullName(),
                                $source && (float) $txn->fee > 0 ? 'charge ' . taka($txn->fee, 2) : null,
                                $source && (float) $txn->vat > 0 ? 'VAT ' . taka($txn->vat, 2) : null,
                                $txn->note,
                            ])->filter()->implode(' · ');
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
                                @if ($detail)<div class="mt-0.5 text-xs text-slate-500">{{ $detail }}</div>@endif
                            </td>
                            <td class="{{ $party ? 's-who' : 's-skip' }} px-3 py-3 font-medium text-slate-800">{{ $party ?? '—' }}</td>
                            <td class="{{ $row['delta'] > 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] > 0 ? 'text-emerald-700' : 'text-slate-300' }}">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '—' }}</td>
                            <td class="{{ $row['delta'] < 0 ? 's-amount' : 's-skip' }} whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $row['delta'] < 0 ? 'text-rose-700' : 'text-slate-300' }}">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '—' }}</td>
                            <td class="s-balance whitespace-nowrap px-3 py-3 text-right font-bold tabular-nums {{ $row['balance'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ bd_number($row['balance'], 2) }}</td>
                            <td class="s-act px-3 py-2 text-center">
                                {{-- Without JavaScript the pencil still opens the edit page. --}}
                                <a href="{{ $card['edit'] }}" x-on:click.prevent="entry = @js($card)"
                                    aria-label="Edit {{ $txn->title }}" title="Details and edit"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 text-slate-600 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700"><i class="fas fa-pen text-xs"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="s-wide px-3 py-10 text-center text-sm text-slate-500">
                                {{ $q !== '' ? 'Nothing matches that search.' : 'No transactions in this period.' }}
                            </td>
                        </tr>
                    @endforelse

                    @unless ($visible->hasMorePages())
                    <tr class="s-sum bg-slate-50 text-slate-600">
                        <td class="s-skip px-3 py-3">—</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ $from?->format('d M Y') ?? 'B/F' }}</td>
                        <td class="px-3 py-3" colspan="5">{{ $from ? 'Balance brought forward' : 'Opening balance' }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-right font-bold tabular-nums">{{ bd_number($brought, 2) }}</td>
                        <td></td>
                    </tr>
                    @endunless
                </tbody>
            </table>
        </div>

        @include('money._ledger-pages')
        @include('money._entry-workspace')
    </div>

    @if ($account->is_active)
        @include('money._entry-modal', ['entryTitle' => $account->name, 'entryAccountId' => $account->id])
    @endif
@endsection
