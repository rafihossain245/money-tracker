<?php

namespace App\Http\Requests\Money;

use App\Models\Money\Recurring;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** The same ownership and type rules as an entry, with a schedule instead of a date. */
class RecurringRequest extends TransactionRequest
{
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['txn_date', 'due_date', 'reference', 'attachment']) + [
            'frequency' => ['required', Rule::in(array_keys(Recurring::FREQUENCIES))],
            'start_date' => ['required', 'date'],
        ];
    }
}
