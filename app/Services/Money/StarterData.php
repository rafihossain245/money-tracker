<?php

namespace App\Services\Money;

use App\Models\Money\Account;
use App\Models\Money\Category;

/**
 * What a new ledger starts with. Safe to run again: everything is matched on
 * name, so nothing is duplicated or overwritten.
 */
class StarterData
{
    private const ACCOUNTS = [
        ['name' => 'Cash', 'type' => 'cash', 'color' => '#16a34a'],
        ['name' => 'Bank', 'type' => 'bank', 'color' => '#2563eb'],
        ['name' => 'bKash', 'type' => 'mobile', 'color' => '#db2777'],
        ['name' => 'Nagad', 'type' => 'mobile', 'color' => '#ea580c'],
        ['name' => 'Savings', 'type' => 'savings', 'color' => '#0891b2'],
    ];

    private const CATEGORIES = [
        'expense' => [
            'Food' => '#f97316',
            'Transportation' => '#0ea5e9',
            'House Rent' => '#8b5cf6',
            'Family' => '#ec4899',
            'Utilities' => '#eab308',
            'Mobile & Internet' => '#06b6d4',
            'Medical' => '#ef4444',
            'Shopping' => '#a855f7',
            'Education' => '#3b82f6',
            'Charity' => '#10b981',
            'Bank Charges' => '#94a3b8',
            'Other Expense' => '#64748b',
        ],
        'income' => [
            'Salary' => '#16a34a',
            'Business' => '#0d9488',
            'Rent Received' => '#22c55e',
            'Advance Received' => '#84cc16',
            'Gift' => '#f59e0b',
            'Investment Return' => '#14b8a6',
            'Other Income' => '#6b7280',
        ],
    ];

    public function seed(int $userId): void
    {
        foreach (self::ACCOUNTS as $order => $account) {
            Account::firstOrCreate(
                ['user_id' => $userId, 'name' => $account['name']],
                $account + ['opening_balance' => 0, 'include_in_total' => true, 'is_active' => true, 'sort_order' => $order + 1]
            );
        }

        foreach (self::CATEGORIES as $type => $categories) {
            $order = 0;

            foreach ($categories as $name => $color) {
                Category::firstOrCreate(
                    ['user_id' => $userId, 'name' => $name, 'type' => $type],
                    ['color' => $color, 'sort_order' => ++$order, 'is_active' => true]
                );
            }
        }
    }
}
