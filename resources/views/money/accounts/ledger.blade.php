@extends('layout.app')

@section('meta-information')
    <title>{{ $account->name }} — Statement</title>
@endsection

@section('main-content')
    @php
        $filtered = $from || $to;
        $periodText = $filtered
            ? ($from?->format('d M Y') ?? 'Beginning') . ' — ' . ($to?->format('d M Y') ?? 'Today')
            : 'All periods';
        $url = fn (array $query = []) => route('money.accounts.ledger', ['account' => $account] + $query);
        $printQuery = $filtered ? array_filter(['from' => $from?->toDateString(), 'to' => $to?->toDateString()]) : ['all' => 1];
        $th = 'border-b border-gray-200 px-3 py-2.5 text-xs font-semibold uppercase tracking-wide text-gray-600';
    @endphp

    <a href="{{ route('money.accounts.index') }}" class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline">
        <i class="fas fa-arrow-left"></i>Back to Accounts
    </a>

    @include('money._period-filter')

    {{-- Report header --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gradient-to-r from-emerald-900 to-emerald-700 px-5 py-5 text-white">
        <div class="min-w-0">
            <h1 class="text-xl font-bold"><i class="fas fa-file-invoice mr-2"></i>{{ $account->name }} — Statement</h1>
            <p class="mt-1 text-sm text-emerald-50">{{ $periodText }} · Generated {{ now()->format('d M Y, g:i A') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('money.accounts.statement', ['account' => $account] + $printQuery) }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-2 rounded-lg border border-white/40 bg-white/15 px-4 py-2 text-sm font-semibold hover:bg-white/25">
                <i class="fas fa-print"></i>Print Statement
            </a>
            @if ($account->is_active)
                <a href="{{ route('money.transactions.create', ['account_id' => $account->id, 'return_account_id' => $account->id]) }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-900 hover:bg-emerald-50">
                    <i class="fas fa-plus"></i>Add entry
                </a>
            @endif
        </div>
    </div>

    {{-- Account information --}}
    <div class="mb-4 rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm">
        <dl class="flex flex-wrap items-center gap-x-8 gap-y-3">
            @foreach (array_filter([
                'Account Name' => $account->name,
                'Account Number' => $account->account_number,
                'Type' => $account->typeLabel(),
                'Total Transactions' => (string) $rows->count(),
            ], 'strlen') as $term => $value)
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wide text-gray-500">{{ $term }}</dt>
                    <dd class="text-sm font-bold text-gray-900">{{ $value }}</dd>
                </div>
            @endforeach
            <div class="sm:ml-auto sm:text-right">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Current Balance</dt>
                <dd class="text-lg font-extrabold {{ (float) $account->current_balance < 0 ? 'text-rose-700' : 'text-emerald-800' }}">{{ taka($account->current_balance, 2) }}</dd>
            </div>
        </dl>

        @if ($account->is_active)
            <div x-data="{ open: {{ $errors->has('actual') ? 'true' : 'false' }} }" class="mt-3 border-t border-gray-100 pt-3">
                <button type="button" @click="open = !open" class="text-sm font-semibold text-emerald-800 hover:underline">
                    <i class="fas fa-scale-balanced mr-1"></i>Balance মিলান
                </button>
                <form x-show="open" x-cloak method="POST" action="{{ route('money.accounts.reconcile', $account) }}"
                    onsubmit="this.querySelector('button').disabled = true" class="mt-2 flex flex-wrap items-end gap-2">
                    @csrf
                    <div>
                        <label for="actual" class="mb-1 block text-xs font-semibold text-gray-700">আজ আসলে কত আছে?</label>
                        <input id="actual" type="number" step="0.01" name="actual" required class="w-48 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Adjust</button>
                    <p class="w-full text-xs text-gray-500">পার্থক্যটা "Balance Adjustment" নামে income বা expense হিসেবে যোগ হবে।</p>
                    @error('actual')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
                </form>
            </div>
        @endif
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-money.stat :label="$from ? 'Brought forward' : 'Opening balance'" :value="taka($brought, 2)" icon="fa-flag" tone="slate" />
        <x-money.stat label="Money in" :value="taka($in, 2)" icon="fa-arrow-down" tone="emerald" />
        <x-money.stat label="Money out" :value="taka($out, 2)" icon="fa-arrow-up" tone="rose" />
        <x-money.stat label="Closing balance" :value="taka($closing, 2)" icon="fa-flag-checkered" tone="amber" />
    </div>

    {{-- Ledger: newest first, so it starts at the closing balance. --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        @if ($rows->isEmpty())
            <x-money.empty icon="fa-inbox" title="No transactions in this period"
                :message="'Balance ' . taka($closing, 2)" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="{{ $th }} text-left">#</th>
                            <th class="{{ $th }} text-left">Date</th>
                            <th class="{{ $th }} text-left">Reference</th>
                            <th class="{{ $th }} text-left">Type</th>
                            <th class="{{ $th }} text-left">Description / Note</th>
                            <th class="{{ $th }} text-left">Party</th>
                            <th class="{{ $th }} text-right">Withdrawal</th>
                            <th class="{{ $th }} text-right">Deposit</th>
                            <th class="{{ $th }} text-right">Balance</th>
                            <th class="{{ $th }} text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr class="bg-amber-50 font-bold text-gray-900">
                            <td class="px-3 py-3" colspan="6"><i class="fas fa-flag-checkered mr-1"></i>Closing Balance</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-rose-700">{{ bd_number($out, 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-emerald-800">{{ bd_number($in, 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums">{{ bd_number($closing, 2) }}</td>
                            <td></td>
                        </tr>

                        @foreach ($rows->reverse()->values() as $i => $row)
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
                                ])->filter()->implode(' · ');
                            @endphp
                            <tr class="align-top hover:bg-emerald-50/40">
                                <td class="px-3 py-2.5 text-gray-500">{{ $i + 1 }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-gray-700">{{ $txn->txn_date->format('d M Y') }}</td>
                                <td class="px-3 py-2.5">
                                    @if ($txn->reference)
                                        <span class="rounded border border-gray-200 bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-700">{{ $txn->reference }}</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5"><x-money.type-badge :type="$txn->type" :label="$txn->shortTypeLabel()" /></td>
                                <td class="min-w-[180px] px-3 py-2.5">
                                    <div class="font-medium text-gray-900">{{ $txn->title }}</div>
                                    @if ($detail)<div class="mt-0.5 text-xs text-gray-500">{{ $detail }}</div>@endif
                                    @if ($txn->note)<div class="mt-0.5 text-xs text-gray-500"><i class="fas fa-note-sticky mr-1"></i>{{ $txn->note }}</div>@endif
                                </td>
                                <td class="px-3 py-2.5 text-gray-800">{{ $party ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums {{ $row['delta'] < 0 ? 'text-rose-700' : 'text-gray-400' }}">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums {{ $row['delta'] > 0 ? 'text-emerald-800' : 'text-gray-400' }}">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-bold tabular-nums {{ $row['balance'] < 0 ? 'text-rose-700' : 'text-gray-900' }}">{{ bd_number($row['balance'], 2) }}</td>
                                <td class="px-3 py-1.5 text-center">
                                    <a href="{{ route('money.transactions.edit', ['transaction' => $txn, 'return_to' => url()->full()]) }}"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                        aria-label="Edit {{ $txn->title }}" title="Edit"><i class="fas fa-pen text-xs"></i></a>
                                </td>
                            </tr>
                        @endforeach

                        <tr class="bg-blue-50 italic text-blue-900">
                            <td class="px-3 py-2.5">—</td>
                            <td class="whitespace-nowrap px-3 py-2.5">{{ $from?->format('d M Y') ?? 'B/F' }}</td>
                            <td class="px-3 py-2.5" colspan="6">{{ $from ? 'Balance brought forward' : 'Opening balance' }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right font-bold tabular-nums">{{ bd_number($brought, 2) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
