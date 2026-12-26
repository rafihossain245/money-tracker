<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Account;
use App\Models\Money\Budget;
use App\Models\Money\Recurring;
use App\Models\Money\SavingsGoal;
use App\Models\Money\Transaction;
use App\Services\Money\ReminderService;
use App\Services\Money\ReportService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(ReminderService $reminders)
    {
        $userId = auth()->id();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $today = now()->startOfDay();

        $summary = $this->reports->summary($userId, $monthStart, $monthEnd);
        $todaySummary = $this->reports->summary($userId, $today, $today->copy()->endOfDay());
        $lending = $this->reports->lendingTotals($userId);
        $entries = Transaction::owned()->count();

        return view('money.dashboard', [
            'title' => 'Home',
            'entries' => $entries,
            'steps' => $this->firstSteps($entries),
            'dueRecurring' => Recurring::owned()->due()->orderBy('next_date')->get(),
            'dueLoans' => $reminders->loans($userId),
            'summary' => $summary,
            'todaySummary' => $todaySummary,
            'lending' => $lending,
            'available' => $this->reports->availableBalance($userId),
            'total' => $this->reports->totalBalance($userId),
            'accounts' => Account::owned()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'people' => $this->reports->peopleBalances($userId)->filter(fn ($p) => abs($p->balance) > 0.001)->take(6),
            'recent' => Transaction::owned()->with(['account', 'toAccount', 'category', 'person'])
                ->orderByDesc('txn_date')->orderByDesc('id')->limit(8)->get(),
            'trend' => $this->reports->monthlyTrend($userId, 6),
            'byCategory' => $this->reports->categoryBreakdown($userId, $monthStart, $monthEnd)->take(6),
            'budgets' => $this->budgetProgress($userId),
            'goals' => SavingsGoal::owned()->with('account')->where('status', 'active')->orderBy('target_date')->limit(3)->get(),
        ]);
    }

    /**
     * What a new ledger needs, and whether each is done. Null once the advice has
     * served its purpose: all done, ten entries in, or an account that has ended
     * and could not act on it.
     *
     * @return array{opening: bool, entry: bool, plan: bool}|null
     */
    private function firstSteps(int $entries): ?array
    {
        if ($entries >= 10 || ! auth()->user()->canWrite()) {
            return null;
        }

        $done = [
            'opening' => Account::owned()->where('opening_balance', '!=', 0)->exists(),
            'entry' => $entries > 0,
            'plan' => Budget::owned()->exists() || Recurring::owned()->exists(),
        ];

        return in_array(false, $done, true) ? $done : null;
    }

    /**
     * This month's budgets with what has already been spent against each.
     */
    private function budgetProgress(int $userId)
    {
        $month = now()->startOfMonth();

        $spentByCategory = DB::table('mm_transactions')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->where('type', 'expense')
            ->whereBetween('txn_date', [$month->toDateString(), now()->endOfMonth()->toDateString()])
            ->groupBy('category_id')
            ->pluck(DB::raw('SUM(amount)'), 'category_id');

        return Budget::owned($userId)
            ->with('category')
            ->whereDate('month', $month->toDateString())
            ->get()
            ->map(function (Budget $budget) use ($spentByCategory) {
                $spent = (float) ($spentByCategory[$budget->category_id] ?? 0);
                $limit = (float) $budget->amount;

                $budget->spent = $spent;
                $budget->percent = $limit > 0 ? min(100, round($spent / $limit * 100, 1)) : 0;
                $budget->over = $spent > $limit;

                return $budget;
            })
            ->sortByDesc('percent')
            ->take(5);
    }
}
