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
    // For the "what will happen" box on new entries.
    $holdings = $accounts->mapWithKeys(fn ($a) => [$a->id => ['name' => $a->name, 'balance' => (float) $a->current_balance]]);
    $debts = \App\Models\Money\Transaction::PERSON_TYPES;
    $terms = collect(array_keys($types))->mapWithKeys(fn ($type) => [$type => __('terms.'.$type)]);

    // The extra fields start open when they hold something, or hold a complaint.
    $extraFields = ['fee', 'vat', 'reference', 'attachment', 'note', 'due_date'];
    $openMore = $errors->hasAny($extraFields)
        || collect($extraFields)->contains(fn ($field) => filled(old($field)))
        || (float) $transaction->fee > 0 || (float) $transaction->vat > 0
        || filled($transaction->reference) || filled($transaction->attachment)
        || filled($transaction->note) || filled($transaction->due_date);

    $primary = 'flex min-h-11 w-full items-center justify-center rounded-lg px-1 text-center text-sm font-semibold text-slate-600 transition peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500';
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4"
    x-data="{
        type: @js($currentType),
        more: @js($openMore),
        busy: false,
        // Typing a new name instead of picking one from the list.
        newCategory: @js((bool) old('new_category')),
        newPerson: @js((bool) old('new_person')),
        holdings: @js($holdings),
        terms: @js($terms),
        picked: { account: '', to: '', amount: 0, charges: 0, category: '', person: '', title: '' },
        read() {
            const f = this.$root.elements;
            const chosen = (name) => {
                const list = [...this.$root.querySelectorAll(`select[name='${name}']`)].find((el) => ! el.disabled);
                return list && list.value ? list.options[list.selectedIndex].text.trim() : '';
            };
            this.picked = {
                account: f.account_id.value,
                to: f.to_account_id.value,
                amount: parseFloat(f.amount.value) || 0,
                charges: (parseFloat(f.fee.value) || 0) + (parseFloat(f.vat.value) || 0),
                category: chosen('category_id'),
                person: chosen('person_id'),
                title: f.title.value,
            };
        },
        // The same arithmetic the ledger uses, shown before anything is saved.
        get moves() {
            const p = this.picked, from = this.holdings[p.account], to = this.holdings[p.to];
            if (! from || ! p.amount) return [];
            const into = ['income', 'borrow', 'collect'].includes(this.type);
            const list = [{ name: from.name, before: from.balance, after: from.balance + (into ? p.amount : -p.amount) - p.charges }];
            if (this.type === 'transfer' && to) list.push({ name: to.name, before: to.balance, after: to.balance + p.amount });
            return list;
        },
        // A description offered for tapping, never filled in unasked.
        get suggestion() {
            const p = this.picked;
            if (this.isTransfer) {
                const from = this.holdings[p.account], to = this.holdings[p.to];
                return from && to ? `${from.name} → ${to.name}` : '';
            }
            if (this.needsPerson) return p.person ? `${this.terms[this.type]}: ${p.person}` : '';
            return p.category;
        },
        taka(n) {
            return (n < 0 ? '-' : '') + '৳' + Math.abs(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        get isTransfer() { return this.type === 'transfer' },
        get needsPerson() { return @js($debts).includes(this.type) },
        get isIncome() { return this.type === 'income' },
        get isExpense() { return this.type === 'expense' },
        get moneyIn() { return ['income', 'borrow', 'collect'].includes(this.type) },
        get accountLabel() {
            if (this.isTransfer) return 'কোন account থেকে';
            return this.moneyIn ? 'কোথায় জমা হলো' : 'কোথা থেকে দিলেন';
        },
        get saveLabel() {
            return this.isTransfer ? 'টাকা সরান' : `${this.terms[this.type] || ''} Save করুন`;
        },
    }"
    x-init="read(); $nextTick(() => read())"
    x-on:input="read()"
    x-on:change="$nextTick(() => read())"
    {{-- Ignores a second tap. The button is not disabled, so "save & add
         another" still sends its own value. --}}
    x-on:submit="if (busy) { $event.preventDefault() } else { setTimeout(() => busy = true) }"
    x-on:pageshow.window="busy = false"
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

    {{-- The type decides the shape of the whole form, so it comes first. Four
         choices on show; the last opens the four kinds of lending. --}}
    <fieldset>
        <legend class="sr-only">লেনদেনের ধরন</legend>
        <div class="grid grid-cols-4 gap-1 rounded-xl bg-gray-100 p-1">
            @foreach (['expense', 'income', 'transfer'] as $value)
                <label class="cursor-pointer">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type" @checked($currentType === $value) class="peer sr-only">
                    <span class="{{ $primary }}">{{ $value === 'transfer' ? 'Transfer' : __('terms.'.$value) }}</span>
                </label>
            @endforeach
            <button type="button" x-on:click="if (! needsPerson) type = 'lend'" :aria-pressed="needsPerson"
                :class="needsPerson ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'"
                class="flex min-h-11 items-center justify-center rounded-lg px-1 text-sm font-semibold">{{ __('terms.debt') }}</button>
        </div>
        <div x-show="needsPerson" x-cloak class="mt-2 grid grid-cols-2 gap-2">
            @foreach ($debts as $value)
                <label class="cursor-pointer">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type" @checked($currentType === $value) class="peer sr-only">
                    <span class="chip w-full peer-checked:border-slate-900 peer-checked:bg-slate-900 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ __('terms.'.$value) }}</span>
                </label>
            @endforeach
        </div>
        @error('type')<p class="field-error">{{ $message }}</p>@enderror
    </fieldset>

    <div>
        <label for="money-txn-form-amount" class="sr-only">টাকার পরিমাণ</label>
        <div class="flex items-center gap-2 border-b-2 border-gray-300 pb-1 focus-within:border-brand-600">
            <span aria-hidden="true" class="text-3xl font-bold text-slate-400">৳</span>
            <input id="money-txn-form-amount" type="number" inputmode="decimal" step="0.01" min="0.01" name="amount" required @unless ($modal) autofocus @endunless
                value="{{ old('amount', $transaction->amount ? rtrim(rtrim((string) $transaction->amount, '0'), '.') : '') }}"
                class="figure w-full min-w-0 bg-transparent py-2 !text-3xl font-bold text-slate-900 outline-none placeholder:text-slate-300" placeholder="0">
        </div>
        @error('amount')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
            <label for="money-txn-form-account_id" class="field-label" x-text="accountLabel">Account</label>
            <select id="money-txn-form-account_id" name="account_id" required class="field">
                <option value="">Account বেছে নিন</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected(old('account_id', $transaction->account_id) == $account->id)>
                        {{ $account->name }} ({{ taka($account->current_balance) }})
                    </option>
                @endforeach
            </select>
            @error('account_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        {{-- Hidden fields are disabled too, so they never submit a stale id. --}}
        <div x-show="isTransfer" x-cloak>
            <label for="money-txn-form-to_account_id" class="field-label">কোন account-এ</label>
            <select id="money-txn-form-to_account_id" name="to_account_id" x-bind:disabled="!isTransfer" class="field">
                <option value="">Account বেছে নিন</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected(old('to_account_id', $transaction->to_account_id) == $account->id)>
                        {{ $account->name }} ({{ taka($account->current_balance) }})
                    </option>
                @endforeach
            </select>
            @error('to_account_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div x-show="isIncome || isExpense" x-cloak>
            <div class="flex items-center justify-between gap-2">
                <span class="field-label" x-text="newCategory ? 'নতুন category-র নাম' : 'Category'">Category</span>
                <button type="button" x-on:click="newCategory = !newCategory; $nextTick(() => read())" class="mb-1 text-sm font-semibold text-brand-700 hover:underline"
                    x-text="newCategory ? 'List থেকে নিন' : '+ নতুন'">+ নতুন</button>
            </div>
            <div x-show="isExpense">
                <select id="money-txn-form-category_id" name="category_id" aria-label="খরচের category" x-show="!newCategory" x-bind:disabled="!isExpense || newCategory" class="field">
                    <option value="">Category বেছে নিন</option>
                    @foreach ($expenseCategories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $transaction->category_id) == $category->id)>{{ $category->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="isIncome" x-cloak>
                <select id="money-txn-form-category_id-2" name="category_id" aria-label="আয়ের category" x-show="!newCategory" x-bind:disabled="!isIncome || newCategory" class="field">
                    <option value="">Category বেছে নিন</option>
                    @foreach ($incomeCategories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $transaction->category_id) == $category->id)>{{ $category->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <input type="text" name="new_category" maxlength="120" value="{{ old('new_category') }}" aria-label="নতুন category-র নাম"
                x-show="newCategory" x-bind:disabled="!newCategory || !(isIncome || isExpense)" x-bind:required="newCategory && (isIncome || isExpense)" class="field">
            @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
            @error('new_category')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div x-show="needsPerson" x-cloak>
            <div class="flex items-center justify-between gap-2">
                <span class="field-label">কার সাথে</span>
                <button type="button" x-on:click="newPerson = !newPerson; $nextTick(() => read())" class="mb-1 text-sm font-semibold text-brand-700 hover:underline"
                    x-text="newPerson ? 'List থেকে নিন' : '+ নতুন'">+ নতুন</button>
            </div>
            <select id="money-txn-form-person_id" name="person_id" aria-label="কার সাথে" x-show="!newPerson" x-bind:disabled="!needsPerson || newPerson" class="field">
                <option value="">মানুষ বেছে নিন</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}" @selected(old('person_id', $transaction->person_id) == $person->id)>{{ $person->name }}</option>
                @endforeach
            </select>
            <input type="text" name="new_person" maxlength="120" value="{{ old('new_person') }}" aria-label="নতুন মানুষের নাম" placeholder="নাম লিখুন"
                x-show="newPerson" x-bind:disabled="!newPerson || !needsPerson" x-bind:required="newPerson && needsPerson" class="field">
            @error('person_id')<p class="field-error">{{ $message }}</p>@enderror
            @error('new_person')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_11rem]">
        <div>
            <label for="money-txn-form-title" class="field-label">বিবরণ</label>
            <input id="money-txn-form-title" type="text" name="title" required maxlength="255" value="{{ old('title', $transaction->title) }}"
                class="field" placeholder="কীসের জন্য">
            @error('title')<p class="field-error">{{ $message }}</p>@enderror
            <button type="button" x-show="suggestion && ! picked.title" x-cloak
                x-on:click="$root.elements.title.value = suggestion; read()"
                class="mt-1 inline-flex min-h-9 items-center gap-1.5 text-sm font-medium text-brand-700">
                <i class="fas fa-wand-magic-sparkles text-xs"></i>“<span x-text="suggestion"></span>” লিখুন
            </button>
        </div>
        <div>
            <label for="money-txn-form-txn_date" class="field-label">তারিখ</label>
            <input id="money-txn-form-txn_date" type="date" name="txn_date" required value="{{ $currentDate }}" class="field">
            @error('txn_date')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="rounded-xl border border-gray-200">
        <button type="button" x-on:click="more = !more" :aria-expanded="more"
            class="flex min-h-11 w-full items-center justify-between gap-3 px-3 text-left text-sm font-semibold text-slate-700">
            <span>আরও তথ্য <span class="font-normal text-slate-500" x-text="type === 'lend' || type === 'borrow' ? 'ফেরতের তারিখ, চার্জ, রসিদ, note' : 'চার্জ, ভ্যাট, রসিদ, note'"></span></span>
            <i class="fas fa-chevron-down text-xs transition-transform" :class="more && 'rotate-180'"></i>
        </button>

        {{-- Hidden, not removed: whatever was typed or saved is still sent. --}}
        <div x-show="more" x-cloak class="space-y-3 border-t border-gray-100 p-3">
            <div x-show="type === 'lend' || type === 'borrow'">
                <label for="money-txn-form-due_date" class="field-label">ফেরতের তারিখ</label>
                <input id="money-txn-form-due_date" type="date" name="due_date" x-bind:disabled="type !== 'lend' && type !== 'borrow'"
                    value="{{ old('due_date', optional($transaction->due_date)->format('Y-m-d')) }}" class="field">
                @error('due_date')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                @foreach (['fee', 'vat'] as $field)
                    <div>
                        <label for="money-txn-form-{{ $field }}" class="field-label">{{ __('terms.'.$field) }}</label>
                        <input id="money-txn-form-{{ $field }}" type="number" inputmode="decimal" step="0.01" min="0" name="{{ $field }}"
                            value="{{ old($field, (float) $transaction->{$field} ?: '') }}" class="field" placeholder="0">
                        @error($field)<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <p class="col-span-2 text-xs text-slate-500">চার্জ আর ভ্যাট প্রথম account থেকেই কাটে।</p>
            </div>

            @unless ($compact)
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="money-txn-form-reference" class="field-label">Reference / TrxID</label>
                        <input id="money-txn-form-reference" type="text" name="reference" maxlength="255" value="{{ old('reference', $transaction->reference) }}" class="field">
                    </div>
                    <div>
                        <label for="money-txn-form-attachment" class="field-label">রসিদের ছবি / PDF</label>
                        <input id="money-txn-form-attachment" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"
                            class="w-full text-sm text-slate-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:text-sm file:font-semibold file:text-slate-700">
                        @if ($transaction->attachment)
                            <a href="{{ route('money.transactions.attachment', $transaction) }}" target="_blank" rel="noopener"
                                class="mt-1 inline-block text-sm font-semibold text-brand-700 hover:underline">এখনকার file দেখুন</a>
                        @endif
                        @error('attachment')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endunless

            <div>
                <label for="money-txn-form-note" class="field-label">Note</label>
                <textarea id="money-txn-form-note" name="note" rows="2" class="field">{{ old('note', $transaction->note) }}</textarea>
            </div>
        </div>
    </div>

    @unless ($transaction->exists)
        <div x-show="moves.length" x-cloak aria-live="polite" class="rounded-xl bg-paper px-3 py-2">
            <p class="text-xs text-slate-500">Save করলে balance হবে</p>
            <template x-for="move in moves" :key="move.name">
                <div class="flex flex-wrap items-center justify-between gap-x-3 py-0.5 text-sm">
                    <span class="font-medium text-slate-800" x-text="move.name"></span>
                    <span class="figure">
                        <span class="text-slate-500" x-text="taka(move.before)"></span>
                        <i class="fas fa-arrow-right mx-1 text-xs text-slate-400"></i>
                        <strong :class="move.after < 0 ? 'text-rose-700' : 'text-slate-900'" x-text="taka(move.after)"></strong>
                    </span>
                </div>
            </template>
            <p x-show="moves.some(m => m.after < 0)" class="text-sm text-rose-700">টাকা কম পড়ছে। Account বা পরিমাণ আরেকবার দেখুন।</p>
        </div>
    @endunless

    {{-- Stays in reach while the form scrolls: above the phone's bottom bar on
         a page, at the foot of the sheet in a pop-up. --}}
    <div class="{{ $modal ? 'bottom-0' : 'bottom-14 md:bottom-0' }} sticky z-20 -mx-1 flex flex-wrap items-center gap-2 border-t border-gray-100 bg-white px-1 py-3">
        @if ($modal)
            <button type="button" x-on:click="$dispatch('close-entry')" class="btn btn-quiet">Cancel</button>
        @elseif ($transaction->exists)
            <a href="{{ $returnTo ?: route('money.transactions.index') }}" class="btn btn-quiet">Cancel</a>
        @endif

        @unless ($transaction->exists || $modal)
            <button type="submit" name="save_and_new" value="1" :aria-disabled="busy" class="btn btn-secondary">
                <i class="fas fa-plus"></i><span class="sr-only sm:not-sr-only">Save করে আরেকটা</span>
            </button>
        @endunless

        <button type="submit" :aria-disabled="busy" class="btn btn-primary flex-1">
            <i class="fas" :class="busy ? 'fa-spinner fa-spin' : 'fa-check'"></i>
            @if ($transaction->exists)
                <span x-text="busy ? 'Save হচ্ছে…' : 'পরিবর্তন Save করুন'">পরিবর্তন Save করুন</span>
            @else
                <span x-text="busy ? 'Save হচ্ছে…' : saveLabel">Save করুন</span>
            @endif
        </button>
    </div>
</form>
