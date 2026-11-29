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

        <x-money.hero title="নিয়মিত লেনদেন" subtitle="বাসা ভাড়া, bill, বেতন, যা বারবার আসে"
            :stats="[
                ['মাসে আসে (আন্দাজ)', taka($perMonth(['income'])), 'in'],
                ['মাসে যায় (আন্দাজ)', taka($perMonth(['expense'])), 'out'],
            ]">
            <x-slot:actions>
                <button type="button" data-write @click="open = !open" class="btn btn-primary"><i class="fas fa-plus"></i>যোগ করুন</button>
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
                        <label for="recurring-index-type" class="field-label">Type</label>
                        <select id="recurring-index-type" name="type" x-model="type" class="field">
                            @foreach (\App\Models\Money\Transaction::TYPES as $key => $name)
                                <option value="{{ $key }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="recurring-index-title" class="field-label">Description</label>
                        <input id="recurring-index-title" name="title" required maxlength="255" value="{{ $value('title') }}" class="field">
                    </div>
                    <div>
                        <label for="recurring-index-amount" class="field-label">Amount</label>
                        <input id="recurring-index-amount" type="number" step="0.01" min="0.01" name="amount" required value="{{ $value('amount') }}" class="field">
                    </div>
                    <div>
                        <label for="recurring-index-account_id" class="field-label">Account</label>
                        <select id="recurring-index-account_id" name="account_id" required class="field">
                            <option value="">Select account…</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected($value('account_id') == $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="type === 'transfer'" x-cloak>
                        <label for="recurring-index-to_account_id" class="field-label">To account</label>
                        <select id="recurring-index-to_account_id" name="to_account_id" :disabled="type !== 'transfer'" class="field">
                            <option value="">Select account…</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected($value('to_account_id') == $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach (['expense', 'income'] as $kind)
                        <div x-show="type === '{{ $kind }}'" x-cloak>
                            <label for="recurring-index-category_id-{{ $kind }}" class="field-label">Category</label>
                            <select id="recurring-index-category_id-{{ $kind }}" name="category_id" :disabled="type !== '{{ $kind }}'" class="field">
                                <option value="">Select category…</option>
                                @foreach ($categories->where('type', $kind) as $category)
                                    <option value="{{ $category->id }}" @selected($value('category_id') == $category->id)>{{ $category->fullName() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div x-show="['lend', 'borrow', 'collect', 'repay'].includes(type)" x-cloak>
                        <label for="recurring-index-person_id" class="field-label">Person</label>
                        <select id="recurring-index-person_id" name="person_id" :disabled="!['lend', 'borrow', 'collect', 'repay'].includes(type)" class="field">
                            <option value="">Select person…</option>
                            @foreach ($people as $person)
                                <option value="{{ $person->id }}" @selected($value('person_id') == $person->id)>{{ $person->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="recurring-index-frequency" class="field-label">Repeats</label>
                        <select id="recurring-index-frequency" name="frequency" class="field">
                            @foreach (\App\Models\Money\Recurring::FREQUENCIES as $key => $name)
                                <option value="{{ $key }}" @selected($value('frequency', 'monthly') === $key)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="recurring-index-start_date" class="field-label">First due date</label>
                        <input id="recurring-index-start_date" type="date" name="start_date" required
                            value="{{ old('start_date', $editing?->start_date->toDateString() ?? $today) }}" class="field">
                    </div>
                    <div>
                        <label for="recurring-index-fee" class="field-label">Charge / fee</label>
                        <input id="recurring-index-fee" type="number" step="0.01" min="0" name="fee" value="{{ (float) $value('fee', 0) ?: '' }}" class="field">
                    </div>
                    <div>
                        <label for="recurring-index-vat" class="field-label">VAT</label>
                        <input id="recurring-index-vat" type="number" step="0.01" min="0" name="vat" value="{{ (float) $value('vat', 0) ?: '' }}" class="field">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="recurring-index-note" class="field-label">Note</label>
                        <input id="recurring-index-note" name="note" maxlength="2000" value="{{ $value('note') }}" class="field">
                    </div>

                    @if ($editing)
                        <label class="sm:col-span-2 flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="is_active" value="1" @checked($editing->is_active)> Active
                        </label>
                    @endif

                    <div class="sm:col-span-2 flex gap-2">
                        <button type="submit" class="btn btn-primary flex-1">Save</button>
                        @if ($editing)
                            <a href="{{ route('money.recurring.index') }}" class="btn btn-secondary">Cancel</a>
                        @endif
                    </div>
                </form>
            </x-money.card>
        </div>

        <p class="mb-3 text-sm text-slate-600">কিছুই নিজে থেকে লেখা হয় না। সময় হলে পরিমাণ দেখে Post চাপুন। আগে Post করলে আজকের তারিখে লেখা হয়।</p>

        @if ($items->isEmpty())
            <x-money.card>
                <x-money.empty icon="fa-repeat" title="কিছু যোগ করা নেই"
                    message="বাসা ভাড়া বা মাসের bill একবার যোগ করুন, সময় হলে এক চাপে লিখে ফেলুন।" />
            </x-money.card>
        @else
            @php
                $sections = [
                    'এখন বাকি' => $items->filter(fn ($i) => $i->is_active && $i->next_date->toDateString() <= $today),
                    'সামনে আসছে' => $items->filter(fn ($i) => $i->is_active && $i->next_date->toDateString() > $today),
                    'বন্ধ রাখা' => $items->where('is_active', false),
                ];
            @endphp
            @foreach (array_filter($sections, fn ($group) => $group->isNotEmpty()) as $heading => $group)
                <div class="section-head mt-4"><h2>{{ $heading }}</h2></div>
                <ul class="grid grid-cols-1 gap-2 lg:grid-cols-2">
                    @foreach ($group as $item)
                        @php
                            $isDue = $item->is_active && $item->next_date->toDateString() <= $today;
                            $into = in_array($item->type, ['income', 'borrow', 'collect'], true);
                        @endphp
                        <li class="surface p-3 {{ $isDue ? '!border-amber-300 bg-amber-50' : '' }} {{ $item->is_active ? '' : 'opacity-60' }}">
                            <div class="flex items-start gap-3">
                                <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-gray-100 text-slate-700">
                                    <span class="text-lg font-bold leading-none">{{ $item->next_date->format('d') }}</span>
                                    <span class="text-xs">{{ $item->next_date->format('M') }}</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="break-words text-sm font-semibold text-slate-900">{{ $item->title }}</h3>
                                    <p class="break-words text-xs text-slate-500">
                                        {{ collect([\App\Models\Money\Recurring::FREQUENCIES[$item->frequency] ?? $item->frequency, $item->category?->fullName(), $item->person?->name, $item->account?->name])->filter()->implode(' · ') }}
                                    </p>
                                </div>
                                <x-money.amount :value="$item->amount" :sign="$item->type === 'transfer' ? 'none' : ($into ? 'in' : 'out')" class="text-base font-bold" />
                            </div>

                            <div class="mt-2 border-t border-gray-100 pt-2">
                                @if ($item->is_active)
                                    @include('money.recurring._actions', ['item' => $item])
                                @endif
                                <div class="mt-1 flex items-center gap-1">
                                    <span class="mr-auto text-sm text-slate-600">{{ __('terms.'.$item->type) }}</span>
                                    <a href="{{ route('money.recurring.index', ['edit' => $item->id]) }}" title="Edit" aria-label="Edit {{ $item->title }}" class="icon-btn"><i class="fas fa-pen text-sm"></i></a>
                                    <form method="POST" action="{{ route('money.recurring.destroy', $item) }}" data-confirm-delete="আগে লেখা লেনদেনগুলো থেকে যাবে।">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Delete" aria-label="Delete {{ $item->title }}" class="icon-btn hover:text-rose-700"><i class="fas fa-trash text-sm"></i></button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        @endif
    </div>
@endsection
