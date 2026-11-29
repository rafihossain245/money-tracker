@extends('layout.app')

@section('meta-information')
    <title>Categories</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';

        $initial = [
            'id' => null,
            'name' => old('name', ''),
            'type' => old('type', 'expense'),
            'parent_id' => old('parent_id', ''),
            'color' => old('color', '#e11d48'),
            'sort_order' => old('sort_order', 0),
            'is_active' => (bool) old('is_active', true),
        ];
    @endphp

    <div x-data="{
        open: {{ $errors->any() ? 'true' : 'false' }},
        form: @js($initial),
        blank: @js($initial),
        parents: @js($allParents->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'type' => $c->type])->values()),
        openCreate(type) { this.form = { ...this.blank, id: null, type: type, color: type === 'income' ? '#16a34a' : '#e11d48' }; this.open = true },
        openEdit(category) { this.form = { ...category }; this.open = true },
        get parentOptions() { return this.parents.filter(p => p.type === this.form.type && p.id !== this.form.id) },
    }">
        @php
            $spent = $expenseCategories->flatMap(fn ($c) => collect([$c])->concat($c->children))->sum(fn ($c) => (float) ($monthTotals[$c->id] ?? 0));
            $earned = $incomeCategories->flatMap(fn ($c) => collect([$c])->concat($c->children))->sum(fn ($c) => (float) ($monthTotals[$c->id] ?? 0));
        @endphp

        <x-money.hero title="Categories" subtitle="কোন খাতে টাকা আসে আর যায়" icon="fa-tags" color="brand"
            :stats="[
                ['Spent this month', taka($spent), 'out'],
                ['Earned this month', taka($earned), 'in'],
                ['Expense categories', $expenseCategories->count(), 'plain'],
                ['Income categories', $incomeCategories->count(), 'plain'],
            ]">
            <x-slot:actions>
                <button type="button" x-on:click="openCreate('expense')" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800"><i class="fas fa-plus"></i>Expense category</button>
                <button type="button" x-on:click="openCreate('income')" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20"><i class="fas fa-plus"></i>Income category</button>
            </x-slot:actions>
        </x-money.hero>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            @foreach ([['expense', 'Expense categories', $expenseCategories, 'text-rose-700'], ['income', 'Income categories', $incomeCategories, 'text-emerald-700']] as [$type, $heading, $list, $tone])
                <x-money.card :title="$heading" :subtitle="$list->count() . ' top level · amounts are for ' . now()->format('F')" :padded="false">
                    @forelse ($list as $category)
                        <div class="border-b border-gray-100 last:border-0">
                            <div class="flex items-center gap-3 px-4 py-2.5 {{ $category->is_active ? '' : 'opacity-60' }}">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white" style="background: {{ $category->displayColor() }}">{{ mb_strtoupper(mb_substr($category->name, 0, 1)) }}</span>
                                <p class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900">
                                    {{ $category->name }}
                                    @unless ($category->is_active)<span class="ml-1 text-[11px] font-normal text-slate-500">(inactive)</span>@endunless
                                </p>
                                @php $total = (float) ($monthTotals[$category->id] ?? 0); @endphp
                                <p class="text-sm font-bold tabular-nums {{ $total > 0 ? $tone : 'text-slate-300' }}">{{ $total > 0 ? taka($total) : '—' }}</p>
                                @include('money.categories._actions', ['category' => $category])
                            </div>

                            @foreach ($category->children as $child)
                                @php $total = (float) ($monthTotals[$child->id] ?? 0); @endphp
                                <div class="flex items-center gap-3 bg-gray-50 py-2 pl-14 pr-4 {{ $child->is_active ? '' : 'opacity-60' }}">
                                    <span class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $child->displayColor() }}"></span>
                                    <p class="min-w-0 flex-1 truncate text-xs text-slate-700">{{ $child->name }}</p>
                                    <p class="text-xs font-semibold tabular-nums {{ $total > 0 ? $tone : 'text-slate-300' }}">{{ $total > 0 ? taka($total) : '—' }}</p>
                                    @include('money.categories._actions', ['category' => $child])
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <x-money.empty icon="fa-tags" title="No {{ $type }} categories" message="Add a few so entries can be grouped in reports." />
                    @endforelse
                </x-money.card>
            @endforeach
        </div>

        <x-money.modal title-expr="form.id ? 'Edit category' : 'Add category'">
            <form method="POST"
                x-bind:action="form.id ? '{{ url('categories') }}/' + form.id : '{{ route('money.categories.store') }}'">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="categories-index-name" class="{{ $label }}">Name <span class="text-rose-500">*</span></label>
                        <input id="categories-index-name" type="text" name="name" required x-model="form.name" class="{{ $input }}"
                            placeholder="Transportation / House rent / Salary">
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="categories-index-type" class="{{ $label }}">Type <span class="text-rose-500">*</span></label>
                        <select id="categories-index-type" name="type" required x-model="form.type" class="{{ $input }}">
                            <option value="expense">Expense</option>
                            <option value="income">Income</option>
                        </select>
                    </div>

                    <div>
                        <label for="categories-index-parent_id" class="{{ $label }}">Sits under</label>
                        <select id="categories-index-parent_id" name="parent_id" x-model="form.parent_id" class="{{ $input }}">
                            <option value="">Top level</option>
                            <template x-for="parent in parentOptions" :key="parent.id">
                                <option :value="parent.id" x-text="parent.name"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-[11px] text-gray-500">One level deep only.</p>
                    </div>

                    <div>
                        <label for="categories-index-color" class="{{ $label }}">Colour</label>
                        <input id="categories-index-color" type="color" name="color" x-model="form.color"
                            class="w-full h-10 rounded-lg border border-gray-300 px-1 cursor-pointer">
                    </div>

                    <div>
                        <label for="categories-index-sort_order" class="{{ $label }}">Sort order</label>
                        <input id="categories-index-sort_order" type="number" name="sort_order" min="0" x-model="form.sort_order" class="{{ $input }}">
                    </div>

                    <label class="sm:col-span-2 flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                            class="rounded border-gray-300 text-brand-700 focus:ring-brand-500">
                        <span class="text-xs font-semibold text-gray-700">Active — offer this in the entry form</span>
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
