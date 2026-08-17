<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Services\Money\ReportService;
use Illuminate\Support\Carbon;

/**
 * The screen that replaces the paper page: one date, its entries numbered the
 * way they were written down, and the day's totals underneath.
 */
class DaySheetController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function show(?string $date = null)
    {
        $day = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();
        $userId = auth()->id();

        $entries = Transaction::owned()
            ->with(['account', 'toAccount', 'category.parent', 'person'])
            ->whereDate('txn_date', $day->toDateString())
            ->orderBy('id')
            ->get();

        return view('money.day', [
            'title' => 'Day Sheet',
            'day' => $day,
            'entries' => $entries,
            'summary' => $this->reports->summary($userId, $day, $day->copy()->endOfDay()),
            'closingBalance' => $this->reports->balanceAsOf($userId, $day),
            'accounts' => Account::owned()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'incomeCategories' => Category::owned()->active()->income()->orderBy('name')->get(),
            'expenseCategories' => Category::owned()->active()->expense()->orderBy('name')->get(),
            'people' => Person::owned()->active()->orderBy('name')->get(),
            'types' => Transaction::TYPES,
            // Only days that actually have entries are worth jumping to.
            'recentDays' => Transaction::owned()
                ->selectRaw('txn_date, COUNT(*) AS entries')
                ->groupBy('txn_date')
                ->orderByDesc('txn_date')
                ->limit(14)
                ->get(),
        ]);
    }
}
