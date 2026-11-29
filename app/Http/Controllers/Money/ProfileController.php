<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Account;
use App\Models\Money\Budget;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Recurring;
use App\Models\Money\SavingsGoal;
use App\Models\Money\Transaction;
use Illuminate\Http\Request;

/** The name, phone and address that head every printout. */
class ProfileController extends Controller
{
    public function edit()
    {
        return view('money.profile', ['title' => 'Profile', 'user' => auth()->user()]);
    }

    /**
     * Everything the signed-in person has recorded, as one JSON file. A GET, so
     * an account whose time has ended can still take its records away.
     */
    public function backup(Request $request)
    {
        $user = $request->user();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'profile' => $user->only(['name', 'email', 'phone', 'address']),
            // Deleted accounts, categories and people stay in, because old
            // entries still point at them. Deleted entries do not.
            'accounts' => Account::withTrashed()->owned()->orderBy('id')->get(),
            'categories' => Category::withTrashed()->owned()->orderBy('id')->get(),
            'people' => Person::withTrashed()->owned()->orderBy('id')->get(),
            'transactions' => Transaction::owned()->orderBy('txn_date')->orderBy('id')->get(),
            'budgets' => Budget::owned()->orderBy('id')->get(),
            'savings_goals' => SavingsGoal::owned()->orderBy('id')->get(),
            'recurring' => Recurring::owned()->orderBy('id')->get(),
        ];

        return response()->streamDownload(
            function () use ($data) {
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            },
            'moneytracker-backup-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public function update(Request $request)
    {
        $request->user()->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('success', 'Profile saved.');
    }
}
