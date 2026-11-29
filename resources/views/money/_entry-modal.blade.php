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

<div x-data="{ show: {{ $failed ? 'true' : 'false' }} }"
    x-on:open-entry.window="show = true; $nextTick(() => { $dispatch('set-type', $event.detail); setTimeout(() => $el.querySelector('[name=amount]').focus(), 80) })"
    x-on:close-entry.window="show = false"
    x-effect="document.body.classList.toggle('overflow-hidden', show)">
    <div x-show="show" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-label="নতুন লেনদেন"
        x-on:keydown.escape.window="show = false">
        <div class="fixed inset-0 bg-slate-900/50" x-on:click="show = false"></div>

        <div class="relative flex min-h-full items-end justify-center pt-10 sm:items-start sm:p-6">
            {{-- No overflow-hidden here, or the Save bar could not stay in view. --}}
            <div class="relative w-full max-w-lg rounded-t-3xl bg-white text-left shadow-2xl sm:rounded-3xl">
                <header class="flex items-center justify-between gap-3 px-4 pt-4 sm:px-5">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-slate-900">নতুন লেনদেন</h2>
                        <p class="break-words text-sm text-slate-500">{{ $entryTitle }}</p>
                    </div>
                    <button type="button" x-on:click="show = false" aria-label="Close" class="icon-btn bg-gray-100">
                        <i class="fas fa-xmark"></i>
                    </button>
                </header>

                <div class="px-4 pt-3 sm:px-5">
                    <x-money.txn-form :transaction="$draft" :action="route('money.transactions.store')"
                        :accounts="$entryAccounts" :income-categories="$incomeCategories"
                        :expense-categories="$expenseCategories" :people="$people" :types="$entryTypes"
                        :return-account-id="$entryAccountId ?? null" :return-to="$entryReturnTo ?? null" modal />
                </div>
            </div>
        </div>
    </div>
</div>
