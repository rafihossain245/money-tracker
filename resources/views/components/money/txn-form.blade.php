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
])

@php
    $currentType = old('type', $transaction->type ?: 'expense');
    $currentDate = old('txn_date', optional($transaction->txn_date)->format('Y-m-d') ?: now()->toDateString());
    $labelClass = 'block text-xs font-semibold text-gray-700 mb-1';
    $inputClass = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data"
    x-data="{
        type: @js($currentType),
        get isTransfer() { return this.type === 'transfer' },
        get needsPerson() { return ['lend', 'borrow', 'collect', 'repay'].includes(this.type) },
        get isIncome() { return this.type === 'income' },
        get isExpense() { return this.type === 'expense' },
        get moneyIn() { return ['income', 'borrow', 'collect'].includes(this.type) },
        get accountLabel() {
            if (this.isTransfer) return 'From account';
            return this.moneyIn ? 'Received into' : 'Paid from';
        },
    }">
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

    {{-- Type picker. A grid of tiles rather than a dropdown, because the type
         decides the shape of the whole form and needs to be obvious. --}}
    <div>
        <label class="{{ $labelClass }}">What happened?</label>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach ($types as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type" class="peer sr-only">
                    <span class="block text-center px-2 py-2 rounded-lg border border-gray-200 text-xs font-semibold text-gray-600
                                 hover:border-emerald-300 hover:bg-emerald-50/50
                                 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 peer-checked:ring-1 peer-checked:ring-emerald-300 transition">
                        {{ \Illuminate\Support\Str::before($label, ' (') }}
                    </span>
                </label>
            @endforeach
        </div>
        @error('type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="money-txn-form-amount" class="{{ $labelClass }}">Amount <span class="text-rose-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                <input id="money-txn-form-amount" type="number" step="0.01" min="0.01" name="amount" required autofocus
                    value="{{ old('amount', $transaction->amount ? rtrim(rtrim((string) $transaction->amount, '0'), '.') : '') }}"
                    class="{{ $inputClass }} pl-7 text-base font-semibold" placeholder="0">
            </div>
            @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="money-txn-form-txn_date" class="{{ $labelClass }}">Date <span class="text-rose-500">*</span></label>
            <input id="money-txn-form-txn_date" type="date" name="txn_date" required value="{{ $currentDate }}" class="{{ $inputClass }}">
            @error('txn_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="mt-4">
        <label for="money-txn-form-title" class="{{ $labelClass }}">Description <span class="text-rose-500">*</span></label>
        <input id="money-txn-form-title" type="text" name="title" required maxlength="255" value="{{ old('title', $transaction->title) }}"
            class="{{ $inputClass }}" placeholder="e.g. আরিফ ভাইকে দেওয়া হয়েছে">
        @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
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

        {{-- Transfers only. Disabled when hidden so it never submits a stale id. --}}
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

        <div x-show="isExpense" x-cloak>
            <label for="money-txn-form-category_id" class="{{ $labelClass }}">Expense category <span class="text-rose-500">*</span></label>
            <select id="money-txn-form-category_id" name="category_id" x-bind:disabled="!isExpense" class="{{ $inputClass }}">
                <option value="">Select category…</option>
                @foreach ($expenseCategories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $transaction->category_id) == $category->id)>
                        {{ $category->fullName() }}
                    </option>
                @endforeach
            </select>
            @error('category_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div x-show="isIncome" x-cloak>
            <label for="money-txn-form-category_id-2" class="{{ $labelClass }}">Income category <span class="text-rose-500">*</span></label>
            <select id="money-txn-form-category_id-2" name="category_id" x-bind:disabled="!isIncome" class="{{ $inputClass }}">
                <option value="">Select category…</option>
                @foreach ($incomeCategories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $transaction->category_id) == $category->id)>
                        {{ $category->fullName() }}
                    </option>
                @endforeach
            </select>
            @error('category_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div x-show="needsPerson" x-cloak>
            <label for="money-txn-form-person_id" class="{{ $labelClass }}">Person <span class="text-rose-500">*</span></label>
            <select id="money-txn-form-person_id" name="person_id" x-bind:disabled="!needsPerson" class="{{ $inputClass }}">
                <option value="">Select person…</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}" @selected(old('person_id', $transaction->person_id) == $person->id)>
                        {{ $person->name }}
                    </option>
                @endforeach
            </select>
            @error('person_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            <p class="mt-1 text-[11px] text-gray-500">
                Not listed? <a href="{{ route('money.people.index') }}" class="text-emerald-700 font-semibold hover:underline">Add a person</a>
            </p>
        </div>

        <div x-show="type === 'lend' || type === 'borrow'" x-cloak>
            <label for="money-txn-form-due_date" class="{{ $labelClass }}">ফেরতের তারিখ <span class="font-normal text-gray-500">(optional)</span></label>
            <input id="money-txn-form-due_date" type="date" name="due_date" x-bind:disabled="type !== 'lend' && type !== 'borrow'"
                value="{{ old('due_date', optional($transaction->due_date)->format('Y-m-d')) }}" class="{{ $inputClass }}">
            @error('due_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="money-txn-form-fee" class="{{ $labelClass }}">Charge / fee <span class="font-normal text-gray-500">(optional)</span></label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                <input id="money-txn-form-fee" type="number" step="0.01" min="0" name="fee"
                    value="{{ old('fee', (float) $transaction->fee ?: '') }}"
                    class="{{ $inputClass }} pl-7" placeholder="0">
            </div>
            <p class="mt-1 text-[11px] text-gray-500">Bank or mobile-banking charge; deducted from this account.</p>
            @error('fee')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="money-txn-form-vat" class="{{ $labelClass }}">VAT <span class="font-normal text-gray-500">(optional)</span></label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                <input id="money-txn-form-vat" type="number" step="0.01" min="0" name="vat"
                    value="{{ old('vat', (float) $transaction->vat ?: '') }}"
                    class="{{ $inputClass }} pl-7" placeholder="0">
            </div>
            <p class="mt-1 text-[11px] text-gray-500">Enter the actual VAT charged; deducted separately from this account.</p>
            @error('vat')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
    </div>

    @unless ($compact)
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="money-txn-form-reference" class="{{ $labelClass }}">Reference</label>
                <input id="money-txn-form-reference" type="text" name="reference" maxlength="255" value="{{ old('reference', $transaction->reference) }}"
                    class="{{ $inputClass }}" placeholder="TrxID, cheque no…">
            </div>
            <div>
                <label for="money-txn-form-attachment" class="{{ $labelClass }}">Receipt</label>
                <input id="money-txn-form-attachment" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"
                    class="w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700 file:text-xs file:font-semibold hover:file:bg-gray-200">
                @if ($transaction->attachment)
                    <a href="{{ route('money.transactions.attachment', $transaction) }}" target="_blank"
                        class="mt-1 inline-block text-[11px] text-emerald-700 font-semibold hover:underline">View current file</a>
                @endif
                @error('attachment')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>
    @endunless

    <div class="mt-4">
        <label for="money-txn-form-note" class="{{ $labelClass }}">Note</label>
        <textarea id="money-txn-form-note" name="note" rows="2" class="{{ $inputClass }}"
            placeholder="যেকোনো বাড়তি তথ্য…">{{ old('note', $transaction->note) }}</textarea>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-2">
        <button type="submit"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
            <i class="fas fa-check"></i>Save entry
        </button>

        @if ($transaction->exists)
            <a href="{{ $returnTo ?: route('money.transactions.index') }}"
                class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</a>
        @else
            <button type="submit" name="save_and_new" value="1"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-emerald-300 text-emerald-700 text-sm font-semibold hover:bg-emerald-50">
                <i class="fas fa-plus"></i>Save &amp; add another
            </button>
        @endif
    </div>
</form>
