<?php

namespace App\Services;

use App\Models\User;
use App\Services\Money\StarterData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Opens a new customer's account, with the free trial and a starter ledger. The
 * sign-up form and Google both come through here.
 */
class SignUp
{
    public function __construct(private StarterData $starter) {}

    /**
     * @param  array<string, mixed>  $data  What the person gave.
     * @param  array<string, mixed>  $known  What the app itself vouches for, past the fillable list.
     */
    public function open(array $data, string $ip, array $known = []): User
    {
        // A handful of new accounts per address per hour is plenty for a person.
        $key = 'register|'.$ip;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many new accounts from here. Try again later.']);
        }

        RateLimiter::hit($key, 3600);

        return DB::transaction(function () use ($data, $known) {
            $user = (new User($data))->forceFill($known);
            $user->save();
            $this->starter->seed($user->id);

            return $user;
        });
    }
}
