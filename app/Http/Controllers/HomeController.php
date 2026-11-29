<?php

namespace App\Http\Controllers;

use App\Support\Billing;

/** The public front page. Someone already signed in goes straight to their money. */
class HomeController extends Controller
{
    public function __invoke()
    {
        if (auth()->check()) {
            return redirect()->route('money.dashboard');
        }

        return view('landing', [
            'canRegister' => (bool) config('billing.registration_open'),
            'trialDays' => (int) config('billing.trial_days'),
            'plans' => Billing::offered('plans', 'price'),
            'methods' => Billing::offered('methods', 'account'),
        ]);
    }
}
