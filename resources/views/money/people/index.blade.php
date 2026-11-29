@extends('layout.app')

@section('meta-information')
    <title>People</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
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
        <x-money.hero title="People" subtitle="কে কত পাবে, কাকে কত দিতে হবে" icon="fa-user-group" color="brand"
            :stats="[
                ['আমি পাবো', taka($totals['receivable']), 'in'],
                ['আমি দিবো', taka($totals['payable']), 'out'],
                ['Net position', taka($totals['net']), $totals['net'] >= 0 ? 'in' : 'out'],
                ['People', $people->count(), 'plain'],
            ]">
            <x-slot:actions>
                <button type="button" x-on:click="openCreate()" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800"><i class="fas fa-user-plus"></i>Add person</button>
            </x-slot:actions>
        </x-money.hero>

        @if ($people->isEmpty())
            <x-money.card>
                <x-money.empty icon="fa-user-group" title="No people yet"
                    message="Add the people money moves between — আরিফ ভাই, আব্বু, মামা — then record lends and repayments against them." />
            </x-money.card>
        @else
            <div x-data="{ q: '', side: 'all' }">
                <div class="mb-3 flex flex-wrap items-center gap-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm">
                    <div class="relative min-w-0 flex-1 basis-56">
                        <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input type="search" x-model="q" aria-label="Search people" placeholder="নাম দিয়ে খুঁজুন…"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-9 pr-3 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    </div>
                    <div class="flex overflow-hidden rounded-lg border border-gray-300" role="group" aria-label="Show">
                        @foreach (['all' => 'All', 'receivable' => 'পাবো', 'payable' => 'দিবো', 'settled' => 'Settled'] as $key => $name)
                            <button type="button" x-on:click="side = '{{ $key }}'" :aria-pressed="side === '{{ $key }}'"
                                :class="side === '{{ $key }}' ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-gray-50'"
                                class="h-10 border-r border-gray-200 px-3 text-xs font-semibold last:border-r-0">{{ $name }}</button>
                        @endforeach
                    </div>
                </div>

                <ul class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($people as $person)
                        @php
                            $kind = abs($person->balance) < 0.01 ? 'settled' : ($person->balance > 0 ? 'receivable' : 'payable');
                            // They owe me: collect it. I owe them: pay it back.
                            $nextType = ['receivable' => 'collect', 'payable' => 'repay', 'settled' => 'lend'][$kind];
                        @endphp
                        <li x-show="(side === 'all' || side === '{{ $kind }}') && @js(mb_strtolower($person->name)).includes(q.trim().toLowerCase())"
                            class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                            <a href="{{ route('money.people.ledger', $person->id) }}" class="flex items-center gap-3">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-lg font-bold text-white">{{ mb_substr($person->name, 0, 1) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-base font-bold text-slate-900">{{ $person->name }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ collect([$person->relation, $person->phone])->filter()->implode(' · ') ?: 'No details' }}</span>
                                </span>
                            </a>

                            <div class="mt-3 rounded-xl px-3 py-2 {{ ['receivable' => 'bg-amber-50', 'payable' => 'bg-indigo-50', 'settled' => 'bg-gray-50'][$kind] }}">
                                @if ($kind === 'settled')
                                    <p class="text-sm font-semibold text-slate-600">Settled</p>
                                    <p class="text-xl font-bold tabular-nums text-slate-400">{{ taka(0) }}</p>
                                @else
                                    <p class="text-xs font-semibold {{ $kind === 'receivable' ? 'text-amber-800' : 'text-indigo-800' }}">
                                        {{ $kind === 'receivable' ? 'পাবো — they owe me' : 'দিবো — I owe them' }}
                                    </p>
                                    <p class="text-xl font-bold tabular-nums {{ $kind === 'receivable' ? 'text-amber-800' : 'text-indigo-800' }}">{{ taka(abs($person->balance)) }}</p>
                                @endif
                            </div>

                            <div class="mt-3 flex items-center gap-1 border-t border-gray-100 pt-2">
                                <a href="{{ route('money.transactions.create', ['type' => $nextType, 'person_id' => $person->id]) }}"
                                    class="mr-auto inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:underline">
                                    <i class="fas fa-plus"></i>Record payment
                                </a>
                                <a href="{{ route('money.people.ledger', $person->id) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-gray-100 hover:text-slate-900"
                                    title="Ledger" aria-label="Ledger of {{ $person->name }}"><i class="fas fa-list text-xs"></i></a>
                                <button type="button"
                                    x-on:click="openEdit(@js([
                                        'id' => $person->id,
                                        'name' => $person->name,
                                        'phone' => $person->phone,
                                        'relation' => $person->relation,
                                        // Split back into a positive amount and a direction.
                                        'opening_balance' => abs((float) $person->opening_balance) ?: '',
                                        'balance_direction' => (float) $person->opening_balance < 0 ? 'payable' : 'receivable',
                                        'note' => $person->note,
                                        'is_active' => (bool) $person->is_active,
                                    ]))"
                                    class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-brand-50 hover:text-brand-700" title="Edit" aria-label="Edit {{ $person->name }}"><i class="fas fa-pen text-xs"></i></button>
                                <form method="POST" action="{{ route('money.people.destroy', $person->id) }}" data-confirm-delete
                                    data-confirm-delete-message="People with transactions are deactivated instead of deleted.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-600" title="Remove" aria-label="Remove {{ $person->name }}"><i class="fas fa-trash text-xs"></i></button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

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
                            class="rounded border-gray-300 text-brand-700 focus:ring-brand-500">
                        <span class="text-xs font-semibold text-gray-700">Active</span>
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
@endsection
