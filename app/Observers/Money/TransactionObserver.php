<?php

namespace App\Observers\Money;

use App\Models\Money\Transaction;
use App\Services\Money\BalanceService;

/**
 * Any write to the ledger refreshes the balances it could have touched, so no
 * controller ever has to remember to do it.
 */
class TransactionObserver
{
    public function __construct(private BalanceService $balances) {}

    public function created(Transaction $transaction): void
    {
        $this->sync($transaction);
    }

    public function updated(Transaction $transaction): void
    {
        $this->sync($transaction);
    }

    public function deleted(Transaction $transaction): void
    {
        $this->sync($transaction);
    }

    public function restored(Transaction $transaction): void
    {
        $this->sync($transaction);
    }

    public function forceDeleted(Transaction $transaction): void
    {
        $this->sync($transaction);
    }

    /**
     * Includes the pre-update account ids: moving a transaction from Cash to
     * DBBL has to fix Cash as well as DBBL.
     */
    private function sync(Transaction $transaction): void
    {
        $this->balances->recalculateMany([
            $transaction->account_id,
            $transaction->to_account_id,
            $transaction->getOriginal('account_id'),
            $transaction->getOriginal('to_account_id'),
        ]);
    }
}
