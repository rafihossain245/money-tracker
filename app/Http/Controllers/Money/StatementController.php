<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Money\Concerns\ReadsPeriod;
use App\Models\Money\Account;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Services\Money\ReportService;
use App\Services\Money\StatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** The printable papers: statements, receipts and the day sheet. */
class StatementController extends Controller
{
    use ReadsPeriod;

    public function __construct(private StatementService $statements) {}

    public function account(Request $request, Account $account)
    {
        abort_unless($account->user_id === auth()->id(), 404);

        // A bank account statement opens on the current month.
        [$from, $to] = $this->period($request, now()->startOfMonth());
        $to ??= now()->startOfDay();

        return view('money.print.account-statement', [
            'account' => $account,
            'from' => $from,
            'to' => $to,
        ] + $this->statements->account($account, $from, $to));
    }

    public function person(Request $request, Person $person)
    {
        abort_unless($person->user_id === auth()->id(), 404);

        // A debt is usually wanted from the very beginning.
        [$from, $to] = $this->period($request);
        $to ??= now()->startOfDay();

        return view('money.print.person-statement', [
            'person' => $person,
            'from' => $from,
            'to' => $to,
        ] + $this->statements->person($person, $from, $to));
    }

    public function receipt(Transaction $transaction)
    {
        abort_unless($transaction->user_id === auth()->id(), 404);

        return view('money.print.receipt', [
            'txn' => $transaction->load(['account', 'toAccount', 'category.parent', 'person']),
        ]);
    }

    public function day(ReportService $reports, string $date)
    {
        $day = Carbon::parse($date)->startOfDay();

        return view('money.print.day-sheet', [
            'day' => $day,
            'entries' => Transaction::owned()
                ->with(['account', 'toAccount', 'category.parent', 'person'])
                ->whereDate('txn_date', $day->toDateString())
                ->orderBy('id')
                ->get(),
            'closingBalance' => $reports->balanceAsOf(auth()->id(), $day),
        ]);
    }
}
