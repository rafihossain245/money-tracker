<?php

namespace App\Support;

use App\Models\Money\Transaction;

/** What the pop-up on a ledger row shows about one entry. */
class EntryCard
{
    /** @return array<string, mixed> */
    public static function for(Transaction $txn, string $returnTo): array
    {
        $out = (float) $txn->amount + (float) $txn->fee + (float) $txn->vat;

        // Which account gained and which paid, charges included.
        $moves = [[
            'name' => $txn->account?->name ?? '—',
            'in' => $txn->isMoneyIn() ? taka($txn->amount, 2) : null,
            'out' => $txn->isMoneyIn()
                ? ((float) $txn->fee + (float) $txn->vat > 0 ? taka((float) $txn->fee + (float) $txn->vat, 2) : null)
                : taka($out, 2),
        ]];

        if ($txn->isTransfer()) {
            $moves[] = ['name' => $txn->toAccount?->name ?? '—', 'in' => taka($txn->amount, 2), 'out' => null];
        }

        return [
            'title' => $txn->title,
            'type' => $txn->shortTypeLabel(),
            'facts' => array_values(array_filter([
                ['Amount', taka($txn->amount, 2)],
                ['Charge', taka($txn->fee, 2)],
                ['VAT', taka($txn->vat, 2)],
                ['Date', $txn->txn_date->format('d M Y')],
                ['Category', $txn->category?->fullName()],
                ['Person', $txn->person?->name],
                ['Reference', $txn->reference],
                ['Return by', $txn->due_date?->format('d M Y')],
                ['Entered', $txn->created_at?->format('d M Y, g:i A')],
            ], fn (array $fact) => (string) $fact[1] !== '')),
            'moves' => $moves,
            'note' => $txn->note,
            'edit' => route('money.transactions.edit', ['transaction' => $txn, 'return_to' => $returnTo]),
            'copy' => route('money.transactions.create', ['copy' => $txn->id]),
            'receipt' => route('money.transactions.receipt', $txn),
            'destroy' => route('money.transactions.destroy', $txn),
        ];
    }
}
