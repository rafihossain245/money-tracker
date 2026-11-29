<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->account('superadmin@gmail.com', 'Super Admin', 'superadmin', true);
    }

    /**
     * Creates a login that is missing and leaves an existing one alone, so
     * running the seeder again can never reset a password.
     */
    private function account(string $email, string $name, string $username, bool $admin): void
    {
        if (User::withTrashed()->where('email', $email)->exists()) {
            return;
        }

        // No password lives in the repository. Without SEED_ADMIN_PASSWORD a
        // random one is made and shown once, to whoever ran the seeder.
        $password = config('seeding.admin_password') ?: Str::password(16);

        User::create(compact('email', 'name', 'username', 'password') + ['is_super_admin' => $admin]);

        if (! config('seeding.admin_password')) {
            $this->command?->warn("New login {$email}, password: {$password}");
        }
    }
}
