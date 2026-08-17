<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Account;
use App\Models\Money\SavingsGoal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GoalController extends Controller
{
    public function index()
    {
        return view('money.goals.index', [
            'title' => 'Savings Goals',
            'goals' => SavingsGoal::owned()->with('account')
                ->orderByRaw("FIELD(status, 'active', 'achieved', 'archived')")
                ->orderBy('target_date')
                ->get(),
            'accounts' => Account::owned()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        SavingsGoal::create($this->validated($request));

        return back()->with('success', 'Goal added.');
    }

    public function update(Request $request, SavingsGoal $goal)
    {
        abort_unless($goal->user_id === auth()->id(), 404);

        $goal->update($this->validated($request));

        return back()->with('success', 'Goal updated.');
    }

    public function destroy(SavingsGoal $goal)
    {
        abort_unless($goal->user_id === auth()->id(), 404);

        $goal->delete();

        return back()->with('success', 'Goal removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'target_amount' => ['required', 'numeric', 'min:1'],
            'saved_amount' => ['nullable', 'numeric', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'account_id' => [
                'nullable',
                Rule::exists('mm_accounts', 'id')->where('user_id', auth()->id())->whereNull('deleted_at'),
            ],
            'status' => ['nullable', Rule::in(['active', 'achieved', 'archived'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['saved_amount'] = $data['saved_amount'] ?? 0;
        $data['status'] = $data['status'] ?? 'active';

        return $data;
    }
}
