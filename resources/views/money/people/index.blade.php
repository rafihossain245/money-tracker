@extends('layout.app')

@section('meta-information')
    <title>People</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';

        $initial = [
            'id' => null,
            'name' => old('name', ''),
            'phone' => old('phone', ''),
            'relation' => old('relation', ''),
            // Entered as a positive amount plus a direction, then combined into
            // one signed number by the controller.
            'opening_balance' => old('opening_balance', ''),
            'balance_direction' => old('balance_direction', 'receivable'),
            'note' => old('note', ''),
            'is_active' => (bool) old('is_active', true),
        ];
    @endphp

    <div x-data="{
        open: {{ $errors->any() ? 'true' : 'false' }},
        form: @js($initial),
        blank: @js($initial),
        openCreate() { this.form = { ...this.blank, id: null }; this.open = true },
        openEdit(person) { this.form = { ...person }; this.open = true },
    }">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-gray-900">People</h1>
                <p class="text-sm text-gray-500">কে কত পাবে, কাকে কত দিতে হবে</p>
            </div>
            <button type="button" x-on:click="openCreate()"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                <i class="fas fa-user-plus"></i>Add person
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
            <x-money.stat label="আমি পাবো" :value="taka($totals['receivable'])" icon="fa-hand-holding-dollar" tone="amber"
                sub="Lent out and not yet returned" />
            <x-money.stat label="আমি দিবো" :value="taka($totals['payable'])" icon="fa-file-invoice-dollar" tone="indigo"
                sub="Borrowed and still owed" />
            <x-money.stat label="Net position" :value="taka($totals['net'])" icon="fa-scale-balanced"
                :tone="$totals['net'] >= 0 ? 'emerald' : 'rose'"
                :sub="$totals['net'] >= 0 ? 'More owed to me' : 'I owe more than I am owed'" />
        </div>

        <x-money.card :padded="false">
            @forelse ($people as $person)
                <div class="flex flex-wrap items-center gap-3 px-5 py-3.5 border-b border-gray-50 last:border-0">
                    <span class="w-10 h-10 rounded-full bg-gray-100 text-gray-600 text-sm font-bold flex items-center justify-center shrink-0">
                        {{ mb_substr($person->name, 0, 1) }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <a href="{{ route('money.people.ledger', $person->id) }}"
                            class="text-sm font-semibold text-gray-900 hover:text-emerald-700 hover:underline">{{ $person->name }}</a>
                        <p class="text-xs text-gray-500">
                            {{ collect([$person->relation, $person->phone])->filter()->implode(' · ') ?: 'No details' }}
                        </p>
                    </div>

                    <div class="text-right">
                        @if (abs($person->balance) < 0.01)
                            <p class="text-sm font-semibold text-gray-500 whitespace-nowrap">Settled</p>
                        @else
                            <p class="text-base font-bold {{ $person->balance > 0 ? 'text-amber-700' : 'text-indigo-600' }} whitespace-nowrap">
                                {{ taka(abs($person->balance)) }}
                            </p>
                            <p class="text-[11px] font-semibold {{ $person->balance > 0 ? 'text-amber-700' : 'text-indigo-600' }}">
                                {{ $person->balance > 0 ? 'পাবো — they owe me' : 'দিবো — I owe them' }}
                            </p>
                        @endif
                    </div>

                    @php
                        // Pre-select whichever way the money is most likely to move next:
                        // they owe me → collecting it back, I owe them → paying it back.
                        $nextType = match (true) {
                            $person->balance > 0.001 => 'collect',
                            $person->balance < -0.001 => 'repay',
                            default => 'lend',
                        };
                    @endphp

                    <div class="flex items-center gap-1 shrink-0">
                        <a href="{{ route('money.transactions.create', ['type' => $nextType, 'person_id' => $person->id]) }}"
                            class="w-8 h-8 rounded-lg text-gray-500 hover:text-emerald-700 hover:bg-emerald-50 flex items-center justify-center"
                            title="Record a payment"><i class="fas fa-plus text-xs"></i></a>
                        <a href="{{ route('money.people.ledger', $person->id) }}"
                            class="w-8 h-8 rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center"
                            title="Ledger"><i class="fas fa-list text-xs"></i></a>
                        <button type="button"
                            x-on:click="openEdit(@js([
                                'id' => $person->id,
                                'name' => $person->name,
                                'phone' => $person->phone,
                                'relation' => $person->relation,
                                // Split back into a positive amount and a direction
                                // to match the two fields in the form.
                                'opening_balance' => abs((float) $person->opening_balance) ?: '',
                                'balance_direction' => (float) $person->opening_balance < 0 ? 'payable' : 'receivable',
                                'note' => $person->note,
                                'is_active' => (bool) $person->is_active,
                            ]))"
                            class="w-8 h-8 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center"
                            title="Edit"><i class="fas fa-pen text-xs"></i></button>
                        <form method="POST" action="{{ route('money.people.destroy', $person->id) }}" data-confirm-delete
                            data-confirm-delete-message="People with transactions are deactivated instead of deleted.">
                            @csrf @method('DELETE')
                            <button type="submit"
                                class="w-8 h-8 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center"
                                title="Remove"><i class="fas fa-trash text-xs"></i></button>
                        </form>
                    </div>
                </div>
            @empty
                <x-money.empty icon="fa-user-group" title="No people yet"
                    message="Add the people money moves between — আরিফ ভাই, আব্বু, মামা — then record lends and repayments against them." />
            @endforelse
        </x-money.card>

        <x-money.modal title-expr="form.id ? 'Edit person' : 'Add person'">
            <form method="POST"
                x-bind:action="form.id ? '{{ url('people') }}/' + form.id : '{{ route('money.people.store') }}'">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="people-index-name" class="{{ $label }}">Name <span class="text-rose-500">*</span></label>
                        <input id="people-index-name" type="text" name="name" required x-model="form.name" class="{{ $input }}"
                            placeholder="আরিফ ভাই">
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="people-index-relation" class="{{ $label }}">Relation</label>
                        <select id="people-index-relation" name="relation" x-model="form.relation" class="{{ $input }}">
                            <option value="">—</option>
                            @foreach ($relations as $relation)
                                <option value="{{ $relation }}">{{ $relation }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="people-index-phone" class="{{ $label }}">Phone</label>
                        <input id="people-index-phone" type="text" name="phone" x-model="form.phone" class="{{ $input }}">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="{{ $label }}">Opening balance</label>

                        {{-- Direction first, so the amount below is always typed
                             as a plain positive number. --}}
                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="balance_direction" value="receivable"
                                    x-model="form.balance_direction" class="peer sr-only">
                                <span class="flex items-center justify-center gap-1.5 px-2 py-2 rounded-lg border border-gray-200 text-xs font-semibold text-gray-600
                                             hover:border-amber-300 hover:bg-amber-50/50
                                             peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:text-amber-700 peer-checked:ring-1 peer-checked:ring-amber-300 transition">
                                    <i class="fas fa-hand-holding-dollar text-[10px]"></i>আমি পাবো
                                </span>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="balance_direction" value="payable"
                                    x-model="form.balance_direction" class="peer sr-only">
                                <span class="flex items-center justify-center gap-1.5 px-2 py-2 rounded-lg border border-gray-200 text-xs font-semibold text-gray-600
                                             hover:border-indigo-300 hover:bg-indigo-50/50
                                             peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-checked:ring-1 peer-checked:ring-indigo-300 transition">
                                    <i class="fas fa-file-invoice-dollar text-[10px]"></i>আমি দিবো
                                </span>
                            </label>
                        </div>

                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                            <input aria-label="Opening balance amount" type="number" step="0.01" min="0" name="opening_balance"
                                x-model="form.opening_balance" class="{{ $input }} pl-7" placeholder="0">
                        </div>

                        <p class="mt-1 text-[11px] text-gray-500">
                            Where the ledger starts, before any entry is recorded.
                            <span x-show="form.balance_direction === 'receivable'">They already owe you this much.</span>
                            <span x-show="form.balance_direction === 'payable'" x-cloak>You already owe them this much.</span>
                            Leave it at 0 if nothing is owed either way.
                        </p>
                        @error('opening_balance')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="people-index-note" class="{{ $label }}">Note</label>
                        <textarea id="people-index-note" name="note" rows="2" x-model="form.note" class="{{ $input }}"></textarea>
                    </div>

                    <label class="sm:col-span-2 flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                            class="rounded border-gray-300 text-emerald-700 focus:ring-emerald-500">
                        <span class="text-xs font-semibold text-gray-700">Active</span>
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
