<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Recurring;
use App\Models\Money\Transaction;
use App\Models\User;
use App\Services\Money\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Recurring entries, loan due dates and balance matching. */
class PlanningTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $cash;

    private Category $rent;

    private Person $person;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-02-01 12:00:00');

        $this->user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123']);
        $this->cash = Account::create(['user_id' => $this->user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 1000]);
        $this->cash->update(['current_balance' => 1000]);
        $this->rent = Category::create(['user_id' => $this->user->id, 'name' => 'Rent', 'type' => 'expense']);
        $this->person = Person::create(['user_id' => $this->user->id, 'name' => 'Arif']);
        $this->actingAs($this->user);
    }

    private function recurring(array $overrides = []): array
    {
        return $overrides + [
            'type' => 'expense', 'title' => 'Rent', 'amount' => 100, 'account_id' => $this->cash->id,
            'category_id' => $this->rent->id, 'frequency' => 'monthly', 'start_date' => '2026-01-31',
        ];
    }

    public function test_posting_twice_creates_one_entry_and_keeps_the_month_end(): void
    {
        $this->post(route('money.recurring.store'), $this->recurring())->assertSessionHasNoErrors();
        $item = Recurring::firstOrFail();

        foreach ([1, 2] as $click) {
            $this->post(route('money.recurring.post', $item), ['due' => '2026-01-31', 'amount' => 120]);
        }

        $this->assertSame(1, Transaction::count());
        $this->assertSame(880.0, (float) $this->cash->fresh()->current_balance);
        $this->assertSame('2026-02-28', $item->fresh()->next_date->toDateString());

        $item->fresh()->advance();
        $this->assertSame('2026-03-31', $item->fresh()->next_date->toDateString());
    }

    public function test_skipping_moves_on_without_an_entry_and_strangers_are_refused(): void
    {
        $this->post(route('money.recurring.store'), $this->recurring());
        $item = Recurring::firstOrFail();

        $this->post(route('money.recurring.skip', $item), ['due' => '2026-01-31']);
        $this->assertSame(0, Transaction::count());
        $this->assertSame('2026-02-28', $item->fresh()->next_date->toDateString());

        $this->actingAs(User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'secret123']));
        $this->post(route('money.recurring.post', $item), ['due' => '2026-02-28', 'amount' => 1])->assertNotFound();
        $this->delete(route('money.recurring.destroy', $item))->assertNotFound();
        $this->post(route('money.accounts.reconcile', $this->cash), ['actual' => 1])->assertNotFound();
    }

    public function test_an_inactive_account_blocks_posting(): void
    {
        $this->post(route('money.recurring.store'), $this->recurring());
        $this->cash->update(['is_active' => false]);

        $this->post(route('money.recurring.post', Recurring::first()), ['due' => '2026-01-31', 'amount' => 100])
            ->assertSessionHas('error');
        $this->assertSame(0, Transaction::count());
    }

    public function test_the_pages_with_reminders_load(): void
    {
        $this->post(route('money.recurring.store'), $this->recurring());

        $this->get(route('money.dashboard'))->assertOk()->assertSee('মনে রাখুন');
        $this->get(route('money.recurring.index'))->assertOk()->assertSee('Rent');
        $this->get(route('money.recurring.index', ['edit' => Recurring::first()->id]))->assertOk();
        $this->get(route('money.accounts.ledger', $this->cash))->assertOk()->assertSee(__('terms.reconcile'));
        $this->get(route('money.profile.edit'))->assertOk();
    }

    public function test_a_due_date_is_kept_for_loans_only_and_raises_a_reminder_while_open(): void
    {
        $loan = [
            'type' => 'lend', 'amount' => 200, 'account_id' => $this->cash->id, 'person_id' => $this->person->id,
            'title' => 'loan', 'txn_date' => '2026-01-01', 'due_date' => '2026-01-20',
        ];

        $this->post(route('money.transactions.store'), ['due_date' => '2025-12-01'] + $loan)->assertSessionHasErrors('due_date');
        $this->post(route('money.transactions.store'), $loan)->assertSessionHasNoErrors();
        $this->post(route('money.transactions.store'), ['type' => 'expense', 'category_id' => $this->rent->id] + $loan);

        $this->assertSame(1, Transaction::whereNotNull('due_date')->count());
        $this->assertCount(1, app(ReminderService::class)->loans($this->user->id));

        $this->post(route('money.transactions.store'), ['type' => 'collect'] + $loan);
        $this->assertCount(0, app(ReminderService::class)->loans($this->user->id));
    }

    public function test_matching_the_balance_lands_exactly_on_the_actual_figure(): void
    {
        foreach ([750.5, 900] as $actual) {
            $this->post(route('money.accounts.reconcile', $this->cash), ['actual' => $actual])->assertSessionHasNoErrors();
            $this->assertSame((float) $actual, (float) $this->cash->fresh()->current_balance);
        }

        $this->post(route('money.accounts.reconcile', $this->cash), ['actual' => 900]);
        $this->assertSame(2, Transaction::count());
    }
}
