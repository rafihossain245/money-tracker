<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Subscription administration. It shows who has paid and until when, and never
 * anyone's accounts, balances or entries.
 */
class AdminController extends Controller
{
    public function payments()
    {
        return view('admin.payments', [
            'title' => 'Payments',
            'payments' => SubscriptionPayment::with('user')
                ->orderByRaw("status = 'pending' DESC")
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function users()
    {
        return view('admin.users', [
            'title' => 'Users',
            'users' => User::orderByDesc('id')->paginate(10),
        ]);
    }

    public function approve(Request $request, SubscriptionPayment $payment)
    {
        $done = DB::transaction(function () use ($request, $payment) {
            $locked = SubscriptionPayment::lockForUpdate()->findOrFail($payment->id);

            if ($locked->status !== 'pending') {
                return false;
            }

            $user = User::lockForUpdate()->findOrFail($locked->user_id);

            // Paying early keeps whatever trial or paid time is still left.
            $from = collect([now(), $user->trial_ends_at, $user->subscription_ends_at])
                ->filter()
                ->max();

            $user->forceFill([
                'subscription_ends_at' => Carbon::parse($from)->addMonthsNoOverflow($locked->months),
            ])->save();

            $locked->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

            return true;
        });

        return back()->with($done ? 'success' : 'info', $done ? 'Payment approved.' : 'That payment was already reviewed.');
    }

    public function reject(Request $request, SubscriptionPayment $payment)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);

        $changed = SubscriptionPayment::whereKey($payment->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with($changed ? 'success' : 'info', $changed ? 'Payment rejected.' : 'That payment was already reviewed.');
    }

    public function toggle(Request $request, User $user)
    {
        // Turning off yourself, or another admin, would lock the door from inside.
        abort_if($user->is_super_admin, 403);

        $user->forceFill(['status' => $user->status === 'inactive' ? 'active' : 'inactive'])->save();

        return back()->with('success', $user->status === 'inactive' ? 'Account turned off.' : 'Account turned on.');
    }
}
