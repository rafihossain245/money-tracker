@extends('layout.app')

@section('meta-information')
    <title>Day Book — {{ $day->format('d M Y') }}</title>
@endsection

@section('main-content')
    @php
        $isToday = $day->isToday();
        $prev = $day->copy()->subDay();
        $next = $day->copy()->addDay();
        // Only the ways money genuinely entered or left the wallet that day.
        $dayIn = $summary['income'] + $summary['borrowed'] + $summary['collected'];
        $dayOut = $summary['expense'] + $summary['lent'] + $summary['repaid'] + $summary['fees'] + $summary['vat'];
        $here = route('money.day', ['date' => $day->toDateString()]);
    @endphp

    @include('money._history-tabs')

    <div class="mx-auto max-w-3xl" x-data="{ entry: null, add: {{ $errors->any() ? 'true' : 'false' }} }">
        <div class="mb-3 flex items-center gap-2">
            <a href="{{ route('money.day', ['date' => $prev->toDateString()]) }}" class="btn btn-secondary !px-3" aria-label="Previous day"><i class="fas fa-chevron-left"></i></a>
            {{-- Jumping to a date is a plain GET, so the picker just navigates. --}}
            <input type="date" value="{{ $day->toDateString() }}" aria-label="Jump to date"
                onchange="if (this.value) window.location = '{{ url('day') }}/' + this.value" class="field min-w-0 flex-1 text-center font-semibold">
            <a href="{{ route('money.day', ['date' => $next->toDateString()]) }}" class="btn btn-secondary !px-3" aria-label="Next day"><i class="fas fa-chevron-right"></i></a>
            <a href="{{ route('money.day.print', ['date' => $day->toDateString()]) }}" target="_blank" rel="noopener" class="btn btn-secondary !px-3" aria-label="Print this day"><i class="fas fa-print"></i></a>
        </div>

        <x-money.hero :title="($isToday ? 'আজ, ' : $day->format('l') . ', ') . $day->format('d M Y')"
            :stats="[
                [__('terms.cash_in'), taka($dayIn), 'in'],
                [__('terms.cash_out'), taka($dayOut), 'out'],
                [__('terms.day_net'), taka($dayIn - $dayOut), $dayIn - $dayOut >= 0 ? 'plain' : 'out'],
                ['দিনশেষে ব্যালেন্স', taka($closingBalance), 'plain'],
            ]">
            @unless ($isToday)
                <x-slot:actions><a href="{{ route('money.day') }}" class="btn btn-soft">আজকের পাতা</a></x-slot:actions>
            @endunless
        </x-money.hero>

        <p class="-mt-2 mb-3 text-xs text-slate-600">ধার দেওয়া-নেওয়াও এখানে ধরা হয়েছে। দিনশেষে ব্যালেন্স হিসাবের ভেতরের সব account (বন্ধগুলোও) ধরে, ওই তারিখ পর্যন্ত।</p>

        <div class="section-head">
            <h2>{{ $entries->count() }} টা লেনদেন</h2>
            <button type="button" data-write x-on:click="add = !add" :aria-expanded="add" class="btn btn-primary"><i class="fas fa-plus"></i>এই দিনে যোগ করুন</button>
        </div>

        <div x-show="add" x-cloak class="surface mb-3 px-4 pt-4">
            <x-money.txn-form
                :transaction="new \App\Models\Money\Transaction(['type' => old('type', 'expense'), 'txn_date' => $day->toDateString()])"
                :action="route('money.transactions.store')"
                :accounts="$accounts" :income-categories="$incomeCategories"
                :expense-categories="$expenseCategories" :people="$people" :types="$types"
                :return-to="$here" compact />
        </div>

        {{-- The page itself, numbered the way it is written on paper. --}}
        <div class="surface divide-y divide-gray-100 overflow-hidden">
            @forelse ($entries as $index => $txn)
                <x-money.txn-row :txn="$txn" :number="$index + 1" :return-to="$here" />
            @empty
                <x-money.empty icon="fa-book-open" title="এই দিনে কিছু লেখা হয়নি"
                    message="খাতার মতো, যেটা যেমন হয়েছে একটা করে লাইন লিখুন।" />
            @endforelse
        </div>

        @if ($recentDays->isNotEmpty())
            <div class="section-head mt-5"><h2>যেসব দিনে লেখা আছে</h2></div>
            <div class="scroll-x">
                @foreach ($recentDays as $row)
                    @php $rowDate = \Illuminate\Support\Carbon::parse($row->txn_date); @endphp
                    <a href="{{ route('money.day', ['date' => $rowDate->toDateString()]) }}" @if ($rowDate->isSameDay($day)) aria-current="true" @endif
                        class="chip {{ $rowDate->isSameDay($day) ? 'chip-on' : '' }}">{{ $rowDate->format('d M') }} <span class="opacity-70">· {{ $row->entries }}</span></a>
                @endforeach
            </div>
        @endif

        <details class="surface mt-4 overflow-hidden">
            <summary class="flex min-h-11 cursor-pointer items-center justify-between px-4 text-sm font-semibold text-slate-700">
                Account-গুলোর এখনকার balance <i class="fas fa-chevron-down text-xs"></i>
            </summary>
            <ul class="divide-y divide-gray-100 border-t border-gray-100">
                @forelse ($accounts as $account)
                    <li>
                        <a href="{{ route('money.accounts.ledger', $account) }}" aria-label="View transactions for {{ $account->name }}"
                            class="flex min-h-11 items-center justify-between gap-3 px-4 py-2 text-sm hover:bg-gray-50">
                            <span class="min-w-0 break-words text-slate-700">{{ $account->name }}</span>
                            <x-money.amount :value="$account->current_balance" class="font-bold {{ (float) $account->current_balance < 0 ? 'text-rose-700' : 'text-slate-900' }}" />
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-3 text-sm text-slate-500">কোনো account নেই।</li>
                @endforelse
            </ul>
        </details>

        @include('money._entry-workspace')
    </div>
@endsection
