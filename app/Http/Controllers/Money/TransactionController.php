<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Requests\Money\TransactionRequest;
use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Services\Money\TransactionSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionSearch $search,
    ) {}

    public function index(Request $request)
    {
        $filters = $this->search->validatedFilters($request);
        [$from, $to] = $this->search->dateRange($filters, auth()->id());
        $query = $this->search->query(auth()->id(), $filters, $from, $to);
        $summary = $this->search->summary(clone $query);

        return view('money.transactions.index', [
            'title' => 'Transactions',
            'transactions' => $query->paginate(10)->withQueryString(),
            'summary' => $summary,
            'from' => $from,
            'to' => $to,
            'period' => $filters['period'],
            'filters' => $filters,
            'filterAccounts' => Account::owned()->orderBy('sort_order')->orderBy('name')->get(),
            'filterCategories' => Category::owned()->with('parent')->orderBy('name')->get(),
            'filterPeople' => Person::owned()->orderBy('name')->get(),
        ] + $this->pickers());
    }

    public function print(Request $request)
    {
        $filters = $this->search->validatedFilters($request);
        [$from, $to] = $this->search->dateRange($filters, auth()->id());
        $query = $this->search->query(auth()->id(), $filters, $from, $to);

        return view('money.print.transactions', [
            'title' => 'Print Transactions',
            'transactions' => $query->get(),
            'summary' => $this->search->summary($query),
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request)
    {
        $returnAccount = $request->filled('return_account_id')
            ? Account::owned()->active()->findOrFail($request->input('return_account_id'))
            : null;

        // "Copy" on an old entry. The receipt, its reference and the return
        // date belong to that one payment, so they are left behind.
        $source = $request->filled('copy')
            ? Transaction::owned()->findOrFail($request->input('copy'))
            : null;

        $transaction = $source
            ? $source->replicate(['attachment', 'reference', 'due_date'])->fill(['txn_date' => now()->toDateString()])
            : new Transaction([
                'type' => $request->input('type', 'expense'),
                'txn_date' => $request->input('date', now()->toDateString()),
                'account_id' => $request->input('account_id'),
                'person_id' => $request->input('person_id'),
            ]);

        return view('money.transactions.create', [
            'title' => 'নতুন লেনদেন',
            'copied' => $source !== null,
            'transaction' => $transaction,
            'returnAccountId' => $returnAccount?->id,
            'recent' => Transaction::owned()->with(['account', 'toAccount', 'category.parent', 'person'])
                ->orderByDesc('id')->limit(8)->get(),
        ] + $this->pickers());
    }

    public function store(TransactionRequest $request)
    {
        $data = $request->validated();
        $data['attachment'] = $this->storeAttachment($request);

        $transaction = DB::transaction(fn () => Transaction::create($this->withNewNames($data)));

        return $this->redirectAfterWrite($request, $transaction, 'Entry saved.');
    }

    public function edit(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->user_id === auth()->id(), 404);

        return view('money.transactions.edit', [
            'title' => 'Edit Entry',
            'transaction' => $transaction,
            'returnTo' => $this->localReturn($request)
                ?? route('money.day', ['date' => $transaction->txn_date->toDateString()]),
        ] + $this->pickers());
    }

    public function update(TransactionRequest $request, Transaction $transaction)
    {
        abort_unless($transaction->user_id === auth()->id(), 404);

        $data = $request->validated();

        if ($path = $this->storeAttachment($request)) {
            $this->deleteAttachment($transaction->attachment);
            $data['attachment'] = $path;
        } else {
            unset($data['attachment']);
        }

        DB::transaction(fn () => $transaction->update($this->withNewNames($data)));

        return $this->redirectAfterWrite($request, $transaction, 'Entry updated.');
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->user_id === auth()->id(), 404);

        $date = $transaction->txn_date->toDateString();
        $transaction->delete();

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Entry deleted.']);
        }

        return redirect()
            ->to($this->localReturn($request) ?? route('money.day', ['date' => $date]))
            ->with('success', 'Entry deleted.');
    }

    /**
     * Turns a name typed on the entry form into a person or category of the
     * signed-in user, reusing one that already has that name.
     */
    private function withNewNames(array $data): array
    {
        if ($name = $data['new_person'] ?? null) {
            $person = Person::owned()->where('name', $name)->first()
                ?? Person::create(['name' => $name, 'is_active' => true]);
            $person->update(['is_active' => true]);
            $data['person_id'] = $person->id;
        }

        if ($name = $data['new_category'] ?? null) {
            $category = Category::owned()->where('name', $name)->where('type', $data['type'])->first()
                ?? Category::create(['name' => $name, 'type' => $data['type'], 'is_active' => true]);
            $category->update(['is_active' => true]);
            $data['category_id'] = $category->id;
        }

        unset($data['new_person'], $data['new_category']);

        return $data;
    }

    /** `return_to` is user input, so anything leading off this site is ignored. */
    private function localReturn(Request $request): ?string
    {
        $target = $request->input('return_to');

        return is_string($target) && str_starts_with($target, url('/').'/') ? $target : null;
    }

    /**
     * Dropdown data every transaction screen needs.
     */
    private function pickers(): array
    {
        return [
            'accounts' => Account::owned()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'incomeCategories' => Category::owned()->active()->income()->with('parent')->orderBy('name')->get(),
            'expenseCategories' => Category::owned()->active()->expense()->with('parent')->orderBy('name')->get(),
            'people' => Person::owned()->active()->orderBy('name')->get(),
            'types' => Transaction::TYPES,
        ];
    }

    /** The receipt, shown only to the person who owns the entry. */
    public function attachment(Transaction $transaction)
    {
        abort_unless($transaction->user_id === auth()->id() && $transaction->attachment, 404);

        $path = $this->attachmentPath($transaction->attachment);
        abort_unless(is_file($path), 404);

        return response()->file($path);
    }

    /** Receipts uploaded before they went private still sit under public/. */
    private function attachmentPath(string $stored): string
    {
        return str_starts_with($stored, 'uploads/')
            ? public_path($stored)
            : Storage::disk('local')->path($stored);
    }

    private function storeAttachment(Request $request): ?string
    {
        return $request->hasFile('attachment')
            ? $request->file('attachment')->store('receipts', 'local')
            : null;
    }

    private function deleteAttachment(?string $path): void
    {
        if ($path && is_file($this->attachmentPath($path))) {
            unlink($this->attachmentPath($path));
        }
    }

    /**
     * "Save and add another" keeps the day sheet open on the same date, which is
     * how a whole day gets entered in one sitting.
     */
    private function redirectAfterWrite(Request $request, Transaction $transaction, string $message)
    {
        if ($request->boolean('save_and_new')) {
            $params = ['date' => $transaction->txn_date->toDateString()];

            if ($request->filled('return_account_id')) {
                $account = Account::owned()->active()->findOrFail($request->input('return_account_id'));
                $params['account_id'] = $account->id;
                $params['return_account_id'] = $account->id;
            }

            return redirect()
                ->route('money.transactions.create', $params)
                ->with('success', $message);
        }

        if ($request->filled('return_account_id')) {
            $account = Account::owned()->active()->findOrFail($request->input('return_account_id'));

            return redirect()
                ->route('money.accounts.ledger', $account)
                ->with('success', $message);
        }

        return redirect()
            ->to($this->localReturn($request) ?? route('money.day', ['date' => $transaction->txn_date->toDateString()]))
            ->with('success', $message);
    }
}
