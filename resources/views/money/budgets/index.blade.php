@extends('layout.app')

@section('meta-information')
    <title>Budgets</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';
        $left = $totalBudget - $totalSpent;
    @endphp

    <div x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Budgets</h1>
                <p class="text-sm text-gray-500">How much each category is allowed this month</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" class="flex items-center gap-2">
                    <input type="month" name="month" value="{{ $month->format('Y-m') }}" aria-label="Month shown"
                        onchange="this.form.submit()" class="{{ $input }}">
                </form>

                <form method="POST" action="{{ route('money.budgets.copy-previous') }}">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        <i class="fas fa-copy"></i>Copy last month
                    </button>
                </form>

                <button type="button" x-on:click="open = true"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                    <i class="fas fa-plus"></i>Set budget
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
            <x-money.stat label="Budgeted" :value="taka($totalBudget)" icon="fa-bullseye" tone="indigo"
                :sub="$month->format('F Y')" />
            <x-money.stat label="Spent" :value="taka($totalSpent)" icon="fa-arrow-up" tone="rose"
                :sub="$totalBudget > 0 ? round($totalSpent / $totalBudget * 100) . '% of the plan' : 'No plan set'" />
            <x-money.stat label="{{ $left >= 0 ? 'Still available' : 'Over budget by' }}" :value="taka(abs($left))"
                icon="fa-scale-balanced" :tone="$left >= 0 ? 'emerald' : 'rose'" />
        </div>

        <x-money.card :padded="false">
            @forelse ($budgets as $budget)
                <div class="px-5 py-4 border-b border-gray-50 last:border-0">
                    <div class="flex flex-wrap items-center gap-3 mb-2">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0"
                            style="background: {{ $budget->category?->displayColor() ?? '#e11d48' }}"></span>
                        <p class="text-sm font-semibold text-gray-900 flex-1 truncate">
                            {{ $budget->category?->fullName() ?? 'Deleted category' }}
                        </p>

                        <p class="text-sm whitespace-nowrap">
                            <span class="{{ $budget->over ? 'text-rose-600 font-bold' : 'text-gray-900 font-semibold' }}">{{ taka($budget->spent) }}</span>
                            <span class="text-gray-500">/ {{ taka($budget->amount) }}</span>
                        </p>

                        <form method="POST" action="{{ route('money.budgets.destroy', $budget) }}" data-confirm-delete
                            data-confirm-delete-message="The budget line is removed; the spending stays.">
                            @csrf @method('DELETE')
                            <button type="submit"
                                class="w-7 h-7 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center"
                                title="Remove"><i class="fas fa-trash text-[11px]"></i></button>
                        </form>
                    </div>

                    <div class="h-2.5 rounded-full bg-gray-100 overflow-hidden">
                        <div class="h-full rounded-full transition-all {{ $budget->over ? 'bg-rose-500' : ($budget->percent > 80 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                            style="width: {{ $budget->percent }}%"></div>
                    </div>

                    <p class="mt-1.5 text-xs {{ $budget->over ? 'text-rose-600 font-semibold' : 'text-gray-500' }}">
                        @if ($budget->over)
                            Over by {{ taka(abs($budget->left)) }}
                        @else
                            {{ taka($budget->left) }} left · {{ $budget->percent }}% used
                        @endif
                    </p>
                </div>
            @empty
                <x-money.empty icon="fa-bullseye" title="No budgets for {{ $month->format('F Y') }}"
                    message="Set a ceiling on the categories that tend to run away — food, transportation — and the dashboard will warn you as you approach it." />
            @endforelse
        </x-money.card>

        <x-money.modal title="Set a budget">
            <form method="POST" action="{{ route('money.budgets.store') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">

                <div class="space-y-4">
                    <div>
                        <label for="budgets-index-category_id" class="{{ $label }}">Category <span class="text-rose-500">*</span></label>
                        <select id="budgets-index-category_id" name="category_id" required class="{{ $input }}">
                            <option value="">Select category…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                                    {{ $category->fullName() }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="budgets-index-amount" class="{{ $label }}">Monthly limit <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                            <input id="budgets-index-amount" type="number" step="0.01" min="0" name="amount" required value="{{ old('amount') }}"
                                class="{{ $input }} pl-7" placeholder="0">
                        </div>
                        @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <p class="text-xs text-gray-500">
                        Applies to {{ $month->format('F Y') }}. Setting the same category again just changes the number.
                    </p>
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
