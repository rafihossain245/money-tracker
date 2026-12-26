<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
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
    /** Customers sign in at /login, admins at /admin/login. */
    public function showLoginForm(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('money.dashboard');
        }

        $admin = $request->routeIs('admin.login');

        return view('auth.login', [
            'admin' => $admin,
            // Someone back from Google whose account still asks for its password.
            'linking' => $admin ? null : $request->session()->get('google_link.email'),
        ]);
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

        // A customer's details are refused at the admin door, right or wrong.
        $admin = $request->routeIs('admin.login.attempt');
        $allowed = fn (User $user) => ! $admin || $user->isAdmin();

        if (! Auth::attemptWhen($credentials + ['status' => 'active'], $allowed, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($accountKey, 900);

            throw ValidationException::withMessages([
                'email' => $admin ? 'Those details do not match an admin account.' : 'Those details do not match our records.',
            ]);
        }

        RateLimiter::clear($key);
        RateLimiter::clear($accountKey);

        // A fresh session id on login, so a stolen pre-login cookie is useless.
        $request->session()->regenerate();

        $home = $admin && $request->user()->is_super_admin ? 'admin.overview' : 'money.dashboard';
        $response = redirect()->intended(route($home));

        return $this->linkGoogle($request)
            ? $response->with('success', 'Google যুক্ত হয়েছে। এখন থেকে Google দিয়েও ঢুকতে পারবেন।')
            : $response;
    }

    /** Finishes what GoogleController started, now that the password is proven. */
    private function linkGoogle(Request $request): bool
    {
        $link = $request->session()->pull('google_link');
        $user = $request->user();

        if (! $link || $user->google_id || Str::lower($user->email) !== $link['email']) {
            return false;
        }

        return $user->forceFill([
            'google_id' => $link['id'],
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();
    }

    public function logout(Request $request)
    {
        $door = $request->user()?->isAdmin() ? 'admin.login' : 'login';

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($door);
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
