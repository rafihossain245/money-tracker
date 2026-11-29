<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('money.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Five wrong tries per email and address, then a one minute wait.
        $key = 'login|'.Str::lower($credentials['email']).'|'.$request->ip();

        // And thirty per email from anywhere, for guessing spread over many addresses.
        $accountKey = 'login-account|'.Str::lower($credentials['email']);

        foreach ([[$key, 5], [$accountKey, 30]] as [$limit, $tries]) {
            if (RateLimiter::tooManyAttempts($limit, $tries)) {
                throw ValidationException::withMessages([
                    'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($limit).' seconds.',
                ]);
            }
        }

        Turnstile::check($request);

        if (! Auth::attempt($credentials + ['status' => 'active'], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($accountKey, 900);

            throw ValidationException::withMessages([
                'email' => 'Those details do not match our records.',
            ]);
        }

        RateLimiter::clear($key);
        RateLimiter::clear($accountKey);

        // A fresh session id on login, so a stolen pre-login cookie is useless.
        $request->session()->regenerate();

        return redirect()->intended(route('money.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /**
     * Answers the change-password modal in the layout, which posts over AJAX.
     */
    public function updatePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ]);
        }

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
            ]);
        }

        // A new remember token and no other sessions: whoever else was signed
        // in with the old password is out.
        $user->forceFill(['password' => $request->new_password, 'remember_token' => Str::random(60)])->save();
        $user->forgetOtherSessions($request->session()->getId());

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ]);
    }
}
