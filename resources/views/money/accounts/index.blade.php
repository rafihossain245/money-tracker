@extends('layout.app')

@section('meta-information')
    <title>Accounts</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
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
        open: {{ $errors->any() ? 'true' : 'false' }},
        form: @js($initial),
        blank: @js($initial),
        openCreate() { this.form = { ...this.blank, id: null }; this.open = true },
        openEdit(account) { this.form = { ...account }; this.open = true },
    }">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Accounts</h1>
                <p class="text-sm text-gray-500">Every wallet money passes through</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('money.accounts.recalculate') }}">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        title="Rebuild every balance from the transactions">
                        <i class="fas fa-rotate"></i>Recalculate
                    </button>
                </form>
                <button type="button" x-on:click="openCreate()"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                    <i class="fas fa-plus"></i>Add account
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
            <x-money.stat label="Counted toward total" :value="taka($counted)" icon="fa-wallet" tone="emerald"
                sub="Spendable balance" />
            <x-money.stat label="Parked elsewhere" :value="taka($parked)" icon="fa-lock" tone="amber"
                sub="Investments and money held by others" />
            <x-money.stat label="Everything" :value="taka($counted + $parked)" icon="fa-sack-dollar" tone="slate" />
        </div>

        <x-money.card :padded="false">
            @forelse ($accounts as $account)
                <div class="group flex flex-wrap items-center gap-3 px-5 py-3.5 border-b border-gray-50 last:border-0 hover:bg-gray-50/80 transition {{ $account->is_active ? '' : 'opacity-60' }}">
                    <a href="{{ route('money.accounts.ledger', $account) }}"
                        aria-label="View transactions for {{ $account->name }}"
                        class="flex min-w-0 flex-1 flex-wrap items-center gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                        <span class="w-10 h-10 rounded-lg flex items-center justify-center text-white shrink-0"
                            style="background: {{ $account->displayColor() }}">
                            <i class="fas {{ $account->displayIcon() }}"></i>
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-gray-900 group-hover:text-emerald-700">{{ $account->name }}</span>
                                @unless ($account->is_active)
                                    <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[11px] font-semibold">Inactive</span>
                                @endunless
                                @unless ($account->include_in_total)
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold">Not counted</span>
                                @endunless
                            </div>
                            <p class="text-xs text-gray-500">
                                {{ $account->typeLabel() }}
                                @if ($account->account_number) · {{ $account->account_number }} @endif
                                · opened at {{ taka($account->opening_balance) }}
                            </p>
                        </div>

                        <p class="text-base font-bold {{ (float) $account->current_balance < 0 ? 'text-rose-600' : 'text-gray-900' }} whitespace-nowrap">
                            {{ taka($account->current_balance) }}
                        </p>
                    </a>

                    <div class="flex items-center gap-1 shrink-0">
                        <a href="{{ route('money.accounts.ledger', $account) }}"
                            class="w-8 h-8 rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center"
                            title="View transactions" aria-label="View transactions for {{ $account->name }}"><i class="fas fa-list text-xs"></i></a>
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
                            class="w-8 h-8 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center"
                            title="Edit"><i class="fas fa-pen text-xs"></i></button>
                        <form method="POST" action="{{ route('money.accounts.destroy', $account) }}" data-confirm-delete
                            data-confirm-delete-message="Accounts with transactions are deactivated instead of deleted.">
                            @csrf @method('DELETE')
                            <button type="submit"
                                class="w-8 h-8 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center"
                                title="Delete"><i class="fas fa-trash text-xs"></i></button>
                        </form>
                    </div>
                </div>
            @empty
                <x-money.empty icon="fa-wallet" title="No accounts yet"
                    message="Start with the ones from the notebook: Cash, DBBL, bKash, Invest, and any balance parked with family." />
            @endforelse
        </x-money.card>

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
                            class="mt-0.5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-500">
                        <span class="text-xs text-gray-700">
                            <span class="font-semibold block">Count in my total</span>
                            Turn this off for investments or money held by someone else.
                        </span>
                    </label>

                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                            class="mt-0.5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-500">
                        <span class="text-xs text-gray-700">
                            <span class="font-semibold block">Active</span>
                            Inactive accounts stay in reports but stop appearing in the entry form.
                        </span>
                    </label>
                </div>

                <div class="mt-5 flex items-center gap-2">
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">Save</button>
                    <button type="button" x-on:click="open = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</button>
                </div>
            </form>
        </x-money.modal>
    </div>
@endsection
