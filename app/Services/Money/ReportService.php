<?php

namespace App\Services\Money;

use App\Models\Money\Account;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-side aggregates for the dashboard, day sheet and reports. Everything is
 * summed in SQL so no screen has to pull the whole ledger into PHP.
 */
class ReportService
{
    /**
     * Money in, money out and what is left, for one date range.
     *
     * "Income" and "expense" here mean money genuinely earned or consumed:
     * lending is not spending and collecting a loan is not earning, so those
     * are reported on their own lines.
     *
     * @return array<string, float>
     */
    public function summary(int $userId, Carbon $from, Carbon $to): array
    {
        $row = Transaction::query()
            ->owned($userId)
            ->between($from->toDateString(), $to->toDateString())
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income'   THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense'  THEN amount ELSE 0 END), 0) AS expense,
                COALESCE(SUM(CASE WHEN type = 'lend'     THEN amount ELSE 0 END), 0) AS lent,
                COALESCE(SUM(CASE WHEN type = 'borrow'   THEN amount ELSE 0 END), 0) AS borrowed,
                COALESCE(SUM(CASE WHEN type = 'collect'  THEN amount ELSE 0 END), 0) AS collected,
                COALESCE(SUM(CASE WHEN type = 'repay'    THEN amount ELSE 0 END), 0) AS repaid,
                COALESCE(SUM(CASE WHEN type = 'transfer' THEN amount ELSE 0 END), 0) AS transferred,
                COALESCE(SUM(fee), 0) AS fees,
                COALESCE(SUM(vat), 0) AS vat,
                COUNT(*) AS entries
            ")
            ->first();

        $income = (float) $row->income;
        $expense = (float) $row->expense;
        $fees = (float) $row->fees;
        $vat = (float) $row->vat;

        return [
            'income' => $income,
            'expense' => $expense,
            'lent' => (float) $row->lent,
            'borrowed' => (float) $row->borrowed,
            'collected' => (float) $row->collected,
            'repaid' => (float) $row->repaid,
            'transferred' => (float) $row->transferred,
            'fees' => $fees,
            'vat' => $vat,
            'entries' => (int) $row->entries,
            // What the period actually added to, or took from, the wallet.
            'net' => round($income - $expense - $fees - $vat, 2),
        ];
    }

    /** Spendable right now: active accounts flagged to count toward the total. */
    public function availableBalance(int $userId): float
    {
        return (float) Account::query()->owned($userId)->active()
            ->where('include_in_total', true)
            ->sum('current_balance');
    }

    /** Every active account, including the parked ones. */
    public function totalBalance(int $userId): float
    {
        return (float) Account::query()->owned($userId)->active()->sum('current_balance');
    }

    /**
     * Per-person net position, biggest first.
     *
     * @return Collection<int, object{id:int,name:string,balance:float}>
     */
    public function peopleBalances(int $userId): Collection
    {
        return DB::table('mm_people as p')
            ->leftJoin('mm_transactions as t', function ($join) {
                $join->on('t.person_id', '=', 'p.id')->whereNull('t.deleted_at');
            })
            ->where('p.user_id', $userId)
            ->whereNull('p.deleted_at')
            // Every editable column is selected, not just the ones shown: the
            // edit form is populated straight from these rows, and anything
            // missing here would be written back as null.
            ->groupBy('p.id', 'p.name', 'p.opening_balance', 'p.phone', 'p.relation', 'p.note', 'p.is_active')
            ->selectRaw("
                p.id, p.name, p.phone, p.relation, p.note, p.is_active, p.opening_balance,
                p.opening_balance + COALESCE(SUM(CASE
                    WHEN t.type IN ('lend','repay')    THEN t.amount
                    WHEN t.type IN ('borrow','collect') THEN -t.amount
                    ELSE 0 END), 0) AS balance
            ")
            ->get()
            ->map(function ($row) {
                $row->balance = round((float) $row->balance, 2);

                return $row;
            })
            ->sortByDesc(fn ($row) => abs($row->balance))
            ->values();
    }

    /**
     * Totals of what I am owed and what I owe.
     *
     * @return array{receivable:float, payable:float, net:float}
     */
    public function lendingTotals(int $userId): array
    {
        $balances = $this->peopleBalances($userId);

        $receivable = (float) $balances->where('balance', '>', 0)->sum('balance');
        $payable = (float) abs($balances->where('balance', '<', 0)->sum('balance'));

        return [
            'receivable' => round($receivable, 2),
            'payable' => round($payable, 2),
            'net' => round($receivable - $payable, 2),
        ];
    }

    /**
     * Spending (or earning) grouped by category for a range, largest first.
     */
    public function categoryBreakdown(int $userId, Carbon $from, Carbon $to, string $type = 'expense'): Collection
    {
        return DB::table('mm_transactions as t')
            ->leftJoin('mm_categories as c', 'c.id', '=', 't.category_id')
            ->where('t.user_id', $userId)
            ->whereNull('t.deleted_at')
            ->where('t.type', $type)
            ->whereBetween('t.txn_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('c.id', 'c.name', 'c.color')
            ->selectRaw('c.id, COALESCE(c.name, ?) AS name, c.color, SUM(t.amount) AS total, COUNT(*) AS entries', ['Uncategorised'])
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                $row->total = round((float) $row->total, 2);

                return $row;
            });
    }

    /**
     * Day-by-day in/out for a range, keyed by Y-m-d. Days with no activity are
     * filled with zeros so charts do not skip them.
     */
    public function dailyTotals(int $userId, Carbon $from, Carbon $to): Collection
    {
        $rows = DB::table('mm_transactions')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->whereBetween('txn_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('txn_date')
            ->selectRaw("
                txn_date,
                COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
            ")
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->txn_date)->toDateString());

        $series = collect();

        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString();
            $row = $rows->get($key);

            $series->put($key, [
                'date' => $key,
                'label' => $day->format('d M'),
                'income' => (float) ($row->income ?? 0),
                'expense' => (float) ($row->expense ?? 0),
            ]);
        }

        return $series;
    }

    /**
     * Month-by-month income and expense for the last N months, oldest first.
     */
    public function monthlyTrend(int $userId, int $months = 6): Collection
    {
        return $this->monthsFrom($userId, now()->startOfMonth()->subMonths($months - 1), $months);
    }

    /**
     * Income, expense and charges for each of N months from `$start`.
     */
    public function monthsFrom(int $userId, Carbon $start, int $months = 12): Collection
    {
        $rows = DB::table('mm_transactions')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->whereBetween('txn_date', [$start->toDateString(), $start->copy()->addMonths($months - 1)->endOfMonth()->toDateString()])
            ->groupByRaw("DATE_FORMAT(txn_date, '%Y-%m')")
            ->selectRaw("
                DATE_FORMAT(txn_date, '%Y-%m') AS ym,
                COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense,
                COALESCE(SUM(fee + vat), 0) AS charges
            ")
            ->get()
            ->keyBy('ym');

        $series = collect();

        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i);
            $row = $rows->get($month->format('Y-m'));

            $income = (float) ($row->income ?? 0);
            $expense = (float) ($row->expense ?? 0);
            $charges = (float) ($row->charges ?? 0);

            $series->push([
                'month' => $month->format('Y-m'),
                'label' => $month->format('M y'),
                'income' => $income,
                'expense' => $expense,
                'charges' => $charges,
                'net' => round($income - $expense - $charges, 2),
            ]);
        }

        return $series;
    }

    /**
     * Running balance of all counted accounts at the end of a given day. Used by
     * the day sheet to show where things stood when the page was closed.
     */
    public function balanceAsOf(int $userId, Carbon $date): float
    {
        $opening = (float) Account::query()->owned($userId)
            ->where('include_in_total', true)
            ->sum('opening_balance');

        $moneyIn = "'".implode("','", Transaction::MONEY_IN)."'";

        // Transfers between two counted accounts cancel out; the join to the
        // account table is what keeps an excluded account from leaking in.
        $ownSide = (float) DB::table('mm_transactions as t')
            ->join('mm_accounts as a', 'a.id', '=', 't.account_id')
            ->where('t.user_id', $userId)
            ->whereNull('t.deleted_at')
            ->where('a.include_in_total', true)
            ->where('t.txn_date', '<=', $date->toDateString())
            ->selectRaw("COALESCE(SUM((CASE WHEN t.type IN ($moneyIn) THEN t.amount ELSE -t.amount END) - t.fee - t.vat), 0) AS total")
            ->value('total');

        $transferredIn = (float) DB::table('mm_transactions as t')
            ->join('mm_accounts as a', 'a.id', '=', 't.to_account_id')
            ->where('t.user_id', $userId)
            ->whereNull('t.deleted_at')
            ->where('a.include_in_total', true)
            ->where('t.txn_date', '<=', $date->toDateString())
            ->sum('t.amount');

        return round($opening + $ownSide + $transferredIn, 2);
    }
}
