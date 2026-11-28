<?php

namespace App\Services\Money;

use App\Models\Money\Account;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Bank-style statements: a balance brought forward, the lines of one period,
 * and the closing balance. The arithmetic is the Transaction model's own, so a
 * printed statement cannot disagree with the ledger on screen.
 */
class StatementService
{
    /** @return array{brought:float, rows:Collection, in:float, out:float, closing:float} */
    public function account(Account $account, ?Carbon $from, Carbon $to): array
    {
        $transactions = Transaction::owned($account->user_id)
            ->with(['account', 'toAccount', 'category.parent', 'person'])
            ->where(function ($q) use ($account) {
                $q->where('account_id', $account->id)->orWhere('to_account_id', $account->id);
            });

        return $this->build(
            $transactions,
            (float) $account->opening_balance,
            fn (Transaction $txn) => $txn->effectOnAccount($account->id),
            $from,
            $to,
        );
    }

    /**
     * Positive balances mean the person owes me (পাবো), negative that I owe them.
     *
     * @return array{brought:float, rows:Collection, in:float, out:float, closing:float}
     */
    public function person(Person $person, ?Carbon $from, Carbon $to): array
    {
        $transactions = Transaction::owned($person->user_id)
            ->with(['account', 'category'])
            ->where('person_id', $person->id);

        return $this->build(
            $transactions,
            (float) $person->opening_balance,
            fn (Transaction $txn) => $txn->effectOnPerson(),
            $from,
            $to,
        );
    }

    /**
     * `in` totals the lines that raised the balance, `out` those that lowered it.
     */
    private function build($query, float $opening, callable $effect, ?Carbon $from, Carbon $to): array
    {
        $all = $query->whereDate('txn_date', '<=', $to->toDateString())
            ->orderBy('txn_date')
            ->orderBy('id')
            ->get();

        [$earlier, $period] = $all->partition(
            fn (Transaction $txn) => $from && $txn->txn_date->toDateString() < $from->toDateString()
        );

        $brought = round($opening + $earlier->sum($effect), 2);
        $running = $brought;

        $rows = $period->values()->map(function (Transaction $txn) use ($effect, &$running) {
            $delta = round($effect($txn), 2);
            $running = round($running + $delta, 2);

            return ['txn' => $txn, 'delta' => $delta, 'balance' => $running];
        });

        return [
            'brought' => $brought,
            'rows' => $rows,
            'in' => round($rows->where('delta', '>', 0)->sum('delta'), 2),
            'out' => round(abs($rows->where('delta', '<', 0)->sum('delta')), 2),
            'closing' => $running,
        ];
    }
}
