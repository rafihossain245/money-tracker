{{-- Only appears when something is waiting. --}}
@if ($dueRecurring->isNotEmpty() || $dueLoans->isNotEmpty())
    <x-money.card title="Reminders" subtitle="যা এখন দেখা দরকার" class="mb-4" :padded="false">
        @foreach ($dueRecurring as $item)
            <div class="flex flex-wrap items-center gap-3 px-5 py-3 border-b border-gray-100 last:border-0">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-900">{{ $item->title }}</p>
                    <p class="text-xs text-rose-600">Due {{ $item->next_date->format('d M Y') }}</p>
                </div>
                @include('money.recurring._actions', ['item' => $item])
            </div>
        @endforeach

        @foreach ($dueLoans as $loan)
            @php $late = $loan['due']->lt(today()); @endphp
            <a href="{{ route('money.people.ledger', $loan['id']) }}"
                class="flex items-center gap-3 px-5 py-3 border-b border-gray-100 last:border-0 hover:bg-gray-50">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-900">{{ $loan['name'] }} — {{ $loan['balance'] > 0 ? 'আমি পাবো' : 'আমি দিবো' }}</p>
                    <p class="text-xs {{ $late ? 'text-rose-600' : 'text-amber-700' }}">
                        {{ $late ? 'Overdue since' : 'Due' }} {{ $loan['due']->format('d M Y') }}
                    </p>
                </div>
                <p class="text-sm font-bold text-gray-900 whitespace-nowrap">{{ taka(abs($loan['balance'])) }}</p>
            </a>
        @endforeach
    </x-money.card>
@endif
