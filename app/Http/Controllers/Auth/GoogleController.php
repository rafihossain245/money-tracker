<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SignUp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * "Continue with Google", for customers. Google says who the person is; what
 * that opens here is decided below.
 */
class GoogleController extends Controller
{
    /** Off until both keys are set. */
    public static function enabled(): bool
    {
        return config('services.google.client_id') && config('services.google.client_secret');
    }

    public function redirect()
    {
        // Always ask which account. Otherwise someone with the wrong one open is
        // sent straight back with it, every time.
        return $this->google()->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request, SignUp $signUp)
    {
        $google = $this->google();

        if ($request->has('error')) {
            return $this->refuse('Google দিয়ে sign in শেষ হয়নি। আবার চেষ্টা করুন, বা email দিয়ে ঢুকুন।');
        }

        try {
            $person = $google->user();
        } catch (\Throwable $e) {
            // An old or repeated link is ordinary. Anything else is worth knowing about.
            if (! $e instanceof InvalidStateException) {
                report($e);
            }

            return $this->refuse('Google-এর সাথে যোগাযোগ শেষ করা যায়নি। আবার চেষ্টা করুন।');
        }

        $id = (string) $person->getId();
        $email = Str::lower((string) $person->getEmail());

        if ($id === '' || $email === '' || ! filter_var($person->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $this->refuse('Google এই email যাচাই করেনি, তাই এটা দিয়ে ঢোকা যাবে না। Email আর password দিয়ে ঢুকুন।');
        }

        $user = User::withTrashed()->firstWhere('google_id', $id) ?? User::withTrashed()->firstWhere('email', $email);

        if (! $user) {
            return $this->signUp($request, $signUp, $id, $email, (string) $person->getName());
        }

        if ($user->trashed() || $user->status !== 'active') {
            return $this->refuse('This account is turned off.');
        }

        if ($user->isAdmin()) {
            return $this->refuse('Admin account-এ Google দিয়ে ঢোকা যায় না। Admin sign in পাতায় password দিন।');
        }

        if ($user->google_id !== $id) {
            // The database also matches look-alike letters (é for e), so the
            // address is compared again here, letter for letter.
            if ($user->google_id !== null || Str::lower($user->email) !== $email) {
                return $this->refuse('এই email অন্য একটা Google account-এর সাথে যুক্ত। Email আর password দিয়ে ঢুকুন।');
            }

            // Anyone can type any address at sign-up. Until this one is proven,
            // its password is asked for once, or whoever opened the account
            // first would share it. LoginController finishes the link.
            if (! $user->email_verified_at) {
                $request->session()->put('google_link', ['id' => $id, 'email' => $email]);

                return redirect()->route('login');
            }

            $user->forceFill(['google_id' => $id])->save();
        }

        return $this->signIn($request, $user);
    }

    private function signUp(Request $request, SignUp $signUp, string $id, string $email, string $name): RedirectResponse
    {
        if (! config('billing.registration_open')) {
            return $this->refuse('এই Google account দিয়ে এখানে কোনো account নেই, আর নতুন account খোলা এখন বন্ধ আছে।');
        }

        try {
            $user = $signUp->open([
                'name' => Str::limit(trim($name) ?: Str::before($email, '@'), 120, ''),
                'email' => $email,
                // Nobody knows this one. "Forgot password" sets a real one.
                'password' => Str::random(40),
            ], $request->ip(), ['google_id' => $id, 'email_verified_at' => now(), 'has_password' => false]);
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('login'));
        }

        return $this->signIn($request, $user)->with('success', 'Welcome! Your free trial has started.');
    }

    private function signIn(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);

        $request->session()->forget('google_link');
        $request->session()->regenerate();

        return redirect()->intended(route('money.dashboard'));
    }

    private function refuse(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }

    private function google()
    {
        abort_unless(self::enabled(), 404);

        // Back to the address the person is on, not APP_URL: the session that
        // started this lives there.
        return Socialite::driver('google')->redirectUrl(route('google.callback'));
    }
}
