@extends('layout.app')

@section('meta-information')
    <title>Recurring</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';
        $value = fn (string $key, $default = '') => old($key, $editing?->{$key} ?? $default);
        $today = now()->toDateString();
    @endphp

    <div x-data="{ open: {{ $editing || $errors->any() ? 'true' : 'false' }}, type: @js($value('type', 'expense')) }">
        @php
            $active = $items->where('is_active', true);
            // Everything restated per month, so weekly and yearly lines compare.
            $perMonth = fn (array $types) => $active->whereIn('type', $types)->sum(fn ($i) => (float) $i->amount
                * (['weekly' => 52 / 12, 'monthly' => 1, 'yearly' => 1 / 12][$i->frequency] ?? 1));
        @endphp

        <x-money.hero title="Recurring entries" subtitle="বাসা ভাড়া, bill, salary — যা বারবার আসে" icon="fa-repeat" color="brand"
            :stats="[
                ['Coming in each month', taka($perMonth(['income'])), 'in'],
                ['Going out each month', taka($perMonth(['expense'])), 'out'],
                ['Due now', $active->filter(fn ($i) => $i->next_date->toDateString() <= $today)->count(), 'accent'],
                ['Active', $active->count(), 'plain'],
            ]">
            <x-slot:actions>
                <button type="button" @click="open = !open" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800"><i class="fas fa-plus"></i>New</button>
            </x-slot:actions>
        </x-money.hero>

        <div x-show="open" x-cloak class="mb-4">
            <x-money.card :title="$editing ? 'Edit recurring entry' : 'New recurring entry'">
                <form method="POST"
                    action="{{ $editing ? route('money.recurring.update', $editing) : route('money.recurring.store') }}"
                    class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    @if ($editing) @method('PUT') @endif

                    @if ($errors->any())
                        <p class="sm:col-span-2 text-xs text-rose-600">{{ $errors->first() }}</p>
                    @endif

                    <div>
                        <label for="recurring-index-type" class="{{ $label }}">Type</label>
                        <select id="recurring-index-type" name="type" x-model="type" class="{{ $input }}">
                            @foreach (\App\Models\Money\Transaction::TYPES as $key => $name)
                                <option value="{{ $key }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="recurring-index-title" class="{{ $label }}">Description</label>
                        <input id="recurring-index-title" name="title" required maxlength="255" value="{{ $value('title') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="recurring-index-amount" class="{{ $label }}">Amount</label>
                        <input id="recurring-index-amount" type="number" step="0.01" min="0.01" name="amount" required value="{{ $value('amount') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="recurring-index-account_id" class="{{ $label }}">Account</label>
                        <select id="recurring-index-account_id" name="account_id" required class="{{ $input }}">
                            <option value="">Select account…</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected($value('account_id') == $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="type === 'transfer'" x-cloak>
                        <label for="recurring-index-to_account_id" class="{{ $label }}">To account</label>
                        <select id="recurring-index-to_account_id" name="to_account_id" :disabled="type !== 'transfer'" class="{{ $input }}">
                            <option value="">Select account…</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected($value('to_account_id') == $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach (['expense', 'income'] as $kind)
                        <div x-show="type === '{{ $kind }}'" x-cloak>
                            <label for="recurring-index-category_id-{{ $kind }}" class="{{ $label }}">Category</label>
                            <select id="recurring-index-category_id-{{ $kind }}" name="category_id" :disabled="type !== '{{ $kind }}'" class="{{ $input }}">
                                <option value="">Select category…</option>
                                @foreach ($categories->where('type', $kind) as $category)
                                    <option value="{{ $category->id }}" @selected($value('category_id') == $category->id)>{{ $category->fullName() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div x-show="['lend', 'borrow', 'collect', 'repay'].includes(type)" x-cloak>
                        <label for="recurring-index-person_id" class="{{ $label }}">Person</label>
                        <select id="recurring-index-person_id" name="person_id" :disabled="!['lend', 'borrow', 'collect', 'repay'].includes(type)" class="{{ $input }}">
                            <option value="">Select person…</option>
                            @foreach ($people as $person)
                                <option value="{{ $person->id }}" @selected($value('person_id') == $person->id)>{{ $person->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="recurring-index-frequency" class="{{ $label }}">Repeats</label>
                        <select id="recurring-index-frequency" name="frequency" class="{{ $input }}">
                            @foreach (\App\Models\Money\Recurring::FREQUENCIES as $key => $name)
                                <option value="{{ $key }}" @selected($value('frequency', 'monthly') === $key)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="recurring-index-start_date" class="{{ $label }}">First due date</label>
                        <input id="recurring-index-start_date" type="date" name="start_date" required
                            value="{{ old('start_date', $editing?->start_date->toDateString() ?? $today) }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="recurring-index-fee" class="{{ $label }}">Charge / fee</label>
                        <input id="recurring-index-fee" type="number" step="0.01" min="0" name="fee" value="{{ (float) $value('fee', 0) ?: '' }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="recurring-index-vat" class="{{ $label }}">VAT</label>
                        <input id="recurring-index-vat" type="number" step="0.01" min="0" name="vat" value="{{ (float) $value('vat', 0) ?: '' }}" class="{{ $input }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="recurring-index-note" class="{{ $label }}">Note</label>
                        <input id="recurring-index-note" name="note" maxlength="2000" value="{{ $value('note') }}" class="{{ $input }}">
                    </div>

                    @if ($editing)
                        <label class="sm:col-span-2 flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="is_active" value="1" @checked($editing->is_active)> Active
                        </label>
                    @endif

                    <div class="sm:col-span-2 flex gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800">Save</button>
                        @if ($editing)
                            <a href="{{ route('money.recurring.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-semibold text-gray-700">Cancel</a>
                        @endif
                    </div>
                </form>
            </x-money.card>
        </div>

        @if ($items->isEmpty())
            <x-money.card>
                <x-money.empty icon="fa-repeat" title="Nothing repeats yet"
                    message="Add rent or a monthly bill once, then post it with one tap when it comes due." />
            </x-money.card>
        @else
            <ul class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                @foreach ($items as $item)
                    @php
                        $isDue = $item->is_active && $item->next_date->toDateString() <= $today;
                        $into = in_array($item->type, ['income', 'borrow', 'collect'], true);
                    @endphp
                    <li class="rounded-2xl border bg-white p-4 shadow-sm {{ $isDue ? 'border-rose-200' : 'border-gray-200' }} {{ $item->is_active ? '' : 'opacity-60' }}">
                        <div class="flex items-start gap-3">
                            <span class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $isDue ? 'bg-rose-50 text-rose-800' : 'bg-slate-100 text-slate-700' }}">
                                <span class="text-lg font-bold leading-none">{{ $item->next_date->format('d') }}</span>
                                <span class="text-[11px] font-semibold">{{ $item->next_date->format('M') }}</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <h2 class="truncate text-base font-bold text-slate-900">{{ $item->title }}</h2>
                                <p class="truncate text-xs text-slate-500">
                                    {{ collect([\App\Models\Money\Recurring::FREQUENCIES[$item->frequency] ?? $item->frequency, $item->category?->fullName(), $item->person?->name, $item->account?->name])->filter()->implode(' · ') }}
                                </p>
                                <p class="text-xs font-semibold {{ $isDue ? 'text-rose-700' : 'text-slate-600' }}">
                                    {{ $item->is_active ? ($isDue ? 'Due ' : 'Next ') . $item->next_date->format('d M Y') : 'Paused' }}
                                </p>
                            </div>
                            <p class="whitespace-nowrap text-lg font-bold tabular-nums {{ $item->type === 'transfer' ? 'text-slate-900' : ($into ? 'text-emerald-700' : 'text-rose-700') }}">{{ taka($item->amount) }}</p>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-2">
                            <span class="mr-auto"><x-money.type-badge :type="$item->type" /></span>
                            @if ($item->is_active)
                                @include('money.recurring._actions', ['item' => $item])
                            @endif
                            <a href="{{ route('money.recurring.index', ['edit' => $item->id]) }}" title="Edit" aria-label="Edit {{ $item->title }}"
                                class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-brand-50 hover:text-brand-700"><i class="fas fa-pen text-xs"></i></a>
                            <form method="POST" action="{{ route('money.recurring.destroy', $item) }}" data-confirm-delete>
                                @csrf @method('DELETE')
                                <button type="submit" title="Delete" aria-label="Delete {{ $item->title }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-600"><i class="fas fa-trash text-xs"></i></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
