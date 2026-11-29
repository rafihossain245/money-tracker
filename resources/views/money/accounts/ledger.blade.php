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
        $asForm = fn ($a) => [
            'id' => $a->id, 'name' => $a->name, 'type' => $a->type, 'account_number' => $a->account_number,
            'opening_balance' => (float) $a->opening_balance, 'color' => $a->displayColor(), 'note' => $a->note,
            'sort_order' => $a->sort_order, 'include_in_total' => (bool) $a->include_in_total, 'is_active' => (bool) $a->is_active,
        ];
    @endphp

    @include('money.accounts._strip', ['selected' => $account->id])

    <div x-data="{ milan: {{ $errors->has('actual') ? 'true' : 'false' }} }">
        <x-money.hero :title="$account->name" :icon="$account->displayIcon()" :color="$account->displayColor()"
            :subtitle="collect([$account->typeLabel(), $account->account_number, $account->include_in_total ? null : __('terms.not_counted')])->filter()->implode(' · ')"
            :stats="[
                ['এখনকার ব্যালেন্স', taka($account->current_balance, 2), 'plain'],
                [$from ? 'আগের ব্যালেন্স' : __('terms.opening'), taka($brought, 2), 'plain'],
                [__('terms.closing'), taka($closing, 2), 'plain'],
            ]">
            <x-slot:actions>
                @if ($account->is_active)
                    @php $entry = ['account_id' => $account->id, 'return_account_id' => $account->id]; @endphp
                    <a href="{{ route('money.transactions.create', ['type' => 'income'] + $entry) }}" x-on:click.prevent="$dispatch('open-entry', 'income')" class="btn btn-secondary"><i class="fas fa-arrow-down text-emerald-700"></i>আয় যোগ</a>
                    <a href="{{ route('money.transactions.create', ['type' => 'expense'] + $entry) }}" x-on:click.prevent="$dispatch('open-entry', 'expense')" class="btn btn-secondary"><i class="fas fa-arrow-up text-rose-700"></i>খরচ যোগ</a>
                    <a href="{{ route('money.transactions.create', ['type' => 'transfer'] + $entry) }}" x-on:click.prevent="$dispatch('open-entry', 'transfer')" class="btn btn-secondary"><i class="fas fa-right-left"></i>Transfer</a>
                    <button type="button" data-write @click="milan = !milan" :aria-expanded="milan" class="btn btn-soft"><i class="fas fa-scale-balanced"></i>{{ __('terms.reconcile') }}</button>
                @endif
                <button type="button" data-write x-data x-on:click="$dispatch('edit-account', @js($asForm($account)))" class="btn btn-quiet !px-3" aria-label="Edit {{ $account->name }}"><i class="fas fa-pen"></i></button>
            </x-slot:actions>
        </x-money.hero>

        @if ($account->is_active)
            @php $recorded = round((float) $today['closing'], 2); @endphp
            <form x-show="milan" x-cloak method="POST" action="{{ route('money.accounts.reconcile', $account) }}"
                x-data="{ actual: '', recorded: @js($recorded), taka(n) { return (n < 0 ? '-' : '') + '৳' + Math.abs(n).toLocaleString('en-IN', { maximumFractionDigits: 2 }) } }"
                onsubmit="this.querySelector('button').disabled = true"
                class="surface mb-4 space-y-3 p-4">
                @csrf
                <h2 class="text-base font-semibold text-slate-900">{{ __('terms.reconcile') }}</h2>
                <div class="flex flex-wrap justify-between gap-2 text-sm">
                    <span class="text-slate-600">আজ পর্যন্ত খাতায় আছে</span>
                    <span class="figure font-bold">{{ taka($recorded, 2) }}</span>
                </div>
                <div>
                    <label for="actual" class="field-label">হাতে বা bank-এ আসলে কত আছে?</label>
                    <input id="actual" type="number" inputmode="decimal" step="0.01" name="actual" required x-model="actual" class="field">
                    @error('actual')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div x-show="actual !== ''" aria-live="polite" class="flex flex-wrap justify-between gap-2 rounded-xl bg-paper px-3 py-2 text-sm">
                    <span class="text-slate-600">পার্থক্য</span>
                    <span class="figure font-bold" x-text="taka(parseFloat(actual || 0) - recorded)"></span>
                </div>
                <p class="text-sm text-slate-600">পার্থক্যটুকু “Balance Adjustment” নামে একটা আয় বা খরচ হিসেবে লেখা হবে। পরে চাইলে মুছতে পারবেন।</p>
                <button type="submit" class="btn btn-primary">খাতায় মিলিয়ে নিন</button>
            </form>
        @endif

        <details class="surface mb-3 overflow-hidden">
            <summary class="flex min-h-11 cursor-pointer items-center justify-between px-4 text-sm font-semibold text-slate-700">আরও হিসাব <i class="fas fa-chevron-down text-xs"></i></summary>
            <dl class="stat-grid border-t border-gray-100 bg-gray-100">
                @foreach ([
                    [__('terms.cash_in'), taka($in, 2), 'text-emerald-700'],
                    [__('terms.cash_out'), taka($out, 2), 'text-rose-700'],
                    ['আজ এসেছে', taka($today['in'], 2), 'text-emerald-700'],
                    ['আজ গেছে', taka($today['out'], 2), 'text-rose-700'],
                    ['লেনদেন', $rows->count(), 'text-slate-900'],
                    ['শেষ লেনদেন', $latest ? $latest['txn']->txn_date->format('d M Y') : '—', 'text-slate-900'],
                ] as [$name, $value, $tone])
                    <div class="bg-white px-4 py-3"><dt class="text-sm text-slate-600">{{ $name }}</dt><dd class="figure text-base font-bold {{ $tone }}">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </details>
    </div>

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
                        <th class="{{ $th }} text-left">কার সাথে</th>
                        <th class="{{ $th }} text-right">{{ __('terms.cash_in') }}</th>
                        <th class="{{ $th }} text-right">{{ __('terms.cash_out') }}</th>
                        <th class="{{ $th }} text-right">পরে ব্যালেন্স</th>
                        <th class="{{ $th }} text-center"><span class="sr-only">বিস্তারিত</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="s-sum bg-brand-50 font-bold text-slate-900">
                        <td class="s-head px-3 py-3" colspan="5"><i class="fas fa-flag-checkered mr-1.5"></i>{{ __('terms.closing') }}</td>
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
                                    class="icon-btn"><i class="fas fa-chevron-right text-xs"></i></a>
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
                        <td class="px-3 py-3" colspan="5">{{ $from ? 'আগের ব্যালেন্স' : __('terms.opening') }}</td>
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
