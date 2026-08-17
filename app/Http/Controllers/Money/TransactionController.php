<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Requests\Money\TransactionRequest;
use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Services\Money\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TransactionController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->resolveRange($request);

        $query = Transaction::query()
            ->owned()
            ->with(['account', 'toAccount', 'category.parent', 'person'])
            ->between($from->toDateString(), $to->toDateString())
            ->orderByDesc('txn_date')
            ->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('account_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('account_id', $request->account_id)
                    ->orWhere('to_account_id', $request->account_id);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('person_id')) {
            $query->where('person_id', $request->person_id);
        }

        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('note', 'like', $term)
                    ->orWhere('reference', 'like', $term);
            });
        }

        return view('money.transactions.index', [
            'title' => 'Transactions',
            'transactions' => $query->paginate(25)->withQueryString(),
            'summary' => $this->reports->summary(auth()->id(), $from, $to),
            'from' => $from,
            'to' => $to,
        ] + $this->pickers());
    }

    public function create(Request $request)
    {
        return view('money.transactions.create', [
            'title' => 'Add Entry',
            'transaction' => new Transaction([
                'type' => $request->input('type', 'expense'),
                'txn_date' => $request->input('date', now()->toDateString()),
                'account_id' => $request->input('account_id'),
                'person_id' => $request->input('person_id'),
            ]),
        ] + $this->pickers());
    }

    public function store(TransactionRequest $request)
    {
        $data = $request->validated();
        $data['attachment'] = $this->storeAttachment($request);

        $transaction = Transaction::create($data);

        return $this->redirectAfterWrite($request, $transaction, 'Entry saved.');
    }

    public function edit(Transaction $transaction)
    {
        abort_unless($transaction->user_id === auth()->id(), 404);

        return view('money.transactions.edit', [
            'title' => 'Edit Entry',
            'transaction' => $transaction,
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

        $transaction->update($data);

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
            ->to($request->input('return_to') ?: route('money.day', ['date' => $date]))
            ->with('success', 'Entry deleted.');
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

    /**
     * Defaults to the current month when no range is supplied.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->from)->startOfDay()
            : now()->startOfMonth();

        $to = $request->filled('to')
            ? Carbon::parse($request->to)->endOfDay()
            : now()->endOfMonth();

        return $from->lte($to) ? [$from, $to] : [$to, $from];
    }

    private function storeAttachment(Request $request): ?string
    {
        if (!$request->hasFile('attachment')) {
            return null;
        }

        $path = 'uploads/money/';

        if (!file_exists(public_path($path))) {
            mkdir(public_path($path), 0755, true);
        }

        $file = $request->file('attachment');
        $name = uniqid('mm_') . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path($path), $name);

        return $path . $name;
    }

    private function deleteAttachment(?string $path): void
    {
        if ($path && file_exists(public_path($path))) {
            unlink(public_path($path));
        }
    }

    /**
     * "Save and add another" keeps the day sheet open on the same date, which is
     * how a whole day gets entered in one sitting.
     */
    private function redirectAfterWrite(Request $request, Transaction $transaction, string $message)
    {
        if ($request->boolean('save_and_new')) {
            return redirect()
                ->route('money.transactions.create', ['date' => $transaction->txn_date->toDateString()])
                ->with('success', $message);
        }

        return redirect()
            ->to($request->input('return_to') ?: route('money.day', ['date' => $transaction->txn_date->toDateString()]))
            ->with('success', $message);
    }
}
