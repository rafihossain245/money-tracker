<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Money\StarterData;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function create()
    {
        abort_unless(config('billing.registration_open'), 404);

        return view('auth.register');
    }

    public function store(Request $request, StarterData $starter)
    {
        abort_unless(config('billing.registration_open'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Turnstile::check($request);

        // A handful of new accounts per address per hour is plenty for a person.
        $key = 'register|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many new accounts from here. Try again later.']);
        }

        RateLimiter::hit($key, 3600);

        $user = DB::transaction(function () use ($data, $starter) {
            $user = User::create($data);
            $starter->seed($user->id);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('money.dashboard')
            ->with('success', 'Welcome! Your free trial has started.');
    }
}
