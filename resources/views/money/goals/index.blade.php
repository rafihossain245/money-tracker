@extends('layout.app')

@section('meta-information')
    <title>Savings Goals</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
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
        @php
            $live = $goals->where('status', 'active');
            $target = (float) $live->sum('target_amount');
            $saved = (float) $live->sum(fn ($goal) => $goal->progressAmount());
        @endphp

        <x-money.hero title="জমানোর লক্ষ্য" subtitle="লক্ষ্য টাকা সরায় না বা আটকে রাখে না, শুধু অগ্রগতি দেখায়"
            :stats="[
                ['মোট লক্ষ্য', taka($target), 'plain'],
                ['এ পর্যন্ত', taka($saved), 'plain'],
                ['আরও লাগবে', taka($live->sum(fn ($goal) => $goal->remaining())), 'plain'],
            ]">
            <x-slot:actions>
                <button type="button" data-write x-on:click="openCreate()" class="btn btn-primary"><i class="fas fa-plus"></i>লক্ষ্য যোগ</button>
            </x-slot:actions>
        </x-money.hero>

        @if ($goals->isEmpty())
            <x-money.card>
                <x-money.empty icon="fa-piggy-bank" title="No goals yet"
                    message="Link a goal to your savings account and every deposit moves the bar on its own." />
            </x-money.card>
        @else
            <ul class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($goals as $goal)
                    @php
                        $percent = $goal->progressPercent();
                        $done = $percent >= 100;
                        // Months still to run, counting this one.
                        $months = $goal->target_date && $goal->target_date->isFuture()
                            ? max(1, (int) ceil(now()->diffInMonths($goal->target_date)))
                            : null;
                    @endphp
                    <li class="surface flex flex-col p-4 {{ $goal->status !== 'active' ? 'opacity-70' : '' }}">
                        <div class="flex items-center gap-4">
                            <div class="relative h-20 w-20 shrink-0" role="img" aria-label="{{ $percent }}% saved">
                                <svg viewBox="0 0 36 36" class="h-full w-full -rotate-90">
                                    <circle cx="18" cy="18" r="15.9" fill="none" stroke-width="3.4" class="stroke-gray-100" />
                                    <circle cx="18" cy="18" r="15.9" fill="none" stroke-width="3.4" stroke-linecap="round"
                                        stroke-dasharray="{{ $percent }} 100" pathLength="100" class="{{ $done ? 'stroke-emerald-500' : 'stroke-brand-500' }}" />
                                </svg>
                                <span class="absolute inset-0 flex items-center justify-center text-sm font-bold tabular-nums text-slate-900">{{ round($percent) }}%</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h2 class="break-words text-base font-semibold text-slate-900">{{ $goal->name }}</h2>
                                <p class="figure text-xl font-bold {{ $done ? 'text-emerald-700' : 'text-slate-900' }}">{{ taka($goal->progressAmount()) }}</p>
                                <p class="figure text-sm text-slate-500">লক্ষ্য {{ taka($goal->target_amount) }}</p>
                                @if ($goal->target_date)<p class="text-sm text-slate-500">{{ $goal->target_date->format('d M Y') }} এর মধ্যে</p>@endif
                            </div>
                        </div>

                        <p class="mt-3 text-xs font-semibold text-slate-600">
                            @if ($done)
                                Reached
                            @else
                                {{ taka($goal->remaining()) }} বাকি
                                @if ($months) · মাসে {{ taka($goal->remaining() / $months) }} করে জমালে {{ $goal->target_date->format('M Y') }}-এ হবে @endif
                            @endif
                        </p>

                        <div class="mt-3 border-t border-gray-100 pt-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($goal->account)
                                    <a href="{{ route('money.accounts.ledger', $goal->account) }}" class="section-link mr-auto min-w-0 break-words">{{ $goal->account->name }} এর balance থেকে</a>
                                @else
                                    {{-- Changes the recorded figure only; no money moves. --}}
                                    <button type="button" x-on:click="openEdit(@js([
                                    'id' => $goal->id,
                                    'name' => $goal->name,
                                    'target_amount' => (float) $goal->target_amount,
                                    'saved_amount' => (float) $goal->saved_amount,
                                    'target_date' => $goal->target_date?->format('Y-m-d') ?? '',
                                    'account_id' => $goal->account_id ?? '',
                                    'status' => $goal->status,
                                    'note' => $goal->note ?? '',
                                ]))" data-write class="btn btn-soft mr-auto">জমা কত হলো লিখুন</button>
                                @endif
                                <button type="button" x-on:click="openEdit(@js([
                                    'id' => $goal->id,
                                    'name' => $goal->name,
                                    'target_amount' => (float) $goal->target_amount,
                                    'saved_amount' => (float) $goal->saved_amount,
                                    'target_date' => $goal->target_date?->format('Y-m-d') ?? '',
                                    'account_id' => $goal->account_id ?? '',
                                    'status' => $goal->status,
                                    'note' => $goal->note ?? '',
                                ]))" class="icon-btn" title="Edit" aria-label="Edit {{ $goal->name }}"><i class="fas fa-pen text-sm"></i></button>
                                <form method="POST" action="{{ route('money.goals.destroy', $goal) }}" data-confirm-delete>
                                    @csrf @method('DELETE')
                                    <button type="submit" class="icon-btn hover:text-rose-700" title="Remove" aria-label="Remove {{ $goal->name }}"><i class="fas fa-trash text-sm"></i></button>
                                </form>
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ $goal->account ? 'Account-এর সাথে যুক্ত' : 'নিজে লিখে রাখা' }}
                                @if ($goal->status !== 'active') · {{ ucfirst($goal->status) }} @endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-money.modal title-expr="form.id ? 'Edit goal' : 'Add goal'">
            <form method="POST"
                x-bind:action="form.id ? '{{ url('goals') }}/' + form.id : '{{ route('money.goals.store') }}'">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="goals-index-name" class="field-label">Name </label>
                        <input id="goals-index-name" type="text" name="name" required x-model="form.name" class="field"
                            placeholder="Emergency fund / Laptop">
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="goals-index-target_amount" class="field-label">Target </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                            <input id="goals-index-target_amount" type="number" step="0.01" min="1" name="target_amount" required
                                x-model="form.target_amount" class="{{ $input }} pl-7">
                        </div>
                        @error('target_amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="goals-index-target_date" class="field-label">Target date</label>
                        <input id="goals-index-target_date" type="date" name="target_date" x-model="form.target_date" class="field">
                    </div>

                    <div>
                        <label for="goals-index-account_id" class="field-label">Track an account</label>
                        <select id="goals-index-account_id" name="account_id" x-model="form.account_id" class="field">
                            <option value="">Track by hand</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-gray-500">Its balance becomes the progress.</p>
                    </div>

                    <div x-show="!form.account_id">
                        <label for="goals-index-saved_amount" class="field-label">Saved so far</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">৳</span>
                            <input id="goals-index-saved_amount" type="number" step="0.01" min="0" name="saved_amount" x-model="form.saved_amount"
                                class="{{ $input }} pl-7">
                        </div>
                    </div>

                    <div>
                        <label for="goals-index-status" class="field-label">Status</label>
                        <select id="goals-index-status" name="status" x-model="form.status" class="field">
                            <option value="active">Active</option>
                            <option value="achieved">Achieved</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="goals-index-note" class="field-label">Note</label>
                        <textarea id="goals-index-note" name="note" rows="2" x-model="form.note" class="field"></textarea>
                    </div>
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
@endsection
