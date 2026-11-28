<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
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
    public function __construct(private StatementService $statements) {}

    public function account(Request $request, Account $account)
    {
        abort_unless($account->user_id === auth()->id(), 404);

        // A bank account statement opens on the current month.
        [$from, $to] = $this->period($request, now()->startOfMonth());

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
        [$from, $to] = $this->period($request, null);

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

    /**
     * `?all=1` means from the beginning; reversed dates are swapped.
     *
     * @return array{0: ?Carbon, 1: Carbon}
     */
    private function period(Request $request, ?Carbon $defaultFrom): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = ! empty($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null;
        $to = ! empty($data['to']) ? Carbon::parse($data['to'])->startOfDay() : now()->startOfDay();

        if (! $from && empty($data['to']) && ! $request->boolean('all')) {
            $from = $defaultFrom?->copy();
        }

        return $from && $from->gt($to) ? [$to, $from] : [$from, $to];
    }
}
