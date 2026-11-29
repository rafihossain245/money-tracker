<?php

namespace App\Http\Controllers\Money\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
}
