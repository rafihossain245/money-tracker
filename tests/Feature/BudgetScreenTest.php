<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Budget;
use App\Models\Money\Category;
use App\Models\Money\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BudgetScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_limits_and_the_spending_that_has_none(): void
    {
        Carbon::setTestNow('2026-09-21 10:00:00');

        $user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123']);
        $cash = Account::create(['user_id' => $user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        [$food, $travel] = array_map(
            fn (string $name) => Category::create(['user_id' => $user->id, 'name' => $name, 'type' => 'expense']),
            ['Food', 'Travel']
        );

        foreach ([[$food, 120], [$travel, 40]] as [$category, $amount]) {
            Transaction::create([
                'user_id' => $user->id, 'type' => 'expense', 'amount' => $amount, 'title' => 'x',
                'txn_date' => '2026-09-05', 'account_id' => $cash->id, 'category_id' => $category->id,
            ]);
        }

        Budget::create(['user_id' => $user->id, 'category_id' => $food->id, 'month' => '2026-09-01', 'amount' => 100]);

        $response = $this->actingAs($user)->get(route('money.budgets.index'))->assertOk()
            ->assertViewHas('daysLeft', 10)
            ->assertSee('Change limit for Food')
            ->assertSee('Budget ছাড়া খরচ');

        $this->assertSame([40.0], $response->viewData('unbudgeted')->pluck('spent')->all());

        $this->get(route('money.budgets.index', ['month' => '2026-08']))->assertViewHas('daysLeft', 0);
    }
}
