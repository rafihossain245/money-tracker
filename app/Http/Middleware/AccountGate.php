<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A turned-off account is signed out. An expired one keeps reading, printing
 * and exporting its own records, but cannot change them.
 */
class AccountGate
{
    public function handle(Request $request, Closure $next, string $mode = 'write')
    {
        $user = $request->user();

        if ($user->status === 'inactive') {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'This account is turned off.']);
        }

        if ($mode === 'write' && ! $request->isMethodSafe() && ! $user->canWrite()) {
            $message = 'Your trial or subscription has ended. Renew to add or change entries.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 403)
                : redirect()->route('billing.index')->with('warning', $message);
        }

        return $next($request);
    }
}
