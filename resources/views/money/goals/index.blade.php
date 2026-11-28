@extends('layout.app')

@section('meta-information')
    <title>Savings Goals</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';

        $initial = [
            'id' => null,
            'name' => old('name', ''),
            'target_amount' => old('target_amount', ''),
            'saved_amount' => old('saved_amount', ''),
            'target_date' => old('target_date', ''),
            'account_id' => old('account_id', ''),
            'status' => old('status', 'active'),
            'note' => old('note', ''),
        ];
    @endphp

    <div x-data="{
        open: {{ $errors->any() ? 'true' : 'false' }},
        form: @js($initial),
        blank: @js($initial),
        openCreate() { this.form = { ...this.blank, id: null }; this.open = true },
        openEdit(goal) { this.form = { ...goal }; this.open = true },
    }">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Savings goals</h1>
                <p class="text-sm text-gray-500">Something for the saving to be for</p>
            </div>
            <button type="button" x-on:click="openCreate()"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                <i class="fas fa-plus"></i>Add goal
            </button>
        </div>

        @if ($goals->isEmpty())
            <x-money.card>
                <x-money.empty icon="fa-piggy-bank" title="No goals yet"
                    message="Link a goal to your savings account and every deposit moves the bar on its own." />
            </x-money.card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach ($goals as $goal)
                    @php
                        $percent = $goal->progressPercent();
                        $done = $percent >= 100;
                    @endphp
                    <x-money.card class="{{ $goal->status !== 'active' ? 'opacity-70' : '' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-gray-900 truncate">{{ $goal->name }}</h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    @if ($goal->account)
                                        Tracks {{ $goal->account->name }}
                                    @else
                                        Tracked by hand
                                    @endif
                                    @if ($goal->target_date)
                                        · by {{ $goal->target_date->format('d M Y') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button"
                                    x-on:click="openEdit(@js([
                                        'id' => $goal->id,
                                        'name' => $goal->name,
                                        'target_amount' => (float) $goal->target_amount,
                                        'saved_amount' => (float) $goal->saved_amount,
                                        'target_date' => $goal->target_date?->format('Y-m-d') ?? '',
                                        'account_id' => $goal->account_id ?? '',
                                        'status' => $goal->status,
                                        'note' => $goal->note ?? '',
                                    ]))"
                                    class="w-7 h-7 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center"
                                    title="Edit"><i class="fas fa-pen text-[11px]"></i></button>

                                <form method="POST" action="{{ route('money.goals.destroy', $goal) }}" data-confirm-delete>
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        class="w-7 h-7 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center"
                                        title="Remove"><i class="fas fa-trash text-[11px]"></i></button>
                                </form>
                            </div>
                        </div>

                        <p class="mt-3 text-2xl font-bold {{ $done ? 'text-emerald-700' : 'text-gray-900' }}">
                            {{ taka($goal->progressAmount()) }}
                        </p>
                        <p class="text-xs text-gray-500">of {{ taka($goal->target_amount) }}</p>

                        <div class="mt-3 h-2.5 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $done ? 'bg-emerald-500' : 'bg-cyan-500' }}"
                                style="width: {{ $percent }}%"></div>
                        </div>

                        <div class="mt-2 flex items-center justify-between text-xs">
                            <span class="font-semibold {{ $done ? 'text-emerald-700' : 'text-gray-600' }}">{{ $percent }}%</span>
                            <span class="text-gray-500">
                                {{ $done ? 'Reached' : taka($goal->remaining()) . ' to go' }}
                            </span>
                        </div>

                        @if ($goal->status !== 'active')
                            <p class="mt-2 inline-block px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[11px] font-semibold">
                                {{ ucfirst($goal->status) }}
                            </p>
                        @endif
                    </x-money.card>
                @endforeach
            </div>
        @endif

        <x-money.modal title-expr="form.id ? 'Edit goal' : 'Add goal'">
            <form method="POST"
                x-bind:action="form.id ? '{{ url('goals') }}/' + form.id : '{{ route('money.goals.store') }}'">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="goals-index-name" class="{{ $label }}">Name <span class="text-rose-500">*</span></label>
                        <input id="goals-index-name" type="text" name="name" required x-model="form.name" class="{{ $input }}"
                            placeholder="Emergency fund / Laptop">
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="goals-index-target_amount" class="{{ $label }}">Target <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                            <input id="goals-index-target_amount" type="number" step="0.01" min="1" name="target_amount" required
                                x-model="form.target_amount" class="{{ $input }} pl-7">
                        </div>
                        @error('target_amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="goals-index-target_date" class="{{ $label }}">Target date</label>
                        <input id="goals-index-target_date" type="date" name="target_date" x-model="form.target_date" class="{{ $input }}">
                    </div>

                    <div>
                        <label for="goals-index-account_id" class="{{ $label }}">Track an account</label>
                        <select id="goals-index-account_id" name="account_id" x-model="form.account_id" class="{{ $input }}">
                            <option value="">Track by hand</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-gray-500">Its balance becomes the progress.</p>
                    </div>

                    <div x-show="!form.account_id">
                        <label for="goals-index-saved_amount" class="{{ $label }}">Saved so far</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                            <input id="goals-index-saved_amount" type="number" step="0.01" min="0" name="saved_amount" x-model="form.saved_amount"
                                class="{{ $input }} pl-7">
                        </div>
                    </div>

                    <div>
                        <label for="goals-index-status" class="{{ $label }}">Status</label>
                        <select id="goals-index-status" name="status" x-model="form.status" class="{{ $input }}">
                            <option value="active">Active</option>
                            <option value="achieved">Achieved</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="goals-index-note" class="{{ $label }}">Note</label>
                        <textarea id="goals-index-note" name="note" rows="2" x-model="form.note" class="{{ $input }}"></textarea>
                    </div>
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
