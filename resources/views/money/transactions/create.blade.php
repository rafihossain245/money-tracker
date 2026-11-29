@extends('layout.app')

@section('meta-information')
    <title>নতুন লেনদেন</title>
@endsection

@section('main-content')
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,34rem)_minmax(0,1fr)]">
        <div class="mx-auto w-full max-w-xl xl:mx-0">
            <div class="mb-3 flex items-center gap-2">
                <a href="{{ url()->previous() }}" class="icon-btn -ml-2" aria-label="Back"><i class="fas fa-arrow-left"></i></a>
                <div>
                    <h1 class="text-xl font-bold text-slate-900">{{ $copied ? 'Copy entry' : 'নতুন লেনদেন' }}</h1>
                    @if ($copied)
                        <p class="text-sm text-slate-600">আগের entry থেকে ভরা, দেখে Save করুন</p>
                    @endif
                </div>
            </div>

            @if ($accounts->isEmpty())
                <x-money.card>
                    <x-money.empty icon="fa-wallet" title="আগে একটা account যোগ করুন"
                        message="প্রতিটা লেনদেন কোনো account দিয়ে হয়, যেমন Cash, bank বা bKash।"
                        action-label="Account যোগ করুন" :action-href="route('money.accounts.index')" />
                </x-money.card>
            @else
                <div class="surface px-4 pt-4">
                    <x-money.txn-form :transaction="$transaction" :action="route('money.transactions.store')"
                        :accounts="$accounts" :income-categories="$incomeCategories"
                        :expense-categories="$expenseCategories" :people="$people" :types="$types"
                        :return-account-id="$returnAccountId" />
                </div>
            @endif
        </div>

        <section x-data="{ entry: null }">
            <div class="section-head">
                <h2>শেষ যোগ করা</h2>
                <a href="{{ route('money.transactions.index') }}" class="section-link">সব দেখুন</a>
            </div>
            <div class="surface divide-y divide-gray-100 overflow-hidden">
                @forelse ($recent as $item)
                    <x-money.txn-row :txn="$item" show-date />
                @empty
                    <p class="p-4 text-sm text-slate-500">এখনো কিছু যোগ হয়নি।</p>
                @endforelse
            </div>
            @include('money._entry-workspace')
        </section>
    </div>
@endsection
