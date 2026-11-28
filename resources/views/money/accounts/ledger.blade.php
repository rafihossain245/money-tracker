@extends('layout.app')

@section('meta-information')
    <title>{{ $account->name }} — Ledger</title>
@endsection

@section('main-content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('money.accounts.index') }}"
                class="w-9 h-9 rounded-lg border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 flex items-center justify-center" aria-label="Back">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            <span class="w-10 h-10 rounded-lg flex items-center justify-center text-white"
                style="background: {{ $account->displayColor() }}">
                <i class="fas {{ $account->displayIcon() }}"></i>
            </span>
            <div>
                <h1 class="text-xl font-bold text-gray-900">{{ $account->name }}</h1>
                <p class="text-sm text-gray-500">{{ $account->typeLabel() }} · {{ $rows->count() }} entries</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('money.accounts.statement', $account) }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <i class="fas fa-print"></i>Statement
            </a>
            @if ($account->is_active)
                <a href="{{ route('money.transactions.create', ['account_id' => $account->id, 'return_account_id' => $account->id]) }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                    <i class="fas fa-plus"></i>Add entry
                </a>
            @endif
            <div class="text-right">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Current balance</p>
                <p class="text-2xl font-bold {{ (float) $account->current_balance < 0 ? 'text-rose-600' : 'text-gray-900' }}">
                    {{ taka($account->current_balance) }}
                </p>
            </div>
        </div>
    </div>

    @if ($account->is_active)
        <div x-data="{ open: {{ $errors->has('actual') ? 'true' : 'false' }} }" class="mb-4">
            <button type="button" @click="open = !open" class="text-sm font-semibold text-emerald-700 hover:underline">
                <i class="fas fa-scale-balanced mr-1"></i>Balance মিলান
            </button>
            <form x-show="open" x-cloak method="POST" action="{{ route('money.accounts.reconcile', $account) }}"
                onsubmit="this.querySelector('button').disabled = true"
                class="mt-2 flex flex-wrap items-end gap-2 rounded-xl border border-gray-200 bg-white p-4">
                @csrf
                <div>
                    <label for="actual" class="block text-xs font-semibold text-gray-700 mb-1">আজ আসলে কত আছে?</label>
                    <input id="actual" type="number" step="0.01" name="actual" required
                        class="w-48 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">Adjust</button>
                <p class="w-full text-xs text-gray-500">পার্থক্যটা "Balance Adjustment" নামে income বা expense হিসেবে যোগ হবে।</p>
                @error('actual')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
            </form>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
        <x-money.stat label="Opening balance" :value="taka($account->opening_balance)" icon="fa-right-to-bracket" tone="slate" />
        <x-money.stat label="Money in" :value="taka($moneyIn)" icon="fa-arrow-down" tone="emerald" />
        <x-money.stat label="Money out" :value="taka($moneyOut)" icon="fa-arrow-up" tone="rose"
            :sub="$rows->count() . ' ' . \Illuminate\Support\Str::plural('transaction', $rows->count())" />
    </div>

    <x-money.card :padded="false">
        @if ($rows->isEmpty())
            <x-money.empty icon="fa-list" title="No transactions yet"
                message="This account opened at {{ taka($account->opening_balance) }} and nothing has passed through it."
                :action-label="$account->is_active ? 'Add an entry' : null"
                :action-href="$account->is_active ? route('money.transactions.create', ['account_id' => $account->id, 'return_account_id' => $account->id]) : null" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="text-left font-semibold px-5 py-2.5 whitespace-nowrap">Date</th>
                            <th class="text-left font-semibold px-3 py-2.5">Entry</th>
                            <th class="text-right font-semibold px-3 py-2.5 whitespace-nowrap">In / Out</th>
                            <th class="text-right font-semibold px-5 py-2.5 whitespace-nowrap">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach ($rows as $row)
                            @php $txn = $row['txn']; @endphp
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-5 py-3 text-gray-600 whitespace-nowrap align-top">
                                    {{ $txn->txn_date->format('d M Y') }}
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-money.type-badge :type="$txn->type" :label="$txn->shortTypeLabel()" />
                                        <a href="{{ route('money.transactions.edit', $txn) }}"
                                            class="font-semibold text-gray-900 hover:text-emerald-700 hover:underline">{{ $txn->title }}</a>
                                    </div>
                                    @php
                                        $meta = collect([
                                            $txn->category?->fullName(),
                                            $txn->person?->name,
                                            $txn->isTransfer()
                                                ? ($txn->account_id === $account->id
                                                    ? 'to ' . $txn->toAccount?->name
                                                    : 'from ' . $txn->account?->name)
                                                : null,
                                            (float) $txn->fee > 0 ? 'charge ' . taka($txn->fee) : null,
                                            (float) $txn->vat > 0 ? 'VAT ' . taka($txn->vat) : null,
                                        ])->filter()->implode(' · ');
                                    @endphp
                                    @if ($meta)
                                        <p class="text-xs text-gray-500 mt-0.5">{{ $meta }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap align-top font-semibold {{ $row['delta'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $row['delta'] >= 0 ? '+' : '−' }}{{ taka(abs($row['delta'])) }}
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap align-top font-bold {{ $row['balance'] < 0 ? 'text-rose-600' : 'text-gray-900' }}">
                                    {{ taka($row['balance']) }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50/70">
                            <td class="px-5 py-3 text-gray-500 whitespace-nowrap" colspan="3">Opening balance</td>
                            <td class="px-5 py-3 text-right font-bold text-gray-700 whitespace-nowrap">
                                {{ taka($account->opening_balance) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </x-money.card>
@endsection
