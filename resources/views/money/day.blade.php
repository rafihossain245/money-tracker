@extends('layout.app')

@section('meta-information')
    <title>Day Sheet — {{ $day->format('d M Y') }}</title>
@endsection

@section('main-content')
    @php
        $isToday = $day->isToday();
        $prev = $day->copy()->subDay();
        $next = $day->copy()->addDay();
        // Only the ways money genuinely entered or left the wallet that day.
        $dayIn = $summary['income'] + $summary['borrowed'] + $summary['collected'];
        $dayOut = $summary['expense'] + $summary['lent'] + $summary['repaid'] + $summary['fees'] + $summary['vat'];
    @endphp

    <x-money.hero :title="$day->format('d F Y')" :subtitle="$day->format('l') . ($isToday ? ' · Today' : '') . ' · দিনের হিসাব'" icon="fa-calendar-day" color="brand"
        :stats="[
            ['Money in', taka($dayIn), 'in'],
            [$summary['fees'] + $summary['vat'] > 0 ? 'Money out (with ' . taka($summary['fees'] + $summary['vat']) . ' charge + VAT)' : 'Money out', taka($dayOut), 'out'],
            ['Day net', taka($dayIn - $dayOut), $dayIn - $dayOut >= 0 ? 'in' : 'out'],
            ['Balance after this day', taka($closingBalance), 'plain'],
        ]">
        <x-slot:actions>
            <a href="{{ route('money.day', ['date' => $prev->toDateString()]) }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20" title="{{ $prev->format('d M Y') }}" aria-label="Previous day"><i class="fas fa-chevron-left"></i></a>
            {{-- Jumping to a date is a plain GET, so the picker just navigates. --}}
            <input type="date" value="{{ $day->toDateString() }}" aria-label="Jump to date"
                onchange="if (this.value) window.location = '{{ url('day') }}/' + this.value" class="rounded-lg border-0 bg-white px-3 py-2 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-brand-400">
            <a href="{{ route('money.day', ['date' => $next->toDateString()]) }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20" title="{{ $next->format('d M Y') }}" aria-label="Next day"><i class="fas fa-chevron-right"></i></a>
            @unless ($isToday)
                <a href="{{ route('money.day') }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20">Today</a>
            @endunless
            <a href="{{ route('money.day.print', ['date' => $day->toDateString()]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20"><i class="fas fa-print"></i>Print</a>
            <a href="{{ route('money.transactions.create', ['date' => $day->toDateString()]) }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800"><i class="fas fa-plus"></i>Add entry</a>
        </x-slot:actions>
    </x-money.hero>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            {{-- The page itself, numbered the way it is written on paper --}}
            <x-money.card :title="'হিসাব — ' . $day->format('d M Y')"
                :subtitle="$entries->count() . ' ' . \Illuminate\Support\Str::plural('entry', $entries->count())" :padded="false">
                <x-slot:action>
                    <a href="{{ route('money.transactions.create', ['date' => $day->toDateString()]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-700 text-white text-xs font-semibold hover:bg-brand-800">
                        <i class="fas fa-plus"></i>Add
                    </a>
                </x-slot:action>

                @forelse ($entries as $index => $txn)
                    <div class="border-b border-gray-50 last:border-0">
                        <x-money.txn-row :txn="$txn" :number="$index + 1"
                            :return-to="route('money.day', ['date' => $day->toDateString()])" />
                    </div>
                @empty
                    <x-money.empty icon="fa-book-open" title="Nothing written for this day"
                        message="Add the day's entries the way you would in the notebook — one line each, in the order they happened." />
                @endforelse
            </x-money.card>

            {{-- Quick add, folded away until needed --}}
            <div x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open"
                    class="w-full flex items-center justify-between gap-2 px-5 py-3 rounded-xl border border-dashed border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:border-brand-400 hover:text-brand-700 transition">
                    <span class="flex items-center gap-2"><i class="fas fa-plus-circle"></i>Quick add to this day</span>
                    <i class="fas fa-chevron-down text-xs transition" :class="open && 'rotate-180'"></i>
                </button>

                <div x-show="open" x-cloak x-transition class="mt-3">
                    <x-money.card>
                        <x-money.txn-form
                            :transaction="new \App\Models\Money\Transaction(['type' => old('type', 'expense'), 'txn_date' => $day->toDateString()])"
                            :action="route('money.transactions.store')"
                            :accounts="$accounts" :income-categories="$incomeCategories"
                            :expense-categories="$expenseCategories" :people="$people" :types="$types"
                            :return-to="route('money.day', ['date' => $day->toDateString()])"
                            compact />
                    </x-money.card>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            {{-- Where things stand --}}
            <x-money.card title="Account balances" subtitle="Right now" :padded="false">
                @foreach ($accounts as $account)
                    <a href="{{ route('money.accounts.ledger', $account) }}"
                        aria-label="View transactions for {{ $account->name }}"
                        class="flex items-center gap-3 px-5 py-2.5 border-b border-gray-50 last:border-0 hover:bg-gray-50/80 transition">
                        <span class="w-7 h-7 rounded-md flex items-center justify-center text-white shrink-0"
                            style="background: {{ $account->displayColor() }}">
                            <i class="fas {{ $account->displayIcon() }} text-[11px]"></i>
                        </span>
                        <p class="text-sm text-gray-700 flex-1 truncate">{{ $account->name }}</p>
                        <p class="text-sm font-bold {{ (float) $account->current_balance < 0 ? 'text-rose-600' : 'text-gray-900' }} whitespace-nowrap">
                            {{ taka($account->current_balance) }}
                        </p>
                    </a>
                @endforeach
                @if ($accounts->isEmpty())
                    <x-money.empty icon="fa-wallet" title="No accounts"
                        action-label="Add one" :action-href="route('money.accounts.index')" />
                @endif
            </x-money.card>

            {{-- Days that actually have something on them --}}
            <x-money.card title="Recent days" :padded="false">
                @forelse ($recentDays as $row)
                    @php $rowDate = \Illuminate\Support\Carbon::parse($row->txn_date); @endphp
                    <a href="{{ route('money.day', ['date' => $rowDate->toDateString()]) }}"
                        class="flex items-center justify-between gap-3 px-5 py-2.5 border-b border-gray-50 last:border-0 hover:bg-gray-50/80 transition
                               {{ $rowDate->isSameDay($day) ? 'bg-brand-50' : '' }}">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800">{{ $rowDate->format('d M Y') }}</p>
                            <p class="text-[11px] text-gray-500">{{ $rowDate->format('l') }}</p>
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[11px] font-semibold">
                            {{ $row->entries }}
                        </span>
                    </a>
                @empty
                    <p class="px-5 py-4 text-xs text-gray-500">No entries recorded yet.</p>
                @endforelse
            </x-money.card>
        </div>
    </div>
@endsection
