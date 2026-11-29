@props([
    'transaction',
    'accounts',
    'incomeCategories',
    'expenseCategories',
    'people',
    'types',
    'action',
    'method' => 'POST',
    'returnTo' => null,
    'returnAccountId' => null,
    'compact' => false,
    // Inside a pop-up the Cancel button closes it instead of leaving the page.
    'modal' => false,
])

@php
    $currentType = old('type', $transaction->type ?: 'expense');
    $currentDate = old('txn_date', optional($transaction->txn_date)->format('Y-m-d') ?: now()->toDateString());
    $labelClass = 'mb-1 block text-xs font-semibold text-slate-700';
    $inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100';
    // For the "what will happen" box on new entries.
    $holdings = $accounts->mapWithKeys(fn ($a) => [$a->id => ['name' => $a->name, 'balance' => (float) $a->current_balance]]);
    $section = 'flex items-center gap-3 text-xs font-bold text-slate-500 after:h-px after:flex-1 after:bg-gray-200';
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4"
    x-data="{
        type: @js($currentType),
        // Typing a new name instead of picking one from the list.
        newCategory: @js((bool) old('new_category')),
        newPerson: @js((bool) old('new_person')),
        holdings: @js($holdings),
        picked: { account: '', to: '', amount: 0, charges: 0 },
        read() {
            const f = this.$root.elements;
            this.picked = {
                account: f.account_id.value,
                to: f.to_account_id.value,
                amount: parseFloat(f.amount.value) || 0,
                charges: (parseFloat(f.fee.value) || 0) + (parseFloat(f.vat.value) || 0),
            };
        },
        // The same arithmetic the ledger uses, shown before anything is saved.
        get moves() {
            const p = this.picked, from = this.holdings[p.account], to = this.holdings[p.to];
            if (!from || !p.amount) return [];
            const into = ['income', 'borrow', 'collect'].includes(this.type);
            const list = [{ name: from.name, before: from.balance, after: from.balance + (into ? p.amount : -p.amount) - p.charges }];
            if (this.type === 'transfer' && to) list.push({ name: to.name, before: to.balance, after: to.balance + p.amount });
            return list;
        },
        taka(n) {
            return (n < 0 ? '-' : '') + '৳' + Math.abs(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        get isTransfer() { return this.type === 'transfer' },
        get needsPerson() { return ['lend', 'borrow', 'collect', 'repay'].includes(this.type) },
        get isIncome() { return this.type === 'income' },
        get isExpense() { return this.type === 'expense' },
        get moneyIn() { return ['income', 'borrow', 'collect'].includes(this.type) },
        get accountLabel() {
            if (this.isTransfer) return 'From account';
            return this.moneyIn ? 'Received into' : 'Paid from';
        },
        get saveLabel() {
            return { income: 'Deposit', expense: 'Withdraw', transfer: 'Transfer' }[this.type] || 'Save entry';
        },
    }"
    x-init="read()"
    x-on:input="read()"
    x-on:change="read()"
    x-on:set-type.window="type = $event.detail">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif
    @if ($returnTo)
        <input type="hidden" name="return_to" value="{{ $returnTo }}">
    @endif
    @if ($returnAccountId)
        <input type="hidden" name="return_account_id" value="{{ $returnAccountId }}">
    @endif

    {{-- The type decides the shape of the whole form, so it comes first. --}}
    <fieldset>
        <legend class="{{ $labelClass }}">What happened?</legend>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($types as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type" class="peer sr-only">
                    <span class="block rounded-full border border-gray-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-brand-300 peer-checked:border-slate-900 peer-checked:bg-slate-900 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">
                        {{ \Illuminate\Support\Str::before($label, ' (') }}
                    </span>
                </label>
            @endforeach
        </div>
        @error('type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </fieldset>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="money-txn-form-amount" class="{{ $labelClass }}">Amount <span class="text-rose-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-lg font-bold text-slate-400">৳</span>
                <input id="money-txn-form-amount" type="number" inputmode="decimal" step="0.01" min="0.01" name="amount" required @unless ($modal) autofocus @endunless
                    value="{{ old('amount', $transaction->amount ? rtrim(rtrim((string) $transaction->amount, '0'), '.') : '') }}"
                    class="{{ $inputClass }} pl-8 text-lg font-bold tabular-nums" placeholder="0.00">
            </div>
            @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="money-txn-form-txn_date" class="{{ $labelClass }}">Date <span class="text-rose-500">*</span></label>
            <input id="money-txn-form-txn_date" type="date" name="txn_date" required value="{{ $currentDate }}" class="{{ $inputClass }} h-[50px]">
            @error('txn_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="money-txn-form-account_id" class="{{ $labelClass }}"><span x-text="accountLabel">Paid from</span> <span class="text-rose-500">*</span></label>
            <select id="money-txn-form-account_id" name="account_id" required class="{{ $inputClass }}">
                <option value="">Select account…</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected(old('account_id', $transaction->account_id) == $account->id)>
                        {{ $account->name }} ({{ taka($account->current_balance) }})
                    </option>
                @endforeach
            </select>
            @error('account_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        {{-- Hidden fields are disabled too, so they never submit a stale id. --}}
        <div x-show="isTransfer" x-cloak>
            <label for="money-txn-form-to_account_id" class="{{ $labelClass }}">To account <span class="text-rose-500">*</span></label>
            <select id="money-txn-form-to_account_id" name="to_account_id" x-bind:disabled="!isTransfer" class="{{ $inputClass }}">
                <option value="">Select account…</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected(old('to_account_id', $transaction->to_account_id) == $account->id)>
                        {{ $account->name }} ({{ taka($account->current_balance) }})
                    </option>
                @endforeach
            </select>
            @error('to_account_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div x-show="isIncome || isExpense" x-cloak>
            <div x-show="isExpense">
                <label for="money-txn-form-category_id" class="{{ $labelClass }}">Expense category <span class="text-rose-500">*</span></label>
                <select id="money-txn-form-category_id" name="category_id" x-show="!newCategory" x-bind:disabled="!isExpense || newCategory" class="{{ $inputClass }}">
                    <option value="">Select category…</option>
                    @foreach ($expenseCategories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $transaction->category_id) == $category->id)>{{ $category->fullName() }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div x-show="isIncome" x-cloak>
                <label for="money-txn-form-category_id-2" class="{{ $labelClass }}">Income category <span class="text-rose-500">*</span></label>
                <select id="money-txn-form-category_id-2" name="category_id" x-show="!newCategory" x-bind:disabled="!isIncome || newCategory" class="{{ $inputClass }}">
                    <option value="">Select category…</option>
                    @foreach ($incomeCategories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $transaction->category_id) == $category->id)>{{ $category->fullName() }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <label for="money-txn-form-new_category" class="{{ $labelClass }}" x-show="newCategory">নতুন category-র নাম <span class="text-rose-500">*</span></label>
            <input id="money-txn-form-new_category" type="text" name="new_category" maxlength="120" value="{{ old('new_category') }}"
                x-show="newCategory" x-bind:disabled="!newCategory || !(isIncome || isExpense)" x-bind:required="newCategory && (isIncome || isExpense)" class="{{ $inputClass }}">
            @error('new_category')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            <button type="button" x-on:click="newCategory = !newCategory" class="mt-1 text-xs font-semibold text-brand-700 hover:underline"
                x-text="newCategory ? 'List থেকে বেছে নিন' : '+ নতুন category'">+ নতুন category</button>
        </div>

        <div x-show="needsPerson" x-cloak>
            <label for="money-txn-form-person_id" class="{{ $labelClass }}">Person <span class="text-rose-500">*</span></label>
            <select id="money-txn-form-person_id" name="person_id" x-show="!newPerson" x-bind:disabled="!needsPerson || newPerson" class="{{ $inputClass }}">
                <option value="">Select person…</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}" @selected(old('person_id', $transaction->person_id) == $person->id)>{{ $person->name }}</option>
                @endforeach
            </select>
            @error('person_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            <input type="text" name="new_person" maxlength="120" value="{{ old('new_person') }}" aria-label="নতুন person-এর নাম" placeholder="নতুন নাম লিখুন"
                x-show="newPerson" x-bind:disabled="!newPerson || !needsPerson" x-bind:required="newPerson && needsPerson" class="{{ $inputClass }}">
            @error('new_person')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            <button type="button" x-on:click="newPerson = !newPerson" class="mt-1 text-xs font-semibold text-brand-700 hover:underline"
                x-text="newPerson ? 'List থেকে বেছে নিন' : '+ নতুন person'">+ নতুন person</button>
        </div>

        <div x-show="type === 'lend' || type === 'borrow'" x-cloak>
            <label for="money-txn-form-due_date" class="{{ $labelClass }}">ফেরতের তারিখ <span class="font-normal text-slate-500">(optional)</span></label>
            <input id="money-txn-form-due_date" type="date" name="due_date" x-bind:disabled="type !== 'lend' && type !== 'borrow'"
                value="{{ old('due_date', optional($transaction->due_date)->format('Y-m-d')) }}" class="{{ $inputClass }}">
            @error('due_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <p class="{{ $section }}">কীসের জন্য</p>

    <div>
        <label for="money-txn-form-title" class="{{ $labelClass }}">Description <span class="text-rose-500">*</span></label>
        <input id="money-txn-form-title" type="text" name="title" required maxlength="255" value="{{ old('title', $transaction->title) }}"
            class="{{ $inputClass }}" placeholder="e.g. আরিফ ভাইকে দেওয়া হয়েছে">
        @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    @unless ($compact)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="money-txn-form-reference" class="{{ $labelClass }}">Reference</label>
                <input id="money-txn-form-reference" type="text" name="reference" maxlength="255" value="{{ old('reference', $transaction->reference) }}"
                    class="{{ $inputClass }}" placeholder="TrxID, cheque no…">
            </div>
            <div>
                <label for="money-txn-form-attachment" class="{{ $labelClass }}">Receipt photo / PDF</label>
                <input id="money-txn-form-attachment" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"
                    class="w-full text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-gray-200">
                @if ($transaction->attachment)
                    <a href="{{ route('money.transactions.attachment', $transaction) }}" target="_blank"
                        class="mt-1 inline-block text-[11px] font-semibold text-brand-700 hover:underline">View current file</a>
                @endif
                @error('attachment')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>
    @endunless

    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-3">
        <p class="mb-2 text-xs font-bold text-slate-600">Charge ও VAT <span class="font-normal text-slate-500">optional, এই account থেকে কাটবে</span></p>
        <div class="grid grid-cols-2 gap-3">
            @foreach (['fee' => 'Charge / fee', 'vat' => 'VAT'] as $field => $name)
                <div>
                    <label for="money-txn-form-{{ $field }}" class="{{ $labelClass }}">{{ $name }}</label>
                    <input id="money-txn-form-{{ $field }}" type="number" inputmode="decimal" step="0.01" min="0" name="{{ $field }}"
                        value="{{ old($field, (float) $transaction->{$field} ?: '') }}" class="{{ $inputClass }}" placeholder="0.00">
                    @error($field)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </div>

    <div>
        <label for="money-txn-form-note" class="{{ $labelClass }}">Note</label>
        <textarea id="money-txn-form-note" name="note" rows="2" class="{{ $inputClass }}"
            placeholder="যেকোনো বাড়তি তথ্য…">{{ old('note', $transaction->note) }}</textarea>
    </div>

    @unless ($transaction->exists)
        <div x-show="moves.length" x-cloak aria-live="polite" class="rounded-xl bg-slate-900 p-3 text-white">
            <p class="mb-2 text-xs font-semibold text-slate-400">Save করলে balance হবে</p>
            <template x-for="move in moves" :key="move.name">
                <div class="flex flex-wrap items-center justify-between gap-2 py-1 text-sm">
                    <span class="font-semibold" x-text="move.name"></span>
                    <span class="tabular-nums">
                        <span class="text-slate-400" x-text="taka(move.before)"></span>
                        <i class="fas fa-arrow-right mx-1.5 text-xs text-brand-300"></i>
                        <strong :class="move.after < 0 ? 'text-rose-300' : 'text-white'" x-text="taka(move.after)"></strong>
                    </span>
                </div>
            </template>
            <p x-show="moves.some(m => m.after < 0)" class="mt-1 text-xs text-rose-300">টাকা কম পড়ছে, account বা amount আরেকবার দেখুন।</p>
        </div>
    @endunless

    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-4">
        @if ($modal)
            <button type="button" x-on:click="$dispatch('close-entry')"
                class="rounded-lg bg-gray-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-gray-200">Cancel</button>
        @elseif ($transaction->exists)
            <a href="{{ $returnTo ?: route('money.transactions.index') }}"
                class="rounded-lg bg-gray-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-gray-200">Cancel</a>
        @endif

        @unless ($transaction->exists || $modal)
            <button type="submit" name="save_and_new" value="1"
                class="inline-flex items-center gap-2 rounded-lg border border-brand-300 px-4 py-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                <i class="fas fa-plus"></i>Save &amp; add another
            </button>
        @endunless

        <button type="submit"
            class="inline-flex min-w-32 items-center justify-center gap-2 rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-800"
            @if (! $transaction->exists)
                :class="type === 'income' ? '!bg-emerald-700 hover:!bg-emerald-800' : (type === 'expense' ? '!bg-rose-700 hover:!bg-rose-800' : '')"
            @endif>
            <i class="fas fa-check"></i>
            @if ($transaction->exists)
                Save changes
            @else
                <span x-text="saveLabel">Save entry</span>
            @endif
        </button>
    </div>
</form>
