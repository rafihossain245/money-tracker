<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Turnstile::check($request);

        Password::sendResetLink($request->only('email'));

        // The same answer either way, so addresses cannot be probed.
        return back()->with('status', 'If that email has an account, a reset link has been sent.');
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'has_password' => true,
                    'remember_token' => Str::random(60),
                    // The link was opened from this address, so it is theirs.
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
                $user->forgetOtherSessions();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password changed. Sign in with the new one.')
            : back()->withErrors(['email' => 'That reset link is invalid or has expired.']);
    }
}
