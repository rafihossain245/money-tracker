@extends('layout.app')

@section('meta-information')
    <title>Budgets</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100';
        $label = 'mb-1 block text-xs font-semibold text-slate-700';
        $left = (float) $totalBudget - (float) $totalSpent;
        $used = $totalBudget > 0 ? (int) round($totalSpent / $totalBudget * 100) : 0;
        $range = ['period' => 'custom', 'from' => $month->toDateString(), 'to' => $month->copy()->endOfMonth()->toDateString()];

        // Each budget is over, close to its limit, or comfortably inside it.
        $state = fn ($budget) => $budget->over ? 'over' : ($budget->percent >= 80 ? 'near' : 'ok');
        $looks = [
            'over' => ['Over', 'bg-rose-100 text-rose-800', 'bg-rose-500', 'text-rose-700'],
            'near' => ['Almost', 'bg-amber-100 text-amber-900', 'bg-amber-500', 'text-amber-800'],
            'ok' => ['On track', 'bg-emerald-100 text-emerald-800', 'bg-emerald-500', 'text-emerald-700'],
        ];
        $counts = $budgets->countBy($state);
        $nav = 'flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 bg-white text-slate-600 hover:bg-gray-50';
    @endphp

    <div x-data="{
        open: {{ $errors->any() ? 'true' : 'false' }},
        show: 'all',
        category: @js((string) old('category_id', '')),
        amount: @js((string) old('amount', '')),
        set(category = '', amount = '') { this.category = String(category); this.amount = String(amount); this.open = true },
    }">
        <x-money.hero title="Budgets" icon="fa-bullseye" color="brand"
            :subtitle="$month->format('F Y') . ' · কোন খাতে কত খরচ করবেন'"
            :stats="[
                ['Budgeted', taka($totalBudget), 'plain'],
                ['Spent', taka($totalSpent), 'out'],
                [$left >= 0 ? 'Still available' : 'Over budget by', taka(abs($left)), $left >= 0 ? 'in' : 'out'],
                ['Per day from here', $daysLeft && $left > 0 ? taka($left / $daysLeft) : '—', 'accent'],
            ]">
            <x-slot:meta>
                <div class="min-w-52 border-white/15 lg:ml-auto lg:border-l lg:pl-8">
                    <p class="flex justify-between gap-3 text-xs font-semibold text-slate-400">
                        <span>Plan used</span><span class="text-white">{{ $used }}%</span>
                    </p>
                    <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-white/15">
                        <div class="h-full rounded-full {{ $used > 100 ? 'bg-rose-400' : 'bg-brand-400' }}" style="width: {{ min(100, $used) }}%"></div>
                    </div>
                    @if ($daysLeft)
                        <p class="mt-1.5 text-xs text-slate-400">{{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left in the month</p>
                    @endif
                </div>
            </x-slot:meta>
            <x-slot:actions>
                <button type="button" x-on:click="set()"
                    class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">
                    <i class="fas fa-plus"></i>Set budget
                </button>
            </x-slot:actions>
        </x-money.hero>

        {{-- Month, then which budgets to look at. --}}
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm">
            <a href="{{ route('money.budgets.index', ['month' => $month->copy()->subMonthNoOverflow()->format('Y-m')]) }}" class="{{ $nav }}" aria-label="Previous month"><i class="fas fa-chevron-left text-xs"></i></a>
            <form method="GET">
                <input type="month" name="month" value="{{ $month->format('Y-m') }}" aria-label="Month shown" onchange="this.form.submit()"
                    class="h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </form>
            <a href="{{ route('money.budgets.index', ['month' => $month->copy()->addMonthNoOverflow()->format('Y-m')]) }}" class="{{ $nav }}" aria-label="Next month"><i class="fas fa-chevron-right text-xs"></i></a>

            <div class="flex max-w-full overflow-x-auto rounded-lg border border-gray-300 [scrollbar-width:none] sm:ml-3" role="group" aria-label="Show">
                @foreach (['all' => 'All', 'over' => 'Over', 'near' => 'Almost', 'ok' => 'On track'] as $key => $name)
                    <button type="button" x-on:click="show = '{{ $key }}'" :aria-pressed="show === '{{ $key }}'"
                        :class="show === '{{ $key }}' ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-gray-50'"
                        class="h-10 shrink-0 border-r border-gray-200 px-3 text-xs font-semibold last:border-r-0">
                        {{ $name }} <span class="text-slate-500">{{ $key === 'all' ? $budgets->count() : ($counts[$key] ?? 0) }}</span>
                    </button>
                @endforeach
            </div>

            <form method="POST" action="{{ route('money.budgets.copy-previous') }}" class="sm:ml-auto">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <button type="submit" class="flex h-10 items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-slate-700 hover:bg-gray-50">
                    <i class="fas fa-copy"></i>Copy last month
                </button>
            </form>
        </div>

        @if ($budgets->isEmpty())
            <x-money.card class="mb-4">
                <x-money.empty icon="fa-bullseye" title="No budgets for {{ $month->format('F Y') }}"
                    message="Set a ceiling on the categories that tend to run away — food, transportation — and the dashboard will warn you as you approach it." />
            </x-money.card>
        @else
            <ul class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($budgets as $budget)
                    @php
                        $key = $state($budget);
                        [$chip, $chipTone, $bar, $text] = $looks[$key];
                        $name = $budget->category?->fullName() ?? 'Deleted category';
                        $share = $budget->amount > 0 ? (int) round($budget->spent / $budget->amount * 100) : 0;
                        $color = $budget->category?->displayColor() ?? '#e11d48';
                    @endphp
                    <li x-show="show === 'all' || show === '{{ $key }}'"
                        class="flex flex-col rounded-2xl border bg-white p-4 shadow-sm transition hover:shadow-md {{ $budget->over ? 'border-rose-200' : 'border-gray-200' }}">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white shadow-inner" style="background: {{ $color }}">
                                {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
                            </span>
                            <h2 class="min-w-0 flex-1 truncate text-base font-bold text-slate-900">{{ $name }}</h2>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $chipTone }}">{{ $chip }}</span>
                        </div>

                        <p class="mt-3 flex items-baseline justify-between gap-2">
                            <span>
                                <span class="text-2xl font-bold tabular-nums {{ $budget->over ? 'text-rose-700' : 'text-slate-900' }}">{{ taka($budget->spent) }}</span>
                                <span class="text-sm text-slate-500">of {{ taka($budget->amount) }}</span>
                            </span>
                            <span class="text-sm font-bold tabular-nums {{ $text }}">{{ $share }}%</span>
                        </p>

                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-valuenow="{{ min(100, $share) }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $name }} budget used">
                            <div class="h-full rounded-full {{ $bar }}" style="width: {{ $budget->percent }}%"></div>
                        </div>

                        <p class="mt-2 text-xs font-semibold {{ $budget->over ? 'text-rose-700' : 'text-slate-600' }}">
                            @if ($budget->over)
                                {{ taka(abs($budget->left)) }} বেশি খরচ হয়েছে
                            @else
                                {{ taka($budget->left) }} বাকি
                                @if ($daysLeft && $budget->left > 0) · দিনে {{ taka($budget->left / $daysLeft) }} করে @endif
                            @endif
                        </p>

                        <div class="mt-3 flex items-center gap-1 border-t border-gray-100 pt-2">
                            <a href="{{ route('money.transactions.index', $range + ['category_id' => $budget->category_id]) }}"
                                class="mr-auto text-xs font-semibold text-brand-700 hover:underline">খরচগুলো দেখুন</a>
                            <button type="button" x-on:click="set({{ (int) $budget->category_id }}, {{ (float) $budget->amount }})"
                                class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-brand-50 hover:text-brand-700"
                                title="Change limit" aria-label="Change limit for {{ $name }}"><i class="fas fa-pen text-xs"></i></button>
                            <form method="POST" action="{{ route('money.budgets.destroy', $budget) }}" data-confirm-delete
                                data-confirm-delete-message="The budget line is removed; the spending stays.">
                                @csrf @method('DELETE')
                                <button type="submit" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                                    title="Remove" aria-label="Remove budget for {{ $name }}"><i class="fas fa-trash text-xs"></i></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($unbudgeted->isNotEmpty())
            <x-money.card title="Budget ছাড়া খরচ" :subtitle="$month->format('F') . ' মাসে খরচ হয়েছে, কিন্তু limit দেওয়া নেই'" :padded="false">
                @foreach ($unbudgeted as $row)
                    <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-4 py-3 last:border-0">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $row['category']->displayColor() }}"></span>
                        <p class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900">{{ $row['category']->fullName() }}</p>
                        <p class="text-sm font-bold tabular-nums text-slate-900">{{ taka($row['spent']) }}</p>
                        <button type="button" x-on:click="set({{ $row['category']->id }})"
                            class="rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-800 hover:border-brand-500">Set budget</button>
                    </div>
                @endforeach
            </x-money.card>
        @endif

        <x-money.modal title="Set a budget">
            <form method="POST" action="{{ route('money.budgets.store') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">

                <div class="space-y-4">
                    <div>
                        <label for="budgets-index-category_id" class="{{ $label }}">Category <span class="text-rose-500">*</span></label>
                        <select id="budgets-index-category_id" name="category_id" required x-model="category" class="{{ $input }}">
                            <option value="">Select category…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->fullName() }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="budgets-index-amount" class="{{ $label }}">Monthly limit <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-lg font-bold text-slate-400">৳</span>
                            <input id="budgets-index-amount" type="number" inputmode="decimal" step="0.01" min="0" name="amount" required x-model="amount"
                                class="{{ $input }} pl-8 text-lg font-bold tabular-nums" placeholder="0">
                        </div>
                        @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <p class="text-xs text-slate-500">Applies to {{ $month->format('F Y') }}. Setting the same category again just changes the number.</p>
                </div>

                <div class="mt-5 flex items-center justify-end gap-2">
                    <button type="button" x-on:click="open = false" class="rounded-lg bg-gray-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-gray-200">Cancel</button>
                    <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">Save</button>
                </div>
            </form>
        </x-money.modal>
    </div>
@endsection
