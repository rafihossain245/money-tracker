<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Requests\Money\RecurringRequest;
use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Recurring;
use App\Models\Money\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Nothing is posted on its own. A due entry waits for a tap, because a bill's
 * amount changes and money should not appear in the books unseen.
 */
class RecurringController extends Controller
{
    public function index(Request $request)
    {
        $editing = $request->filled('edit')
            ? Recurring::owned()->findOrFail($request->input('edit'))
            : null;

        return view('money.recurring.index', [
            'title' => 'Recurring',
            'items' => Recurring::owned()->with(['account', 'toAccount', 'category.parent', 'person'])
                ->orderByDesc('is_active')->orderBy('next_date')->get(),
            'editing' => $editing,
            'accounts' => Account::owned()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'categories' => Category::owned()->active()->with('parent')->orderBy('name')->get(),
            'people' => Person::owned()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(RecurringRequest $request)
    {
        $data = $request->validated();

        Recurring::create($data + ['next_date' => $data['start_date'], 'is_active' => true]);

        return redirect()->route('money.recurring.index')->with('success', 'Recurring entry added.');
    }

    public function update(RecurringRequest $request, Recurring $recurring)
    {
        abort_unless($recurring->user_id === auth()->id(), 404);

        $recurring->fill($request->validated());
        $recurring->is_active = $request->boolean('is_active');

        // A new schedule starts counting again.
        if ($recurring->isDirty(['start_date', 'frequency'])) {
            $recurring->runs = 0;
            $recurring->next_date = $recurring->start_date;
        }

        $recurring->save();

        return redirect()->route('money.recurring.index')->with('success', 'Recurring entry updated.');
    }

    public function destroy(Recurring $recurring)
    {
        abort_unless($recurring->user_id === auth()->id(), 404);

        $recurring->delete();

        return back()->with('success', 'Recurring entry removed. Entries already posted stay.');
    }

    /** Write the due entry into the ledger. */
    public function post(Request $request, Recurring $recurring)
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01', 'max:999999999']]);

        return $this->handleDue($request, $recurring, function (Recurring $item) use ($data) {
            if (! $item->isPostable()) {
                return ['error', 'An account, category or person on this entry is no longer active. Edit it first.'];
            }

            // Paid early means paid today, not on a day that has not happened.
            $date = $item->next_date->min(Carbon::today());

            Transaction::create($item->only([
                'user_id', 'type', 'fee', 'vat', 'account_id', 'to_account_id', 'category_id', 'person_id', 'title', 'note',
            ]) + ['amount' => $data['amount'], 'txn_date' => $date->toDateString()]);

            $item->advance();

            return ['success', 'Entry posted.'];
        });
    }

    public function skip(Request $request, Recurring $recurring)
    {
        return $this->handleDue($request, $recurring, function (Recurring $item) {
            $item->advance();

            return ['success', 'Skipped this time.'];
        });
    }

    /**
     * The button carries the due date it was showing. Under a row lock, a second
     * click then finds the date has moved and does nothing.
     */
    private function handleDue(Request $request, Recurring $recurring, callable $action)
    {
        abort_unless($recurring->user_id === auth()->id(), 404);

        [$level, $message] = DB::transaction(function () use ($request, $recurring, $action) {
            $item = Recurring::lockForUpdate()->findOrFail($recurring->id);

            if (! $item->is_active || $item->next_date->toDateString() !== $request->input('due')) {
                return ['info', 'That one was already handled.'];
            }

            return $action($item);
        });

        return back()->with($level, $message);
    }
}
