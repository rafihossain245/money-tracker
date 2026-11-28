<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** The customer's side: what it costs, how to pay, and what happened. */
class BillingController extends Controller
{
    public function index(Request $request)
    {
        return view('billing.index', [
            'title' => 'Subscription',
            'user' => $request->user(),
            'plans' => $this->offered('plans', 'price'),
            'methods' => $this->offered('methods', 'account'),
            'payments' => SubscriptionPayment::where('user_id', $request->user()->id)->latest('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $plans = $this->offered('plans', 'price');
        $methods = $this->offered('methods', 'account');
        $userId = $request->user()->id;

        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys($plans))],
            'method' => ['required', Rule::in(array_keys($methods))],
            'sender' => ['required', 'string', 'max:60'],
            'trx_id' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-\/]+$/'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $data['trx_id'] = strtoupper($data['trx_id']);
        $existing = SubscriptionPayment::where('method', $data['method'])->where('trx_id', $data['trx_id'])->first();

        // A rejected one may be sent again by the same person, for example
        // after fixing the sender number.
        if ($existing && ($existing->user_id !== $userId || $existing->status !== 'rejected')) {
            return back()->withInput()->withErrors(['trx_id' => 'That transaction ID has already been submitted.']);
        }

        if (SubscriptionPayment::where('user_id', $userId)->where('status', 'pending')->count() >= 3) {
            return back()->with('info', 'You already have payments waiting for review.');
        }

        $values = [
            'user_id' => $userId,
            'plan' => $data['plan'],
            // Price and length come from the settings, never from the form.
            'months' => $plans[$data['plan']]['months'],
            'amount' => $plans[$data['plan']]['price'],
            'method' => $data['method'],
            'sender' => $data['sender'],
            'trx_id' => $data['trx_id'],
            'screenshot' => $request->hasFile('screenshot') ? $request->file('screenshot')->store('payments', 'local') : null,
            'status' => 'pending',
            'admin_note' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];

        $existing ? $existing->update($values) : SubscriptionPayment::create($values);

        return back()->with('success', 'Payment submitted. It will be activated after checking.');
    }

    public function screenshot(Request $request, SubscriptionPayment $payment)
    {
        $user = $request->user();
        abort_unless($payment->screenshot && ($payment->user_id === $user->id || $user->is_super_admin), 404);
        abort_unless(Storage::disk('local')->exists($payment->screenshot), 404);

        return response()->file(Storage::disk('local')->path($payment->screenshot));
    }

    /** Only the entries that have been given a value in the settings. */
    private function offered(string $group, string $required): array
    {
        return array_filter(config("billing.{$group}"), fn (array $item) => ! empty($item[$required]));
    }
}
