{{-- The accounts: full rows on the overview, a switcher above one statement.
     Also holds the add/edit dialog. Needs $accounts, $types and $selected. --}}
@php
    // On a validation failure the dialog reopens with what was typed.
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
    $label = 'field-label';
    $input = 'field';
    $running = $accounts->where('is_active', true);
    $available = (float) $running->where('include_in_total', true)->sum('current_balance');
    $all = (float) $running->sum('current_balance');
    $asForm = fn ($account) => [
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
    ];
@endphp

<div x-data="{
        open: {{ $errors->any() && old('name') !== null ? 'true' : 'false' }},
        form: @js($initial),
        blank: @js($initial),
        openCreate() { this.form = { ...this.blank, id: null }; this.open = true },
        openEdit(account) { this.form = { ...account }; this.open = true },
    }" x-on:edit-account.window="openEdit($event.detail)">

    @if ($selected === null)
        <x-money.hero title="আমার account" :stats="[
            [__('terms.available'), taka($available), 'plain'],
            [__('terms.excluded'), taka($all - $available), 'plain'],
            [__('terms.all_active'), taka($all), 'plain'],
        ]">
            <x-slot:actions>
                <button type="button" data-write x-on:click="openCreate()" class="btn btn-primary"><i class="fas fa-plus"></i>Account যোগ</button>
                <form method="POST" action="{{ route('money.accounts.recalculate') }}">
                    @csrf
                    <button type="submit" title="সব লেনদেন থেকে balance আবার হিসাব করুন" aria-label="Recalculate balances" class="btn btn-secondary !px-3"><i class="fas fa-rotate"></i></button>
                </form>
            </x-slot:actions>
        </x-money.hero>
        <p class="-mt-2 mb-3 text-xs text-slate-600">যে account “হিসাবে ধরা” আছে, শুধু সেগুলোই ব্যবহারযোগ্য টাকায় যোগ হয়।</p>

        @if ($accounts->isEmpty())
            <x-money.card class="mb-4">
                <x-money.empty icon="fa-wallet" title="এখনো কোনো account নেই"
                    message="খাতায় যা আছে তা দিয়ে শুরু করুন: Cash, bank, bKash, কারো কাছে রাখা টাকা।" />
            </x-money.card>
        @else
            <ul class="mb-5 grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($accounts as $account)
                    <li class="surface flex items-center gap-1 pr-1 {{ $account->is_active ? '' : 'opacity-60' }}">
                        <a href="{{ route('money.accounts.ledger', $account) }}" aria-label="View transactions for {{ $account->name }}"
                            class="flex min-h-16 min-w-0 flex-1 items-center gap-3 rounded-l-2xl py-2 pl-3 hover:bg-gray-50">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white" style="background: {{ $account->displayColor() }}"><i class="fas {{ $account->displayIcon() }}"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block break-words text-sm font-semibold text-slate-900">{{ $account->name }}</span>
                                <span class="block text-xs text-slate-500">{{ $account->typeLabel() }}@unless ($account->include_in_total) · <span class="font-semibold text-amber-700">{{ __('terms.not_counted') }}</span>@endunless
                                    @unless ($account->is_active) · বন্ধ @endunless</span>
                                <x-money.amount :value="$account->current_balance" class="block text-base font-bold {{ (float) $account->current_balance < 0 ? 'text-rose-700' : 'text-slate-900' }}" />
                            </span>
                        </a>
                        <div x-data="{ menu: false }" class="relative shrink-0" x-on:keydown.escape="menu = false">
                            <button type="button" data-write x-on:click="menu = !menu" :aria-expanded="menu" aria-label="{{ $account->name }} এর আরও কাজ" class="icon-btn"><i class="fas fa-ellipsis-vertical"></i></button>
                            <div x-show="menu" x-cloak x-on:click.outside="menu = false" class="absolute right-0 top-11 z-20 w-44 rounded-xl border border-gray-200 bg-white p-1 shadow-lg">
                                <button type="button" x-on:click="menu = false; openEdit(@js($asForm($account)))" aria-label="Edit {{ $account->name }}"
                                    class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-slate-800 hover:bg-gray-100"><i class="fas fa-pen w-4"></i>Edit</button>
                                <form method="POST" action="{{ route('money.accounts.destroy', $account) }}"
                                    data-confirm-delete="লেনদেন থাকলে account মোছে না, বন্ধ হয়ে যায়।">
                                    @csrf @method('DELETE')
                                    <button type="submit" aria-label="Delete {{ $account->name }}" class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-rose-700 hover:bg-rose-50"><i class="fas fa-trash w-4"></i>Delete</button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        <nav aria-label="Accounts" class="scroll-x mb-3">
            <a href="{{ route('money.accounts.index') }}" class="chip"><i class="fas fa-layer-group text-xs"></i>সব account</a>
            @foreach ($accounts as $account)
                @php $on = $selected === $account->id; @endphp
                <a href="{{ $on ? route('money.accounts.index') : route('money.accounts.ledger', $account) }}"
                    aria-label="View transactions for {{ $account->name }}" @if ($on) aria-current="true" @endif
                    class="chip {{ $on ? 'chip-on' : '' }}"><span class="h-2 w-2 rounded-full" style="background: {{ $account->displayColor() }}"></span>{{ $account->name }}</a>
            @endforeach
        </nav>
    @endif

    <x-money.modal title-expr="form.id ? 'Edit account' : 'Add account'">
        <form method="POST"
            x-bind:action="form.id ? '{{ url('accounts') }}/' + form.id : '{{ route('money.accounts.store') }}'">
            @csrf
            <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="accounts-index-name" class="{{ $label }}">নাম</label>
                    <input id="accounts-index-name" type="text" name="name" required x-model="form.name" class="{{ $input }}"
                        placeholder="DBBL / Cash / bKash / Abbu SB">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="accounts-index-type" class="{{ $label }}">ধরন</label>
                    <select id="accounts-index-type" name="type" required x-model="form.type" class="{{ $input }}">
                        @foreach ($types as $value => $text)
                            <option value="{{ $value }}">{{ $text }}</option>
                        @endforeach
                    </select>
                    @error('type')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="accounts-index-account_number" class="{{ $label }}">Account নম্বর</label>
                    <input id="accounts-index-account_number" type="text" name="account_number" x-model="form.account_number" class="{{ $input }}">
                </div>

                <div>
                    <label for="accounts-index-opening_balance" class="{{ $label }}">শুরুর ব্যালেন্স</label>
                    <input id="accounts-index-opening_balance" type="number" step="0.01" name="opening_balance" x-model="form.opening_balance"
                        class="{{ $input }}" placeholder="0">
                    <p class="mt-1 text-[11px] text-gray-500">হিসাব লেখা শুরুর আগে এতে যা ছিল।</p>
                    @error('opening_balance')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="accounts-index-color" class="{{ $label }}">রং</label>
                    <input id="accounts-index-color" type="color" name="color" x-model="form.color"
                        class="h-11 w-full cursor-pointer rounded-xl border border-gray-300 px-1">
                </div>

                <div class="sm:col-span-2">
                    <label for="accounts-index-note" class="{{ $label }}">Note</label>
                    <textarea id="accounts-index-note" name="note" rows="2" x-model="form.note" class="{{ $input }}"></textarea>
                </div>

                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="include_in_total" value="1" x-model="form.include_in_total"
                        class="mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-500">
                    <span class="text-xs text-gray-700">
                        <span class="font-semibold block text-sm">ব্যবহারযোগ্য টাকায় ধরুন</span>
                        বিনিয়োগ বা অন্যের কাছে রাখা টাকা হলে তুলে দিন।
                    </span>
                </label>

                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                        class="mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-500">
                    <span class="text-xs text-gray-700">
                        <span class="font-semibold block text-sm">চালু আছে</span>
                        বন্ধ account report-এ থাকে, নতুন লেনদেনে আর আসে না।
                    </span>
                </label>
            </div>

            <div class="mt-5 flex items-center gap-2">
                <button type="submit"
                    class="btn btn-primary flex-1">Save</button>
                <button type="button" x-on:click="open = false"
                    class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </x-money.modal>
</div>
