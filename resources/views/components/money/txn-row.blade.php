{{-- One entry as a line of the ledger. Tapping it opens the details sheet, so
     the page needs x-data holding `entry` and includes money._entry-workspace.
     Without JavaScript the same tap opens the edit page. --}}
@props(['txn', 'number' => null, 'showDate' => false, 'returnTo' => null])

@php
    $card = \App\Support\EntryCard::for($txn, $returnTo ?? url()->full());

    // The sign is from the wallet's side. A transfer is neither in nor out.
    $sign = $txn->isTransfer() ? 'none' : ($txn->isMoneyIn() ? 'in' : 'out');

    $icons = [
        'income' => 'fa-arrow-down', 'expense' => 'fa-arrow-up', 'transfer' => 'fa-right-left',
        'lend' => 'fa-hand-holding-dollar', 'borrow' => 'fa-hand-holding-heart',
        'collect' => 'fa-arrow-rotate-left', 'repay' => 'fa-rotate-right',
    ];

    $where = $txn->isTransfer()
        ? $txn->account?->name.' → '.$txn->toAccount?->name
        : $txn->account?->name;

    $context = collect([
        $showDate ? $txn->txn_date->format('d M') : null,
        // Income and expense say their category; the rest say what kind of move it was.
        $txn->category?->fullName() ?? __('terms.'.$txn->type),
        $txn->person?->name,
        $where,
    ])->filter()->implode(' · ');

    $charges = (float) $txn->fee + (float) $txn->vat;
@endphp

<a href="{{ $card['edit'] }}" x-on:click.prevent="entry = @js($card)" aria-label="Details of {{ $txn->title }}"
    class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-gray-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700">
    @if ($number !== null)
        <span class="w-5 shrink-0 text-center text-xs font-semibold text-slate-600">{{ $number }}</span>
    @endif
    <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-sm text-slate-600"
        @if ($txn->category?->color) style="color: {{ $txn->category->color }}; background: {{ $txn->category->color }}1a" @endif>
        <i class="fas {{ $icons[$txn->type] ?? 'fa-circle' }}"></i>
    </span>

    <span class="min-w-0 flex-1">
        <span class="block break-words text-sm font-semibold text-slate-900">{{ $txn->title }}</span>
        <span class="block break-words text-xs text-slate-500">{{ $context }}</span>
    </span>

    <span class="shrink-0 text-right">
        <x-money.amount :value="$txn->amount" :sign="$sign" class="block text-sm font-bold" />
        @if ($charges > 0)
            <span class="figure block text-xs text-slate-500">{{ __('terms.fee') }} {{ taka($charges) }}</span>
        @endif
    </span>
</a>
