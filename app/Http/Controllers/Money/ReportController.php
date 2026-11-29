<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Account;
use App\Models\Money\Transaction;
use App\Services\Money\ReportService;
use App\Services\Money\TransactionSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reports,
        private TransactionSearch $search,
    ) {}

    /** Month in review: totals, category split, daily bars, per-account movement. */
    public function monthly(Request $request)
    {
        return view('money.reports.monthly', $this->monthlyData($request));
    }

    /** The same month on paper. */
    public function printMonthly(Request $request)
    {
        return view('money.print.monthly', $this->monthlyData($request));
    }

    /** A calendar year, month by month. */
    public function yearly(Request $request)
    {
        return view('money.reports.yearly', $this->yearlyData($request));
    }

    public function printYearly(Request $request)
    {
        return view('money.print.yearly', $this->yearlyData($request));
    }

    private function yearlyData(Request $request): array
    {
        $year = (int) ($request->validate(['year' => ['nullable', 'integer', 'between:2000,2100']])['year'] ?? now()->year);

        $from = Carbon::create($year, 1, 1)->startOfDay();
        $to = $from->copy()->endOfYear();
        $userId = auth()->id();

        return [
            'title' => 'Yearly Report',
            'year' => $year,
            'summary' => $this->reports->summary($userId, $from, $to),
            'previous' => $this->reports->summary($userId, $from->copy()->subYear(), $to->copy()->subYear()),
            'months' => $this->reports->monthsFrom($userId, $from),
            'expenseByCategory' => $this->reports->categoryBreakdown($userId, $from, $to, 'expense'),
            'incomeByCategory' => $this->reports->categoryBreakdown($userId, $from, $to, 'income'),
        ];
    }

    private function monthlyData(Request $request): array
    {
        $month = $request->filled('month')
            ? Carbon::parse($request->month.'-01')->startOfMonth()
            : now()->startOfMonth();

        $end = $month->copy()->endOfMonth();
        $userId = auth()->id();

        return [
            'title' => 'Monthly Report',
            'month' => $month,
            'summary' => $this->reports->summary($userId, $month, $end),
            'expenseByCategory' => $this->reports->categoryBreakdown($userId, $month, $end, 'expense'),
            'incomeByCategory' => $this->reports->categoryBreakdown($userId, $month, $end, 'income'),
            'daily' => $this->reports->dailyTotals($userId, $month, $end),
            'trend' => $this->reports->monthlyTrend($userId, 12),
            'accountMovement' => $this->accountMovement($userId, $month, $end),
            'previous' => $this->reports->summary($userId, $month->copy()->subMonth(), $month->copy()->subMonth()->endOfMonth()),
        ];
    }

    /** The filtered transaction list, as a CSV. */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->search->validatedFilters($request);
        [$from, $to] = $this->search->dateRange($filters, auth()->id());

        $transactions = $this->search->query(auth()->id(), $filters, $from, $to)
            ->reorder('txn_date')->orderBy('id')->get();

        $filename = 'moneytracker-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($transactions) {
            $out = fopen('php://output', 'w');

            // BOM so Excel opens the Bengali notes in the right encoding.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Date', 'Type', 'Title', 'Category', 'Person', 'Account', 'To Account', 'Amount', 'Fee', 'VAT', 'Note']);

            foreach ($transactions as $txn) {
                fputcsv($out, [
                    $txn->txn_date->format('Y-m-d'),
                    $txn->typeLabel(),
                    $txn->title,
                    $txn->category?->fullName(),
                    $txn->person?->name,
                    $txn->account?->name,
                    $txn->toAccount?->name,
                    number_format((float) $txn->amount, 2, '.', ''),
                    number_format((float) $txn->fee, 2, '.', ''),
                    number_format((float) $txn->vat, 2, '.', ''),
                    $txn->note,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * How much each account took in and paid out over the range.
     */
    private function accountMovement(int $userId, Carbon $from, Carbon $to)
    {
        $transactions = Transaction::owned($userId)
            ->between($from->toDateString(), $to->toDateString())
            ->get(['type', 'amount', 'fee', 'vat', 'account_id', 'to_account_id']);

        return Account::owned($userId)->active()->orderBy('name')->get()->map(function (Account $account) use ($transactions) {
            $in = 0.0;
            $out = 0.0;

            foreach ($transactions as $txn) {
                $delta = $txn->effectOnAccount($account->id);
                $delta > 0 ? $in += $delta : $out += abs($delta);
            }

            $account->moved_in = round($in, 2);
            $account->moved_out = round($out, 2);

            return $account;
        })->filter(fn ($a) => $a->moved_in > 0 || $a->moved_out > 0 || (float) $a->current_balance != 0.0)->values();
    }
}
