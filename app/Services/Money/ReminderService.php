<?php

namespace App\Services\Money;

use App\Models\Money\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Loans that are late, or about to be. */
class ReminderService
{
    public function __construct(private ReportService $reports) {}

    /**
     * People whose balance is still open and who have a loan, in that same
     * direction, due within the coming week or already past.
     *
     * @return Collection<int, array{id:int, name:string, balance:float, due:Carbon}>
     */
    public function loans(int $userId, int $days = 7): Collection
    {
        $limit = now()->addDays($days)->toDateString();

        return $this->reports->peopleBalances($userId)
            ->filter(fn ($person) => abs($person->balance) >= 0.01)
            ->map(function ($person) use ($userId, $limit) {
                $due = Transaction::owned($userId)
                    ->where('person_id', $person->id)
                    ->where('type', $person->balance > 0 ? 'lend' : 'borrow')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<=', $limit)
                    ->min('due_date');

                return $due ? [
                    'id' => $person->id,
                    'name' => $person->name,
                    'balance' => $person->balance,
                    'due' => Carbon::parse($due),
                ] : null;
            })
            ->filter()
            ->sortBy('due')
            ->values();
    }
}
