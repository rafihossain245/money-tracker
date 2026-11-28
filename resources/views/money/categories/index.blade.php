@extends('layout.app')

@section('meta-information')
    <title>Categories</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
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
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Categories</h1>
                <p class="text-sm text-gray-500">What money comes in for, and what it goes out on</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" x-on:click="openCreate('income')"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-emerald-300 text-emerald-700 text-sm font-semibold hover:bg-emerald-50">
                    <i class="fas fa-plus"></i>Income category
                </button>
                <button type="button" x-on:click="openCreate('expense')"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">
                    <i class="fas fa-plus"></i>Expense category
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ([['expense', 'Expense categories', $expenseCategories], ['income', 'Income categories', $incomeCategories]] as [$type, $heading, $list])
                <x-money.card :title="$heading" :subtitle="$list->count() . ' top level'" :padded="false">
                    @forelse ($list as $category)
                        <div class="border-b border-gray-50 last:border-0">
                            <div class="flex items-center gap-3 px-5 py-3 {{ $category->is_active ? '' : 'opacity-60' }}">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                    style="background: {{ $category->displayColor() }}"></span>
                                <p class="text-sm font-semibold text-gray-900 flex-1 truncate">
                                    {{ $category->name }}
                                    @unless ($category->is_active)
                                        <span class="ml-1 text-[11px] font-normal text-gray-500">(inactive)</span>
                                    @endunless
                                </p>
                                @include('money.categories._actions', ['category' => $category])
                            </div>

                            @foreach ($category->children as $child)
                                <div class="flex items-center gap-3 pl-12 pr-5 py-2 bg-gray-50/40 {{ $child->is_active ? '' : 'opacity-60' }}">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $child->displayColor() }}"></span>
                                    <p class="text-xs text-gray-700 flex-1 truncate">{{ $child->name }}</p>
                                    @include('money.categories._actions', ['category' => $child])
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <x-money.empty icon="fa-tags" title="No {{ $type }} categories"
                            message="Add a few so entries can be grouped in reports." />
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
                            class="rounded border-gray-300 text-emerald-700 focus:ring-emerald-500">
                        <span class="text-xs font-semibold text-gray-700">Active — offer this in the entry form</span>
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
