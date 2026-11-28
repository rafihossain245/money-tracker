@props([
    'txn',
    'number' => null,
    'showDate' => false,
    'showActions' => true,
    'returnTo' => null,
])

@php
    // Sign is always from the wallet's point of view; a transfer is neither, so
    // it shows the route instead of a plus or minus.
    $sign = $txn->isTransfer() ? '' : ($txn->isMoneyIn() ? '+' : '−');
    $amountClass = $txn->isTransfer() ? 'text-indigo-600' : ($txn->isMoneyIn() ? 'text-emerald-700' : 'text-rose-600');

    $context = collect([
        $txn->category?->fullName(),
        $txn->person?->name,
        $txn->isTransfer()
            ? ($txn->account?->name . ' → ' . $txn->toAccount?->name)
            : $txn->account?->name,
    ])->filter()->implode(' · ');
@endphp

<div class="group flex items-start gap-3 px-4 py-3 hover:bg-gray-50/80 transition">
    @if ($number !== null)
        <span class="shrink-0 mt-0.5 w-6 h-6 rounded-full bg-gray-100 text-gray-600 text-[11px] font-bold flex items-center justify-center">
            {{ $number }}
        </span>
    @endif

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <x-money.type-badge :type="$txn->type" :label="$txn->shortTypeLabel()" />
            <span class="text-sm font-semibold text-gray-900 break-words">{{ $txn->title }}</span>
            @if ($showDate)
                <span class="text-[11px] text-gray-500">{{ $txn->txn_date->format('d M Y') }}</span>
            @endif
        </div>

        @if ($context)
            <p class="mt-0.5 text-xs text-gray-500 break-words">{{ $context }}</p>
        @endif

        @if ($txn->note)
            <p class="mt-1 text-xs text-gray-600 bg-gray-50 rounded px-2 py-1 break-words">{{ $txn->note }}</p>
        @endif
    </div>

    <div class="shrink-0 text-right">
        <p class="text-sm font-bold {{ $amountClass }} whitespace-nowrap">{{ $sign }}{{ taka($txn->amount) }}</p>
        @if ((float) $txn->fee > 0)
            <p class="text-[11px] text-gray-500 whitespace-nowrap">charge {{ taka($txn->fee) }}</p>
        @endif
        @if ((float) $txn->vat > 0)
            <p class="text-[11px] text-gray-500 whitespace-nowrap">VAT {{ taka($txn->vat) }}</p>
        @endif

        @if ($showActions)
            <div class="mt-1 flex items-center justify-end gap-1 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-within:opacity-100 transition">
                <a href="{{ route('money.transactions.receipt', $txn) }}" target="_blank" rel="noopener"
                    class="w-9 h-9 sm:w-6 sm:h-6 rounded text-gray-500 hover:text-emerald-700 hover:bg-emerald-50 flex items-center justify-center"
                    title="Print receipt"><i class="fas fa-print text-[11px]"></i></a>
                <a href="{{ route('money.transactions.edit', $txn) }}"
                    class="w-9 h-9 sm:w-6 sm:h-6 rounded text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center"
                    title="Edit"><i class="fas fa-pen text-[11px]"></i></a>

                <form method="POST" action="{{ route('money.transactions.destroy', $txn) }}"
                    data-confirm-delete class="inline">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="return_to" value="{{ $returnTo ?? url()->full() }}">
                    <button type="submit"
                        class="w-9 h-9 sm:w-6 sm:h-6 rounded text-gray-500 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center"
                        title="Delete"><i class="fas fa-trash text-[11px]"></i></button>
                </form>
            </div>
        @endif
    </div>
</div>
