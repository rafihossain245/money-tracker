<?php

namespace App\Support;

use App\Models\Money\Transaction;

/** What the details sheet of an entry shows. */
class EntryCard
{
    /** @return array<string, mixed> */
    public static function for(Transaction $txn, string $returnTo): array
    {
        $charges = (float) $txn->fee + (float) $txn->vat;
        $out = (float) $txn->amount + $charges;

        // Which account gained and which paid, charges included.
        $moves = [[
            'name' => $txn->account?->name ?? '—',
            'in' => $txn->isMoneyIn() ? taka($txn->amount, 2) : null,
            'out' => $txn->isMoneyIn() ? ($charges > 0 ? taka($charges, 2) : null) : taka($out, 2),
        ]];

        if ($txn->isTransfer()) {
            $moves[] = ['name' => $txn->toAccount?->name ?? '—', 'in' => taka($txn->amount, 2), 'out' => null];
        }

        return [
            'title' => $txn->title,
            'type' => __('terms.'.$txn->type),
            'amount' => taka($txn->amount, 2),
            'facts' => array_values(array_filter([
                [__('terms.fee'), (float) $txn->fee > 0 ? taka($txn->fee, 2) : null],
                [__('terms.vat'), (float) $txn->vat > 0 ? taka($txn->vat, 2) : null],
                ['তারিখ', $txn->txn_date->format('d M Y')],
                ['Category', $txn->category?->fullName()],
                ['কার সাথে', $txn->person?->name],
                ['Reference', $txn->reference],
                ['ফেরতের তারিখ', $txn->due_date?->format('d M Y')],
                ['লেখা হয়েছে', $txn->created_at?->format('d M Y, g:i A')],
            ], fn (array $fact) => (string) $fact[1] !== '')),
            'moves' => $moves,
            'note' => $txn->note,
            'attachment' => $txn->attachment ? route('money.transactions.attachment', $txn) : null,
            'edit' => route('money.transactions.edit', ['transaction' => $txn, 'return_to' => $returnTo]),
            'copy' => route('money.transactions.create', ['copy' => $txn->id]),
            'receipt' => route('money.transactions.receipt', $txn),
            'destroy' => route('money.transactions.destroy', $txn),
        ];
    }
}
