{{-- The entry form as a pop-up. Any button can open it with
     $dispatch('open-entry', 'income'). Needs the picker data, $entryTitle and
     either $entryAccountId (a statement) or $entryReturnTo. --}}
@php
    // Reopen it when the server sent this form back with a complaint.
    $failed = $errors->any() && old('amount') !== null;
    $draft = new \App\Models\Money\Transaction([
        'type' => old('type', 'expense'),
        'txn_date' => now()->toDateString(),
        'account_id' => $entryAccountId ?? null,
    ]);
@endphp

<div x-data="{
        show: {{ $failed ? 'true' : 'false' }},
        type: @js(old('type', 'expense')),
        heading() {
            return { income: 'Deposit', expense: 'Withdraw' }[this.type] || 'New entry';
        },
    }"
    x-on:open-entry.window="show = true; type = $event.detail; $nextTick(() => { $dispatch('set-type', type); setTimeout(() => $el.querySelector('[name=amount]').focus(), 80) })"
    x-on:close-entry.window="show = false"
    x-on:set-type.window="type = $event.detail">
    <div x-show="show" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-label="Add entry"
        x-on:keydown.escape.window="show = false">
        <div class="fixed inset-0 bg-slate-900/60" x-on:click="show = false"></div>

        <div class="relative flex min-h-full items-end justify-center pt-10 sm:items-start sm:p-6">
            <div class="relative w-full max-w-2xl overflow-hidden rounded-t-2xl bg-white sm:rounded-2xl text-left shadow-2xl">
                <header class="flex items-start justify-between gap-3 bg-slate-900 px-5 py-4 text-white">
                    <div class="min-w-0">
                        <h2 class="break-words text-lg font-bold"><span x-text="heading()">New entry</span> — {{ $entryTitle }}</h2>
                        <p class="text-xs text-slate-300">হিসাবের একটা লাইন যোগ করুন</p>
                    </div>
                    <button type="button" x-on:click="show = false" aria-label="Close"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 hover:bg-white/20">
                        <i class="fas fa-xmark"></i>
                    </button>
                </header>

                <div class="p-5">
                    <x-money.txn-form :transaction="$draft" :action="route('money.transactions.store')"
                        :accounts="$entryAccounts" :income-categories="$incomeCategories"
                        :expense-categories="$expenseCategories" :people="$people" :types="$entryTypes"
                        :return-account-id="$entryAccountId ?? null" :return-to="$entryReturnTo ?? null" modal />
                </div>
            </div>
        </div>
    </div>
</div>
