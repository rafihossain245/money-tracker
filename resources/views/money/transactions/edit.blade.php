@extends('layout.app')

@section('meta-information')
    <title>Edit Entry</title>
@endsection

@section('main-content')
    <div class="max-w-3xl">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div class="flex items-center gap-3">
                <a href="{{ $returnTo }}"
                    class="w-9 h-9 rounded-lg border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 flex items-center justify-center" aria-label="Back">
                    <i class="fas fa-arrow-left text-xs"></i>
                </a>
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Edit entry</h1>
                    <p class="text-sm text-gray-500">
                        Added {{ $transaction->created_at?->format('d M Y, g:i A') }}
                    </p>
                </div>
            </div>

            <a href="{{ route('money.transactions.create', ['copy' => $transaction->id]) }}"
                class="ml-auto inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <i class="fas fa-copy"></i>Copy
            </a>

            <a href="{{ route('money.transactions.receipt', $transaction) }}" target="_blank" rel="noopener"
                class=" inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <i class="fas fa-print"></i>Receipt
            </a>

            <form method="POST" action="{{ route('money.transactions.destroy', $transaction) }}" data-confirm-delete
                data-confirm-delete-message="Balances will be recalculated without this entry.">
                @csrf
                @method('DELETE')
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
                <button type="submit"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-rose-200 text-rose-600 text-sm font-semibold hover:bg-rose-50">
                    <i class="fas fa-trash"></i>Delete
                </button>
            </form>
        </div>

        <x-money.card>
            <x-money.txn-form :transaction="$transaction"
                :action="route('money.transactions.update', $transaction)" method="PUT"
                :accounts="$accounts" :income-categories="$incomeCategories"
                :expense-categories="$expenseCategories" :people="$people" :types="$types"
                :return-to="$returnTo" />
        </x-money.card>
    </div>
@endsection
