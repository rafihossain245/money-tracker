<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Budget;
use App\Models\Money\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->filled('month')
            ? Carbon::parse($request->month.'-01')->startOfMonth()
            : now()->startOfMonth();

        $userId = auth()->id();

        $spent = DB::table('mm_transactions')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->where('type', 'expense')
            ->whereBetween('txn_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->groupBy('category_id')
            ->pluck(DB::raw('SUM(amount)'), 'category_id');

        $budgets = Budget::owned()->with('category')
            ->whereDate('month', $month->toDateString())
            ->get()
            ->map(function (Budget $budget) use ($spent) {
                $used = (float) ($spent[$budget->category_id] ?? 0);
                $limit = (float) $budget->amount;

                $budget->spent = $used;
                $budget->left = round($limit - $used, 2);
                $budget->percent = $limit > 0 ? min(100, round($used / $limit * 100, 1)) : 0;
                $budget->over = $used > $limit;

                return $budget;
            })
            ->sortByDesc('percent')
            ->values();

        $categories = Category::owned()->active()->expense()->with('parent')->orderBy('name')->get();

        // Spending that has no ceiling yet is the part a budget page usually hides.
        $unbudgeted = $categories
            ->reject(fn (Category $category) => $budgets->contains('category_id', $category->id))
            ->map(fn (Category $category) => ['category' => $category, 'spent' => (float) ($spent[$category->id] ?? 0)])
            ->filter(fn (array $row) => $row['spent'] > 0)
            ->sortByDesc('spent')
            ->values();

        // Days still to be lived on what is left, counting today.
        $daysLeft = match (true) {
            $month->isSameMonth(now()) => (int) now()->startOfDay()->diffInDays($month->copy()->endOfMonth()->startOfDay()) + 1,
            $month->isFuture() => $month->daysInMonth,
            default => 0,
        };

        return view('money.budgets.index', [
            'title' => 'Budgets',
            'month' => $month,
            'budgets' => $budgets,
            'unbudgeted' => $unbudgeted,
            'daysLeft' => $daysLeft,
            'categories' => $categories,
            'totalBudget' => $budgets->sum('amount'),
            'totalSpent' => $budgets->sum('spent'),
        ]);
    }

    public function store(Request $request)
    {
        $userId = auth()->id();

        $data = $request->validate([
            'category_id' => [
                'required',
                Rule::exists('mm_categories', 'id')->where('user_id', $userId)->whereNull('deleted_at'),
            ],
            'month' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        // One budget per category per month; saving the same pair again just
        // changes the number.
        Budget::updateOrCreate(
            [
                'user_id' => $userId,
                'category_id' => $data['category_id'],
                'month' => Carbon::parse($data['month'].'-01')->startOfMonth()->toDateString(),
            ],
            ['amount' => $data['amount']]
        );

        return back()->with('success', 'Budget saved.');
    }

    public function destroy(Budget $budget)
    {
        abort_unless($budget->user_id === auth()->id(), 404);

        $budget->delete();

        return back()->with('success', 'Budget removed.');
    }

    /** Copy last month's ceilings forward, so budgets do not have to be retyped. */
    public function copyPrevious(Request $request)
    {
        $month = Carbon::parse($request->input('month', now()->format('Y-m')).'-01')->startOfMonth();
        $previous = $month->copy()->subMonth();
        $userId = auth()->id();

        $copied = 0;

        foreach (Budget::owned()->whereDate('month', $previous->toDateString())->get() as $budget) {
            Budget::updateOrCreate(
                ['user_id' => $userId, 'category_id' => $budget->category_id, 'month' => $month->toDateString()],
                ['amount' => $budget->amount]
            );
            $copied++;
        }

        return back()->with(
            $copied ? 'success' : 'info',
            $copied ? "Copied {$copied} budgets from ".$previous->format('F Y').'.'
                    : 'Nothing to copy — '.$previous->format('F Y').' had no budgets.'
        );
    }
}
