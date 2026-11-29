@extends('layout.app')

@section('meta-information')
    <title>Add Entry</title>
@endsection

@section('main-content')
    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,48rem)_minmax(0,1fr)]">
    <div>
        <div class="flex items-center gap-3 mb-5">
            <a href="{{ url()->previous() }}"
                class="w-9 h-9 rounded-lg border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 flex items-center justify-center" aria-label="Back">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold text-gray-900">{{ $copied ? 'Copy entry' : 'Add entry' }}</h1>
                <p class="text-sm text-gray-500">{{ $copied ? 'আগের entry থেকে ভরা, দেখে Save করুন' : "One line of the day's হিসাব" }}</p>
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

    <x-money.card title="Recently added" subtitle="শেষ ৮টা entry" :padded="false">
        @forelse ($recent as $item)
            <div class="border-b border-gray-100 last:border-0">
                <x-money.txn-row :txn="$item" show-date />
            </div>
        @empty
            <p class="p-4 text-sm text-slate-500">Nothing added yet.</p>
        @endforelse
    </x-money.card>
</div>
@endsection
