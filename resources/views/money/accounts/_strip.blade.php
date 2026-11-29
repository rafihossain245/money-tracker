{{-- Every account as a card. Choosing one shows its statement underneath;
     choosing it again returns to all transactions. Needs $accounts, $types and
     $selected (an account id or null). --}}
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';

        // On a validation failure the modal reopens with what was typed.
        $initial = [
            'id' => null,
            'name' => old('name', ''),
            'type' => old('type', 'cash'),
            'account_number' => old('account_number', ''),
            'opening_balance' => old('opening_balance', ''),
            'color' => old('color', '#16a34a'),
            'note' => old('note', ''),
            'sort_order' => old('sort_order', 0),
            'include_in_total' => (bool) old('include_in_total', true),
            'is_active' => (bool) old('is_active', true),
        ];
    @endphp

    <div x-data="{
        open: {{ $errors->any() && old('name') !== null ? 'true' : 'false' }},
        form: @js($initial),
        blank: @js($initial),
        openCreate() { this.form = { ...this.blank, id: null }; this.open = true },
        openEdit(account) { this.form = { ...account }; this.open = true },
    }">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <a href="{{ route('money.accounts.index') }}" @if (! $selected) aria-current="page" @endif
                class="inline-flex h-10 items-center gap-2 rounded-lg border px-3 text-sm font-semibold {{ $selected ? 'border-gray-300 bg-white text-slate-700 hover:bg-gray-50' : 'border-brand-200 bg-brand-50 text-brand-800' }}">
                <i class="fas fa-layer-group"></i>All accounts
            </a>
            <p class="text-sm text-slate-600">
                <strong class="text-slate-900">{{ taka($accounts->where('is_active', true)->sum('current_balance'), 2) }}</strong>
                in {{ $accounts->where('is_active', true)->count() }} accounts ·
                {{ taka($accounts->where('is_active', true)->where('include_in_total', true)->sum('current_balance'), 2) }} spendable
            </p>
            <div class="flex gap-2 sm:ml-auto">
                <button type="button" x-on:click="openCreate()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-700 px-3 text-sm font-semibold text-white hover:bg-brand-800">
                    <i class="fas fa-plus"></i>Add account
                </button>
                <form method="POST" action="{{ route('money.accounts.recalculate') }}">
                    @csrf
                    <button type="submit" title="Rebuild every balance from the transactions" aria-label="Recalculate balances"
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 bg-white text-slate-600 hover:bg-gray-50">
                        <i class="fas fa-rotate"></i>
                    </button>
                </form>
            </div>
        </div>

        @if ($accounts->isEmpty())
            <x-money.card class="mb-4">
                <x-money.empty icon="fa-wallet" title="No accounts yet"
                    message="Start with the ones from the notebook: Cash, DBBL, bKash, Invest, and any balance parked with family." />
            </x-money.card>
        @else
            <ul class="mb-4 grid grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-6">
                @foreach ($accounts as $account)
                    @php $on = $selected === $account->id; @endphp
                    <li class="group relative overflow-hidden rounded-xl border bg-white shadow-sm transition hover:shadow-md {{ $on ? 'border-brand-500 ring-2 ring-brand-200' : 'border-gray-200' }} {{ $account->is_active ? '' : 'opacity-60' }}">
                        <span aria-hidden="true" class="absolute inset-y-0 left-0 w-1" style="background: {{ $account->displayColor() }}"></span>

                        <a href="{{ $on ? route('money.accounts.index') : route('money.accounts.ledger', $account) }}"
                            aria-label="View transactions for {{ $account->name }}" @if ($on) aria-current="true" @endif
                            class="flex items-center gap-2 py-3 pl-3 pr-8 focus-visible:ring-2 focus-visible:ring-brand-500 sm:gap-3 sm:pl-4">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs text-white shadow-inner sm:h-11 sm:w-11 sm:rounded-xl sm:text-base"
                                style="background: {{ $account->displayColor() }}">
                                <i class="fas {{ $account->displayIcon() }}"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-[11px] font-semibold text-slate-500">
                                    {{ $account->typeLabel() }}@unless ($account->include_in_total) · <span class="text-amber-800">not counted</span>@endunless
                                </span>
                                <span class="block truncate text-sm font-bold text-slate-900">{{ $account->name }}</span>
                                <span class="block whitespace-nowrap text-xs font-bold tabular-nums sm:text-sm {{ (float) $account->current_balance < 0 ? 'text-rose-700' : 'text-slate-700' }}">
                                    {{ taka($account->current_balance, 2) }}
                                </span>
                            </span>
                        </a>

                        {{-- Always there on touch screens, on hover with a mouse. --}}
                        <div class="absolute right-1 top-1 flex flex-col gap-0.5 sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                            <button type="button"
                                x-on:click="openEdit(@js([
                                    'id' => $account->id,
                                    'name' => $account->name,
                                    'type' => $account->type,
                                    'account_number' => $account->account_number,
                                    'opening_balance' => (float) $account->opening_balance,
                                    'color' => $account->displayColor(),
                                    'note' => $account->note,
                                    'sort_order' => $account->sort_order,
                                    'include_in_total' => (bool) $account->include_in_total,
                                    'is_active' => (bool) $account->is_active,
                                ]))"
                                class="flex h-7 w-7 items-center justify-center rounded-md bg-white/90 text-slate-500 hover:text-brand-700"
                                title="Edit" aria-label="Edit {{ $account->name }}"><i class="fas fa-pen text-[11px]"></i></button>
                            <form method="POST" action="{{ route('money.accounts.destroy', $account) }}" data-confirm-delete
                                data-confirm-delete-message="Accounts with transactions are deactivated instead of deleted.">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="flex h-7 w-7 items-center justify-center rounded-md bg-white/90 text-slate-500 hover:text-rose-600"
                                    title="Delete" aria-label="Delete {{ $account->name }}"><i class="fas fa-trash text-[11px]"></i></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-money.modal title-expr="form.id ? 'Edit account' : 'Add account'">
            <form method="POST"
                x-bind:action="form.id ? '{{ url('accounts') }}/' + form.id : '{{ route('money.accounts.store') }}'">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="accounts-index-name" class="{{ $label }}">Name <span class="text-rose-500">*</span></label>
                        <input id="accounts-index-name" type="text" name="name" required x-model="form.name" class="{{ $input }}"
                            placeholder="DBBL / Cash / bKash / Abbu SB">
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="accounts-index-type" class="{{ $label }}">Type <span class="text-rose-500">*</span></label>
                        <select id="accounts-index-type" name="type" required x-model="form.type" class="{{ $input }}">
                            @foreach ($types as $value => $text)
                                <option value="{{ $value }}">{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="accounts-index-account_number" class="{{ $label }}">Account number</label>
                        <input id="accounts-index-account_number" type="text" name="account_number" x-model="form.account_number" class="{{ $input }}">
                    </div>

                    <div>
                        <label for="accounts-index-opening_balance" class="{{ $label }}">Opening balance</label>
                        <input id="accounts-index-opening_balance" type="number" step="0.01" name="opening_balance" x-model="form.opening_balance"
                            class="{{ $input }}" placeholder="0">
                        <p class="mt-1 text-[11px] text-gray-500">What was in it before tracking started.</p>
                        @error('opening_balance')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="accounts-index-color" class="{{ $label }}">Colour</label>
                        <input id="accounts-index-color" type="color" name="color" x-model="form.color"
                            class="w-full h-10 rounded-lg border border-gray-300 px-1 cursor-pointer">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="accounts-index-note" class="{{ $label }}">Note</label>
                        <textarea id="accounts-index-note" name="note" rows="2" x-model="form.note" class="{{ $input }}"></textarea>
                    </div>

                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="include_in_total" value="1" x-model="form.include_in_total"
                            class="mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-500">
                        <span class="text-xs text-gray-700">
                            <span class="font-semibold block">Count in my total</span>
                            Turn this off for investments or money held by someone else.
                        </span>
                    </label>

                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                            class="mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-500">
                        <span class="text-xs text-gray-700">
                            <span class="font-semibold block">Active</span>
                            Inactive accounts stay in reports but stop appearing in the entry form.
                        </span>
                    </label>
                </div>

                <div class="mt-5 flex items-center gap-2">
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800">Save</button>
                    <button type="button" x-on:click="open = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                </div>
            </form>
        </x-money.modal>
    </div>
