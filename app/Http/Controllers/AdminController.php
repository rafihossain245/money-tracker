<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Subscription administration. It shows who has paid and until when, and never
 * anyone's accounts, balances or entries.
 */
class AdminController extends Controller
{
    /** What needs doing today, then how the business stands. */
    public function overview()
    {
        $waiting = SubscriptionPayment::where('status', 'pending');
        $soon = $this->endingSoon(User::withState());

        return view('admin.overview', [
            'title' => 'Overview',
            'states' => $this->states(),
            'waitingCount' => $waiting->count(),
            // A payment sent again after a rejection keeps its first date, so the
            // wait is counted from the last time it was sent.
            'waiting' => $waiting->with('user')->oldest('updated_at')->limit(5)->get(),
            'soonCount' => $soon->count(),
            'soon' => $soon->limit(5)->get(),
            'counts' => $this->countStates(User::withState()),
            'received' => $this->receivedByMonth(),
            'newest' => User::withState()->where('state', '!=', 'admin')->latest()->latest('id')->limit(5)->get(),
        ]);
    }

    public function payments(Request $request)
    {
        $show = $request->validate(['show' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])]])['show'] ?? null;

        return view('admin.payments', [
            'title' => 'Payments',
            'show' => $show,
            'counts' => SubscriptionPayment::toBase()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
            'received' => SubscriptionPayment::where('status', 'approved')->sum('amount'),
            // The longest wait first, then the rest with the latest review on top.
            'payments' => SubscriptionPayment::with('user')
                ->when($show, fn (Builder $query) => $query->where('status', $show))
                ->orderByRaw("status = 'pending' DESC")
                ->orderByRaw("IF(status = 'pending', updated_at, NULL)")
                ->latest('reviewed_at')
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function users(Request $request)
    {
        $states = $this->states();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'show' => ['nullable', Rule::in([...array_keys($states), 'soon'])],
        ]);
        $q = trim($filters['q'] ?? '');
        $show = $filters['show'] ?? null;

        $found = User::withState()->when($q !== '', function (Builder $query) use ($q) {
            // Someone looking for "a_b" means that, not a wildcard.
            $term = '%'.addcslashes($q, '\\%_').'%';

            $query->where(fn (Builder $any) => $any->where('name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('phone', 'like', $term));
        });

        $list = match ($show) {
            null => $found->clone()->latest()->latest('id'),
            'soon' => $this->endingSoon($found->clone()),
            default => $found->clone()->where('state', $show)->latest()->latest('id'),
        };

        return view('admin.users', [
            'title' => 'Users',
            'states' => $states,
            'q' => $q,
            'show' => $show,
            'counts' => $this->countStates($found->clone()),
            'soonCount' => $this->endingSoon($found->clone())->count(),
            'users' => $list->paginate(10)->withQueryString(),
        ]);
    }

    public function approve(Request $request, SubscriptionPayment $payment)
    {
        $done = DB::transaction(function () use ($request, $payment) {
            $locked = SubscriptionPayment::lockForUpdate()->findOrFail($payment->id);

            if ($locked->status !== 'pending') {
                return false;
            }

            User::lockForUpdate()->findOrFail($locked->user_id)->extendSubscription($locked->months);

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

    /** Time given by hand, for cash payments or goodwill. */
    public function extend(Request $request, User $user)
    {
        abort_if($user->is_super_admin, 403);

        $months = (int) $request->validate(['months' => ['required', 'integer', 'between:1,24']])['months'];

        $ends = DB::transaction(function () use ($user, $months) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $locked->extendSubscription($months);

            return $locked->subscription_ends_at;
        });

        return back()->with('success', "{$user->name}: access until {$ends->format('d M Y')}.");
    }

    public function toggle(Request $request, User $user)
    {
        // Turning off yourself, or another admin, would lock the door from inside.
        abort_if($user->is_super_admin, 403);

        $user->forceFill(['status' => $user->status === 'inactive' ? 'active' : 'inactive'])->save();

        return back()->with('success', $user->status === 'inactive' ? 'Account turned off.' : 'Account turned on.');
    }

    /**
     * The name and dot colour of each state an account can be in.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private function states(): array
    {
        return require resource_path('views/admin/states.php');
    }

    /**
     * How many of these accounts are in each state.
     *
     * @param  Builder<User>  $accounts
     * @return Collection<string, int>
     */
    private function countStates(Builder $accounts): Collection
    {
        return $accounts->toBase()->selectRaw('state, COUNT(*) AS total')->groupBy('state')->pluck('total', 'state');
    }

    /**
     * Accounts that still work but stop within a week, soonest first.
     *
     * @param  Builder<User>  $accounts
     * @return Builder<User>
     */
    private function endingSoon(Builder $accounts): Builder
    {
        return $accounts->whereIn('state', ['subscribed', 'trial'])
            ->where('access_ends', '<=', now()->addDays(7)->endOfDay())
            ->orderBy('access_ends');
    }

    /**
     * Approved payments for this month and the five before it, oldest first.
     *
     * @return Collection<int, array{month: Carbon, total: float, payments: int}>
     */
    private function receivedByMonth(): Collection
    {
        $first = now()->startOfMonth()->subMonths(5);

        $months = SubscriptionPayment::where('status', 'approved')
            ->where('reviewed_at', '>=', $first)
            ->toBase()
            ->selectRaw("DATE_FORMAT(reviewed_at, '%Y-%m') AS month, SUM(amount) AS total, COUNT(*) AS payments")
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        return collect(range(0, 5))->map(function (int $offset) use ($first, $months) {
            $month = $first->copy()->addMonths($offset);
            $row = $months->get($month->format('Y-m'));

            return ['month' => $month, 'total' => (float) ($row->total ?? 0), 'payments' => (int) ($row->payments ?? 0)];
        });
    }
}
