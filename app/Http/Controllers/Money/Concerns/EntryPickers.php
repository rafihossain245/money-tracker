<?php

namespace App\Http\Controllers\Money\Concerns;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;

/** The dropdown data an entry form needs, for screens that open it as a pop-up. */
trait EntryPickers
{
    /** @return array<string, mixed> */
    private function entryPickers(): array
    {
        return [
            'entryAccounts' => Account::owned()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'entryTypes' => Transaction::TYPES,
            'incomeCategories' => Category::owned()->active()->income()->with('parent')->orderBy('name')->get(),
            'expenseCategories' => Category::owned()->active()->expense()->with('parent')->orderBy('name')->get(),
            'people' => Person::owned()->active()->orderBy('name')->get(),
        ];
    }
}
