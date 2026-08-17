<?php

namespace Database\Seeders;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Starter accounts and categories, taken from the notebook the app replaces.
 * Safe to run more than once — everything is matched on name.
 */
class MoneySetupSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command?->warn('No users found. Run UserSeeder first.');

            return;
        }

        foreach ($users as $user) {
            $this->seedAccounts($user->id);
            $this->seedCategories($user->id);
        }

        $this->command?->info('Money defaults ready for ' . $users->count() . ' user(s).');
    }

    private function seedAccounts(int $userId): void
    {
        // include_in_total is false for money that is real but not spendable today.
        $accounts = [
            ['name' => 'Cash', 'type' => 'cash', 'color' => '#16a34a', 'include_in_total' => true, 'sort_order' => 1],
            ['name' => 'DBBL', 'type' => 'bank', 'color' => '#2563eb', 'include_in_total' => true, 'sort_order' => 2],
            ['name' => 'bKash', 'type' => 'mobile', 'color' => '#db2777', 'include_in_total' => true, 'sort_order' => 3],
            ['name' => 'Nagad', 'type' => 'mobile', 'color' => '#ea580c', 'include_in_total' => true, 'sort_order' => 4],
            ['name' => 'Savings', 'type' => 'savings', 'color' => '#0891b2', 'include_in_total' => true, 'sort_order' => 5],
            ['name' => 'Invest', 'type' => 'investment', 'color' => '#7c3aed', 'include_in_total' => false, 'sort_order' => 6],
            ['name' => 'Abbu SB', 'type' => 'other', 'color' => '#64748b', 'include_in_total' => false, 'sort_order' => 7],
        ];

        foreach ($accounts as $account) {
            Account::firstOrCreate(
                ['user_id' => $userId, 'name' => $account['name']],
                $account + ['user_id' => $userId, 'opening_balance' => 0, 'is_active' => true]
            );
        }
    }

    private function seedCategories(int $userId): void
    {
        $expense = [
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
        ];

        $income = [
            'Salary' => '#16a34a',
            'Business' => '#0d9488',
            'Rent Received' => '#22c55e',
            'Advance Received' => '#84cc16',
            'Gift' => '#f59e0b',
            'Investment Return' => '#14b8a6',
            'Other Income' => '#6b7280',
        ];

        $order = 0;

        foreach ($expense as $name => $color) {
            Category::firstOrCreate(
                ['user_id' => $userId, 'name' => $name, 'type' => 'expense'],
                ['color' => $color, 'sort_order' => ++$order, 'is_active' => true]
            );
        }

        $order = 0;

        foreach ($income as $name => $color) {
            Category::firstOrCreate(
                ['user_id' => $userId, 'name' => $name, 'type' => 'income'],
                ['color' => $color, 'sort_order' => ++$order, 'is_active' => true]
            );
        }
    }
}
