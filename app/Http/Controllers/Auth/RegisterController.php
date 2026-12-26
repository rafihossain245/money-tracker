<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SignUp;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function create()
    {
        abort_unless(config('billing.registration_open'), 404);

        return view('auth.register');
    }

    public function store(Request $request, SignUp $signUp)
    {
        abort_unless(config('billing.registration_open'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Turnstile::check($request);

        Auth::login($signUp->open($data, $request->ip()));
        $request->session()->regenerate();

        return redirect()->route('money.dashboard')
            ->with('success', 'Welcome! Your free trial has started.');
    }
}
