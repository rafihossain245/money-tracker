@extends('layout.app')

@section('meta-information')
    <title>Add Entry</title>
@endsection

@section('main-content')
    <div class="max-w-3xl">
        <div class="flex items-center gap-3 mb-5">
            <a href="{{ url()->previous() }}"
                class="w-9 h-9 rounded-lg border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 flex items-center justify-center" aria-label="Back">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold text-gray-900">Add entry</h1>
                <p class="text-sm text-gray-500">One line of the day's হিসাব</p>
            </div>
        </div>

        @if ($accounts->isEmpty())
            <x-money.card>
                <x-money.empty icon="fa-wallet" title="Add an account first"
                    message="Every entry has to move through an account — Cash, DBBL, bKash. Set those up and come back."
                    action-label="Set up accounts" :action-href="route('money.accounts.index')" />
            </x-money.card>
        @else
            <x-money.card>
                <x-money.txn-form :transaction="$transaction" :action="route('money.transactions.store')"
                    :accounts="$accounts" :income-categories="$incomeCategories"
                    :expense-categories="$expenseCategories" :people="$people" :types="$types"
                    :return-account-id="$returnAccountId" />
            </x-money.card>
        @endif
    </div>
@endsection
