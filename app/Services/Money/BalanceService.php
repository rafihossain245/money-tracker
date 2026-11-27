<?php

namespace App\Services\Money;

use App\Models\Money\Account;
use App\Models\Money\Transaction;

/**
 * Keeps mm_accounts.current_balance in step with the ledger.
 *
 * Balances are always recomputed from scratch rather than nudged by a delta:
 * editing an old transaction, changing which account it came from, or restoring
 * a deleted one all become the same operation, and the stored number can never
 * drift away from the transactions that produced it.
 */
class BalanceService
{
    public function recalculate(Account $account): void
    {
        $moneyIn = "'" . implode("','", Transaction::MONEY_IN) . "'";

        $row = Transaction::query()
            ->where(function ($q) use ($account) {
                $q->where('account_id', $account->id)
                    ->orWhere('to_account_id', $account->id);
            })
            ->selectRaw("
                COALESCE(SUM(CASE WHEN account_id = ?
                    THEN (CASE WHEN type IN ($moneyIn) THEN amount ELSE -amount END) - fee - vat
                    ELSE 0 END), 0) AS own_side,
                COALESCE(SUM(CASE WHEN to_account_id = ? THEN amount ELSE 0 END), 0) AS transferred_in
            ", [$account->id, $account->id])
            ->first();

        $balance = (float) $account->opening_balance
            + (float) $row->own_side
            + (float) $row->transferred_in;

        // saveQuietly so recalculating never re-fires model events.
        $account->forceFill(['current_balance' => round($balance, 2)])->saveQuietly();
    }

    /**
     * @param  array<int|string|null>  $accountIds
     */
    public function recalculateMany(array $accountIds): void
    {
        $ids = array_unique(array_filter(array_map('intval', array_filter($accountIds))));

        if (empty($ids)) {
            return;
        }

        Account::withTrashed()->whereIn('id', $ids)->get()
            ->each(fn (Account $account) => $this->recalculate($account));
    }

    /**
     * Rebuild every balance for one person. Exposed in the UI as "Recalculate"
     * for when data was changed outside the app.
     */
    public function recalculateAll(int $userId): int
    {
        $accounts = Account::withTrashed()->where('user_id', $userId)->get();

        $accounts->each(fn (Account $account) => $this->recalculate($account));

        return $accounts->count();
    }
}
