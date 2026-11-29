<?php

namespace App\Http\Controllers\Money\Concerns;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** The from/to filter shared by the ledger on screen and the printed statement. */
trait ReadsPeriod
{
    /**
     * `?all=1` means from the beginning; reversed dates are swapped.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function period(Request $request, ?Carbon $defaultFrom = null): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = ! empty($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null;
        $to = ! empty($data['to']) ? Carbon::parse($data['to'])->startOfDay() : null;

        if (! $from && ! $to && ! $request->boolean('all')) {
            $from = $defaultFrom?->copy();
        }

        return $from && $to && $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    /**
     * One page of the rows. Balances were worked out over the whole period
     * first, so every row keeps its true figure whichever page it lands on.
     */
    private function paginate(Collection $rows, Request $request): LengthAwarePaginator
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'in:25,50,100'],
        ]);
        $size = (int) ($data['per_page'] ?? 25);
        // Past the end, for example after deleting the last row, means the last page.
        $page = min((int) ($data['page'] ?? 1), max(1, (int) ceil($rows->count() / $size)));

        return (new LengthAwarePaginator($rows->forPage($page, $size)->values(), $rows->count(), $size, $page, [
            'path' => $request->url(),
        ]))->appends($request->except('page'))->fragment('ledger');
    }

    /** Rows newest first, narrowed by the search box. */
    private function visibleRows(Collection $rows, string $q): Collection
    {
        $needle = Str::lower(trim($q));

        return $rows->reverse()->filter(function (array $row) use ($needle) {
            $txn = $row['txn'];

            return $needle === '' || Str::contains(Str::lower(implode(' ', [
                $txn->title, $txn->note, $txn->reference, $txn->category?->fullName(), $txn->person?->name,
                $txn->account?->name, number_format((float) $txn->amount, 2, '.', ''),
            ])), $needle);
        })->values();
    }
}
