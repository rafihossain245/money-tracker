<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Everything a fresh install needs: a login, its role, and the starter
     * accounts and categories. All three are safe to re-run.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            RoleSeeder::class,
            MoneySetupSeeder::class,
        ]);
    }
}
