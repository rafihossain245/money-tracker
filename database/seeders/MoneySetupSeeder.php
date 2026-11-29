<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Money\StarterData;
use Illuminate\Database\Seeder;

/**
 * Starter accounts and categories for every existing user. New signups get the
 * same set from StarterData directly.
 */
class MoneySetupSeeder extends Seeder
{
    public function run(StarterData $starter): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command?->warn('No users found. Run UserSeeder first.');

            return;
        }

        $users->each(fn (User $user) => $starter->seed($user->id));

        $this->command?->info('Money defaults ready for '.$users->count().' user(s).');
    }
}
