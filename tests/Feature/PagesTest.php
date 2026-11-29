<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Recurring;
use App\Models\Money\SavingsGoal;
use App\Models\Money\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** The redesigned screens render with records in them, not only when empty. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_list_screen_renders_with_data(): void
    {
        Carbon::setTestNow('2026-09-15 10:00:00');

        $user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123']);
        $uid = ['user_id' => $user->id];
        $cash = Account::create($uid + ['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        $food = Category::create($uid + ['name' => 'Food', 'type' => 'expense']);
        Category::create($uid + ['name' => 'Snacks', 'type' => 'expense', 'parent_id' => $food->id]);
        $person = Person::create($uid + ['name' => 'Arif', 'opening_balance' => 50]);
        SavingsGoal::create($uid + ['name' => 'Laptop', 'target_amount' => 900, 'saved_amount' => 300, 'target_date' => '2026-12-31', 'status' => 'active']);
        Recurring::create($uid + ['type' => 'expense', 'amount' => 1200, 'account_id' => $cash->id, 'category_id' => $food->id, 'title' => 'Mess bill', 'frequency' => 'yearly', 'start_date' => '2026-09-01', 'next_date' => '2026-09-01']);
        Transaction::create($uid + ['type' => 'expense', 'amount' => 75, 'account_id' => $cash->id, 'category_id' => $food->id, 'title' => 'lunch', 'txn_date' => '2026-09-15']);

        $this->actingAs($user);

        // The dashboard only shows recent entries; changing them happens elsewhere.
        $this->get(route('money.dashboard'))->assertOk()->assertSee('lunch')
            ->assertDontSee(route('money.transactions.edit', Transaction::sole()))
            ->assertDontSee('title="Delete"', false);

        $this->get(route('money.goals.index'))->assertOk()->assertSee('Edit Laptop')->assertSee('বাকি');
        // A yearly bill counts as a twelfth of itself each month.
        $this->get(route('money.recurring.index'))->assertOk()->assertSee('Edit Mess bill')->assertSee('৳100');
        $this->get(route('money.people.index'))->assertOk()->assertSee('Ledger of Arif')->assertSee('পাবো — they owe me');
        $page = $this->get(route('money.categories.index'))->assertOk()->assertSee('Edit Snacks');
        // Each category appears once, not again under itself.
        $this->assertSame(1, substr_count($page->getContent(), 'aria-label="Edit Food"'));
        $page->assertViewHas('monthTotals', fn ($totals) => (float) $totals[$food->id] === 75.0);
        $this->get(route('money.day'))->assertOk()->assertSee('Balance after this day')->assertSee('lunch');
        $this->get(route('money.reports.monthly'))->assertOk()->assertSee('Day by day')->assertSee('Debt repaid');

        $this->assertSame(50.0, $person->balance());
    }
}
