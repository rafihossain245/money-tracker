<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Account;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Services\Money\ReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "কে কত পাবে, কাকে কত দিতে হবে" — the lending side of the notebook.
 */
class PersonController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index()
    {
        return view('money.people.index', [
            'title' => 'People',
            'people' => $this->reports->peopleBalances(auth()->id()),
            'totals' => $this->reports->lendingTotals(auth()->id()),
            'relations' => Person::RELATIONS,
        ]);
    }

    public function store(Request $request)
    {
        Person::create($this->validated($request));

        return back()->with('success', 'Person added.');
    }

    public function update(Request $request, Person $person)
    {
        abort_unless($person->user_id === auth()->id(), 404);

        $person->update($this->validated($request));

        return back()->with('success', 'Person updated.');
    }

    public function destroy(Person $person)
    {
        abort_unless($person->user_id === auth()->id(), 404);

        // Same rule as accounts: history is never silently detached.
        if ($person->transactions()->exists()) {
            $person->update(['is_active' => false]);

            return back()->with('info', 'That person has transactions, so they were deactivated instead of deleted.');
        }

        $person->delete();

        return back()->with('success', 'Person removed.');
    }

    /** Everything that moved between me and one person, with a running balance. */
    public function ledger(Person $person)
    {
        abort_unless($person->user_id === auth()->id(), 404);

        $transactions = Transaction::owned()
            ->with(['account', 'category'])
            ->where('person_id', $person->id)
            ->orderBy('txn_date')
            ->orderBy('id')
            ->get();

        $running = (float) $person->opening_balance;
        $rows = $transactions->map(function (Transaction $txn) use (&$running) {
            $delta = $txn->effectOnPerson();
            $running += $delta;

            return ['txn' => $txn, 'delta' => $delta, 'balance' => round($running, 2)];
        })->reverse()->values();

        return view('money.people.ledger', [
            'title' => $person->name . ' — Ledger',
            'person' => $person,
            'rows' => $rows,
            'balance' => round($running, 2),
            'accounts' => Account::owned()->active()->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'relation' => ['nullable', 'string', 'max:40'],
            // Always entered as a positive number; the direction below decides
            // the sign, so nobody has to remember to type a minus.
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'balance_direction' => ['nullable', Rule::in(['receivable', 'payable'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $amount = abs((float) ($data['opening_balance'] ?? 0));

        // Stored signed: positive = they owe me (পাবো), negative = I owe them (দিবো).
        $data['opening_balance'] = ($data['balance_direction'] ?? 'receivable') === 'payable'
            ? -$amount
            : $amount;

        unset($data['balance_direction']);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
