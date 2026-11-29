<?php

namespace App\Services\Money;

use App\Models\Money\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class TransactionSearch
{
    public const PERIODS = [
        'today',
        'yesterday',
        'this_week',
        'this_month',
        'custom',
        'all_time',
    ];

    /**
     * Validate the complete filter set used by the list, print and CSV views.
     *
     * @return array<string, mixed>
     */
    public function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'type' => ['nullable', Rule::in(array_keys(Transaction::TYPES))],
            'account_id' => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'person_id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        if (empty($filters['period'])) {
            $filters['period'] = isset($filters['from']) || isset($filters['to'])
                ? 'custom'
                : 'this_month';
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    public function dateRange(array $filters, int $userId): array
    {
        $today = now()->startOfDay();

        [$from, $to] = match ($filters['period']) {
            'today' => [$today->copy(), $today->copy()->endOfDay()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()->endOfDay()],
            'this_week' => [
                $today->copy()->startOfWeek(Carbon::SUNDAY),
                $today->copy()->endOfWeek(Carbon::SATURDAY),
            ],
            'all_time' => $this->allTimeRange($userId, $today),
            'custom' => $this->customRange($filters, $today),
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        };

        return $from->lte($to) ? [$from, $to] : [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Transaction>
     */
    public function query(int $userId, array $filters, Carbon $from, Carbon $to): Builder
    {
        $query = Transaction::query()
            ->owned($userId)
            ->with(['account', 'toAccount', 'category.parent', 'person'])
            ->between($from->toDateString(), $to->toDateString())
            ->orderByDesc('txn_date')
            ->orderByDesc('id');

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['account_id'])) {
            $query->where(function (Builder $q) use ($filters) {
                $q->where('account_id', $filters['account_id'])
                    ->orWhere('to_account_id', $filters['account_id']);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['person_id'])) {
            $query->where('person_id', $filters['person_id']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function (Builder $q) use ($term, $filters) {
                $q->where('title', 'like', $term)
                    ->orWhere('note', 'like', $term)
                    ->orWhere('reference', 'like', $term)
                    ->orWhereHas('account', fn (Builder $account) => $account->where('name', 'like', $term))
                    ->orWhereHas('toAccount', fn (Builder $account) => $account->where('name', 'like', $term))
                    ->orWhereHas('category', function (Builder $category) use ($term) {
                        $category->where('name', 'like', $term)
                            ->orWhereHas('parent', fn (Builder $parent) => $parent->where('name', 'like', $term));
                    })
                    ->orWhereHas('person', fn (Builder $person) => $person->where('name', 'like', $term));

                if (is_numeric($filters['q'])) {
                    $q->orWhere('amount', (float) $filters['q']);
                }
            });
        }

        return $query;
    }

    /**
     * Calculate totals from the same filtered query used for displayed rows.
     *
     * @param  Builder<Transaction>  $query
     * @return array<string, float|int>
     */
    public function summary(Builder $query): array
    {
        $row = (clone $query)->reorder()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense,
                COALESCE(SUM(CASE WHEN type = 'lend' THEN amount ELSE 0 END), 0) AS lent,
                COALESCE(SUM(CASE WHEN type = 'borrow' THEN amount ELSE 0 END), 0) AS borrowed,
                COALESCE(SUM(CASE WHEN type = 'collect' THEN amount ELSE 0 END), 0) AS collected,
                COALESCE(SUM(CASE WHEN type = 'repay' THEN amount ELSE 0 END), 0) AS repaid,
                COALESCE(SUM(fee), 0) AS fees,
                COALESCE(SUM(vat), 0) AS vat,
                COUNT(*) AS entries
            ")
            ->first();

        $income = (float) $row->income;
        $expense = (float) $row->expense;
        $fees = (float) $row->fees;
        $vat = (float) $row->vat;

        return [
            'income' => $income,
            'expense' => $expense,
            'lent' => (float) $row->lent,
            'borrowed' => (float) $row->borrowed,
            'collected' => (float) $row->collected,
            'repaid' => (float) $row->repaid,
            'fees' => $fees,
            'vat' => $vat,
            'entries' => (int) $row->entries,
            'net' => round($income - $expense - $fees - $vat, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    private function customRange(array $filters, Carbon $today): array
    {
        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'])->startOfDay()
            : (isset($filters['to']) ? Carbon::parse($filters['to'])->startOfDay() : $today->copy()->startOfMonth());
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'])->endOfDay()
            : (isset($filters['from']) ? Carbon::parse($filters['from'])->endOfDay() : $today->copy()->endOfMonth());

        return [$from, $to];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function allTimeRange(int $userId, Carbon $today): array
    {
        $range = Transaction::owned($userId)
            ->selectRaw('MIN(txn_date) AS first_date, MAX(txn_date) AS last_date')
            ->first();

        if (! $range?->first_date) {
            return [$today->copy(), $today->copy()->endOfDay()];
        }

        return [
            Carbon::parse($range->first_date)->startOfDay(),
            Carbon::parse($range->last_date)->endOfDay(),
        ];
    }
}
