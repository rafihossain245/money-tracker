@extends('layout.app')

@section('meta-information')
    <title>{{ $person->name }} — Ledger</title>
@endsection

@section('main-content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('money.people.index') }}"
                class="w-9 h-9 rounded-lg border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 flex items-center justify-center" aria-label="Back">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            <span class="w-10 h-10 rounded-full bg-gray-100 text-gray-600 font-bold flex items-center justify-center">
                {{ mb_substr($person->name, 0, 1) }}
            </span>
            <div>
                <h1 class="text-xl font-bold text-gray-900">{{ $person->name }}</h1>
                <p class="text-sm text-gray-500">
                    {{ collect([$person->relation, $person->phone])->filter()->implode(' · ') ?: 'No details' }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="text-right">
                @if (abs($balance) < 0.01)
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Position</p>
                    <p class="text-2xl font-bold text-gray-500">Settled</p>
                @else
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $balance > 0 ? 'text-amber-700' : 'text-indigo-600' }}">
                        {{ $balance > 0 ? 'আমি পাবো' : 'আমি দিবো' }}
                    </p>
                    <p class="text-2xl font-bold {{ $balance > 0 ? 'text-amber-700' : 'text-indigo-600' }}">
                        {{ taka(abs($balance)) }}
                    </p>
                @endif
            </div>

            @php
                // Pre-select whichever way the money is most likely to move next:
                // they owe me → collecting it back, I owe them → paying it back.
                $nextType = match (true) {
                    $balance > 0.001 => 'collect',
                    $balance < -0.001 => 'repay',
                    default => 'lend',
                };
            @endphp

            <a href="{{ route('money.people.statement', $person) }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <i class="fas fa-print"></i>Statement
            </a>

            <a href="{{ route('money.transactions.create', ['type' => $nextType, 'person_id' => $person->id]) }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                <i class="fas fa-plus"></i>Record payment
            </a>
        </div>
    </div>

    <x-money.card :padded="false">
        @if ($rows->isEmpty())
            <x-money.empty icon="fa-list" title="Nothing recorded"
                message="No money has moved between you two yet."
                action-label="Record the first one"
                :action-href="route('money.transactions.create', ['type' => 'lend', 'person_id' => $person->id])" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="text-left font-semibold px-5 py-2.5 whitespace-nowrap">Date</th>
                            <th class="text-left font-semibold px-3 py-2.5">Entry</th>
                            <th class="text-right font-semibold px-3 py-2.5 whitespace-nowrap">Change</th>
                            <th class="text-right font-semibold px-5 py-2.5 whitespace-nowrap">Running</th>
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
                                    @if ($txn->due_date)
                                        <p class="text-xs text-amber-700 mt-0.5">ফেরতের তারিখ {{ $txn->due_date->format('d M Y') }}</p>
                                    @endif
                                    @if ($txn->account)
                                        <p class="text-xs text-gray-500 mt-0.5">through {{ $txn->account->name }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap align-top font-semibold {{ $row['delta'] >= 0 ? 'text-amber-700' : 'text-indigo-600' }}">
                                    {{ $row['delta'] >= 0 ? '+' : '−' }}{{ taka(abs($row['delta'])) }}
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap align-top font-bold {{ $row['balance'] >= 0 ? 'text-amber-700' : 'text-indigo-700' }}">
                                    {{ taka($row['balance']) }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50/70">
                            <td class="px-5 py-3 text-gray-500" colspan="3">Opening balance</td>
                            <td class="px-5 py-3 text-right font-bold text-gray-700 whitespace-nowrap">
                                {{ taka($person->opening_balance) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="px-5 py-3 border-t border-gray-100 text-xs text-gray-500">
                A positive running total means they owe you; negative means you owe them.
            </p>
        @endif
    </x-money.card>
@endsection
