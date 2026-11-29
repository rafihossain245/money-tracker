<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Money\Concerns\EntryPickers;
use App\Http\Controllers\Money\Concerns\ReadsPeriod;
use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Transaction;
use App\Services\Money\BalanceService;
use App\Services\Money\StatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    use EntryPickers;
    use ReadsPeriod;

    public function __construct(private BalanceService $balances) {}

    /** The account cards, with every account's transactions underneath. */
    public function index(Request $request, StatementService $statements)
    {
        // Opens on the last two weeks; `all=1` asks for everything.
        [$from, $to] = $this->period($request, now()->startOfDay()->subDays(13));
        $q = (string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $feed = $statements->feed(auth()->id(), $from, $to ?? Carbon::parse('9999-12-31'));

        return view('money.accounts.index', [
            'title' => 'Accounts',
            'from' => $from,
            'to' => $to,
            'q' => $q,
            'visible' => $this->paginate($this->visibleRows($feed['rows'], $q), $request),
            'today' => $statements->feed(auth()->id(), now()->startOfDay(), now()->startOfDay()),
        ] + $feed + $this->cards());
    }

    /** @return array<string, mixed> */
    private function cards(): array
    {
        return [
            'accounts' => Account::owned()->orderBy('sort_order')->orderBy('name')->get(),
            'types' => Account::TYPES,
        ] + $this->entryPickers();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $account = Account::create($data);
        $this->balances->recalculate($account);

        return back()->with('success', 'Account added.');
    }

    public function update(Request $request, Account $account)
    {
        abort_unless($account->user_id === auth()->id(), 404);

        $account->update($this->validated($request));
        // Opening balance may have moved, so the running total has to follow.
        $this->balances->recalculate($account);

        return back()->with('success', 'Account updated.');
    }

    public function destroy(Account $account)
    {
        abort_unless($account->user_id === auth()->id(), 404);

        // Deleting an account that still carries history would orphan those
        // rows' balances, so it is deactivated instead.
        $hasHistory = Transaction::owned()
            ->where(function ($q) use ($account) {
                $q->where('account_id', $account->id)->orWhere('to_account_id', $account->id);
            })
            ->exists();

        if ($hasHistory) {
            $account->update(['is_active' => false]);

            return back()->with('info', 'That account has transactions, so it was deactivated instead of deleted.');
        }

        $account->delete();

        return back()->with('success', 'Account deleted.');
    }

    /** One account's statement on screen, optionally for a date range. */
    public function ledger(Request $request, Account $account, StatementService $statements)
    {
        abort_unless($account->user_id === auth()->id(), 404);

        [$from, $to] = $this->period($request);
        $q = (string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $statement = $statements->account($account, $from, $to ?? Carbon::parse('9999-12-31'));

        return view('money.accounts.ledger', [
            'title' => $account->name.' — Statement',
            'account' => $account,
            'from' => $from,
            'to' => $to,
            'q' => $q,
            'visible' => $this->paginate($this->visibleRows($statement['rows'], $q), $request),
            'today' => $statements->account($account, now()->startOfDay(), now()->startOfDay()),
        ] + $statement + $this->cards());
    }

    /**
     * Balance milano: what is really in hand or in the bank today. The gap is
     * written as an ordinary entry, so it stays visible and can be deleted.
     */
    public function reconcile(Request $request, Account $account, StatementService $statements)
    {
        abort_unless($account->user_id === auth()->id() && $account->is_active, 404);

        $data = $request->validate(['actual' => ['required', 'numeric', 'min:-999999999', 'max:999999999']]);

        $today = now()->startOfDay();
        $difference = round((float) $data['actual'] - $statements->account($account, null, $today)['closing'], 2);

        if (abs($difference) < 0.01) {
            return back()->with('info', 'The balance already matches.');
        }

        $type = $difference > 0 ? 'income' : 'expense';
        $category = Category::firstOrCreate(
            ['user_id' => auth()->id(), 'name' => 'Balance Adjustment', 'type' => $type],
            ['is_active' => true],
        );

        Transaction::create([
            'type' => $type,
            'amount' => abs($difference),
            'account_id' => $account->id,
            'category_id' => $category->id,
            'txn_date' => $today->toDateString(),
            'title' => 'Balance adjustment',
            'note' => 'Matched to an actual balance of '.taka($data['actual'], 2),
        ]);

        return back()->with('success', 'Adjusted by '.taka($difference, 2).'.');
    }

    /** Manual repair for when data was changed outside the app. */
    public function recalculate()
    {
        $count = $this->balances->recalculateAll(auth()->id());

        return back()->with('success', "Recalculated {$count} account balances.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'account_number' => ['nullable', 'string', 'max:80'],
            'opening_balance' => ['nullable', 'numeric', 'min:-999999999', 'max:999999999'],
            'color' => ['nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        // Unchecked boxes are absent from the payload, so they are read off the
        // request rather than taken from the validated set.
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['include_in_total'] = $request->boolean('include_in_total');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
