<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The account statement screen: date range, and editing a row and coming back. */
class LedgerScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $cash;

    private Category $food;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123']);
        $this->cash = Account::create(['user_id' => $this->user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 1000]);
        $this->food = Category::create(['user_id' => $this->user->id, 'name' => 'Food', 'type' => 'expense']);
        $this->actingAs($this->user);
    }

    private function txn(string $title, string $date, int $amount = 100): Transaction
    {
        return Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => $amount, 'title' => $title,
            'txn_date' => $date, 'account_id' => $this->cash->id, 'category_id' => $this->food->id,
        ]);
    }

    public function test_a_date_range_brings_the_earlier_balance_forward(): void
    {
        $this->txn('old one', '2026-01-10');
        $this->txn('new one', '2026-02-10', 50);

        $this->get(route('money.accounts.ledger', ['account' => $this->cash, 'from' => '2026-02-01']))
            ->assertOk()
            ->assertSee('new one')
            ->assertDontSee('old one')
            ->assertSee('Balance brought forward')
            ->assertViewHas('brought', 900.0)
            ->assertViewHas('closing', 850.0);

        $this->get(route('money.accounts.ledger', $this->cash))->assertViewHas('closing', 850.0)->assertSee('old one');
    }

    public function test_the_row_pencil_returns_to_the_same_filtered_statement_even_when_inactive(): void
    {
        $txn = $this->txn('lunch', '2026-02-10');
        $this->cash->update(['is_active' => false]);
        $ledger = route('money.accounts.ledger', ['account' => $this->cash, 'from' => '2026-02-01']);

        $this->get($ledger)->assertSee('return_to=', false)->assertSee('aria-label="Edit lunch"', false);
        $this->get(route('money.transactions.edit', ['transaction' => $txn, 'return_to' => $ledger]))
            ->assertOk()->assertSee('name="return_to"', false);

        $this->delete(route('money.transactions.destroy', $txn), ['return_to' => $ledger])->assertRedirect($ledger);
    }

    public function test_a_person_statement_filters_by_date_and_keeps_todays_position(): void
    {
        $person = Person::create(['user_id' => $this->user->id, 'name' => 'Arif']);

        foreach ([['lend', 500, '2026-01-10', 'first loan'], ['collect', 200, '2026-02-10', 'part back']] as [$type, $amount, $date, $title]) {
            Transaction::create([
                'user_id' => $this->user->id, 'type' => $type, 'amount' => $amount, 'title' => $title,
                'txn_date' => $date, 'account_id' => $this->cash->id, 'person_id' => $person->id,
            ]);
        }

        $this->get(route('money.people.ledger', ['person' => $person, 'to' => '2026-01-31']))
            ->assertOk()
            ->assertSee('first loan')
            ->assertDontSee('part back')
            ->assertViewHas('closing', 500.0)
            ->assertViewHas('balance', 300.0)
            ->assertSee('aria-label="Edit first loan"', false);

        $this->actingAs(User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'secret123']))
            ->get(route('money.people.ledger', $person))->assertNotFound();
    }

    public function test_searching_narrows_the_rows_but_not_the_balances(): void
    {
        $this->txn('rice and oil', '2026-02-10', 300);
        $this->txn('bus fare', '2026-02-11', 20);

        $this->get(route('money.accounts.ledger', ['account' => $this->cash, 'q' => 'rice']))
            ->assertOk()
            ->assertSee('aria-label="Edit rice and oil"', false)
            ->assertDontSee('aria-label="Edit bus fare"', false)
            ->assertSee('Showing 1 of 2 entries')
            ->assertViewHas('closing', 680.0)
            // The newest row keeps its true running balance.
            ->assertViewHas('visible', fn ($rows) => $rows->first()['balance'] === 700.0);
    }

    public function test_a_return_address_off_this_site_is_ignored(): void
    {
        $txn = $this->txn('lunch', '2026-02-10');
        $day = route('money.day', ['date' => '2026-02-10']);

        $this->put(route('money.transactions.update', $txn), [
            'type' => 'expense', 'amount' => 120, 'title' => 'lunch', 'txn_date' => '2026-02-10',
            'account_id' => $this->cash->id, 'category_id' => $this->food->id,
            'return_to' => 'https://evil.example/steal',
        ])->assertRedirect($day);
    }
}
