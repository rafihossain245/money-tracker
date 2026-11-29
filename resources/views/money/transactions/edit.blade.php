@extends('layout.app')

@section('meta-information')
    <title>Edit Entry</title>
@endsection

@section('main-content')
    <div class="mx-auto w-full max-w-xl">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <a href="{{ $returnTo }}" class="icon-btn -ml-2" aria-label="Back"><i class="fas fa-arrow-left"></i></a>
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-bold text-slate-900">Edit entry</h1>
                <p class="text-sm text-slate-600">লেখা হয়েছে {{ $transaction->created_at?->format('d M Y, g:i A') }}</p>
            </div>
            <a href="{{ route('money.transactions.create', ['copy' => $transaction->id]) }}" class="btn btn-secondary"><i class="fas fa-copy"></i>Copy</a>
            <a href="{{ route('money.transactions.receipt', $transaction) }}" target="_blank" rel="noopener" class="btn btn-secondary"><i class="fas fa-print"></i>Receipt</a>
        </div>

        <div class="surface px-4 pt-4">
            <x-money.txn-form :transaction="$transaction"
                :action="route('money.transactions.update', $transaction)" method="PUT"
                :accounts="$accounts" :income-categories="$incomeCategories"
                :expense-categories="$expenseCategories" :people="$people" :types="$types"
                :return-to="$returnTo" />
        </div>

        {{-- Kept apart from Save, so a thumb does not find it by accident. --}}
        <form method="POST" action="{{ route('money.transactions.destroy', $transaction) }}" class="mt-4"
            data-confirm-delete="এই লেনদেন মুছলে balance আবার হিসাব হবে। App থেকে ফেরত আনা যাবে না।">
            @csrf
            @method('DELETE')
            <input type="hidden" name="return_to" value="{{ $returnTo }}">
            <button type="submit" class="btn btn-danger w-full"><i class="fas fa-trash"></i>এই লেনদেন মুছুন</button>
        </form>
    </div>
@endsection
