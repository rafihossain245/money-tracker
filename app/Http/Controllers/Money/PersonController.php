<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Money\Concerns\ReadsPeriod;
use App\Models\Money\Person;
use App\Services\Money\ReportService;
use App\Services\Money\StatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * "কে কত পাবে, কাকে কত দিতে হবে" — the lending side of the notebook.
 */
class PersonController extends Controller
{
    use ReadsPeriod;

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

    /** One person's statement on screen, optionally for a date range. */
    public function ledger(Request $request, Person $person, StatementService $statements)
    {
        abort_unless($person->user_id === auth()->id(), 404);

        [$from, $to] = $this->period($request);
        $q = (string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $statement = $statements->person($person, $from, $to ?? Carbon::parse('9999-12-31'));

        return view('money.people.ledger', [
            'title' => $person->name.' — Statement',
            'person' => $person,
            // Where things stand today, whatever the filter shows.
            'balance' => $person->balance(),
            'from' => $from,
            'to' => $to,
            'q' => $q,
            'visible' => $this->paginate($this->visibleRows($statement['rows'], $q), $request),
            'today' => $statements->person($person, now()->startOfDay(), now()->startOfDay()),
        ] + $statement);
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
