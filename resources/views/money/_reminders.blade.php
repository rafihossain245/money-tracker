{{-- Only appears when something is waiting. --}}
@if ($dueRecurring->isNotEmpty() || $dueLoans->isNotEmpty())
    <section>
        <div class="section-head"><h2>মনে রাখুন</h2></div>
        <div class="divide-y divide-amber-200 overflow-hidden rounded-2xl border border-amber-200 bg-amber-50">
            @foreach ($dueRecurring as $item)
                <div class="space-y-2 px-4 py-3">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                        <p class="min-w-0 break-words text-sm font-semibold text-slate-900">{{ $item->title }}</p>
                        <p class="text-xs font-semibold text-amber-800">{{ $item->next_date->format('d M Y') }} থেকে বাকি</p>
                    </div>
                    @include('money.recurring._actions', ['item' => $item])
                </div>
            @endforeach

            @foreach ($dueLoans as $loan)
                @php $late = $loan['due']->lt(today()); @endphp
                <a href="{{ route('money.people.ledger', $loan['id']) }}" class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-amber-100/60">
                    <span class="min-w-0 flex-1">
                        <span class="block break-words text-sm font-semibold text-slate-900">{{ $loan['name'] }} · {{ __($loan['balance'] > 0 ? 'terms.receivable' : 'terms.payable') }}</span>
                        <span class="block text-xs font-semibold {{ $late ? 'text-rose-700' : 'text-amber-800' }}">
                            {{ $late ? 'তারিখ পার হয়েছে' : 'ফেরতের তারিখ' }} {{ $loan['due']->format('d M Y') }}
                        </span>
                    </span>
                    <x-money.amount :value="abs($loan['balance'])" class="text-sm font-bold text-slate-900" />
                </a>
            @endforeach
        </div>
    </section>
@endif
