<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Cloudflare Turnstile, the "are you a person" check on the public forms. It is
 * off until both keys are set.
 */
class Turnstile
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function enabled(): bool
    {
        return config('services.turnstile.key') && config('services.turnstile.secret');
    }

    /** Stops the request unless Cloudflare vouches for the token sent with it. */
    public static function check(Request $request): void
    {
        if (! self::enabled()) {
            return;
        }

        $token = $request->input('cf-turnstile-response');
        $passed = false;

        // Anything short of a clear yes, including no answer at all, is a no.
        if (is_string($token) && $token !== '' && strlen($token) <= 2048) {
            try {
                $passed = Http::asForm()->timeout(5)->post(self::VERIFY_URL, [
                    'secret' => config('services.turnstile.secret'),
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ])->json('success') === true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if (! $passed) {
            throw ValidationException::withMessages([
                'email' => 'Security check টা হয়নি। পাতা reload করে আবার চেষ্টা করুন।',
            ]);
        }
    }
}
