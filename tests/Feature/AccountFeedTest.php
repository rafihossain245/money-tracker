<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** The accounts screen: all transactions together, and one card at a time. */
class AccountFeedTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $cash;

    private Account $bank;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-09-30 12:00:00');

        $this->user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123']);
        $this->cash = Account::create(['user_id' => $this->user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 1000]);
        $this->bank = Account::create(['user_id' => $this->user->id, 'name' => 'OwnerBankXyz', 'type' => 'bank', 'opening_balance' => 500]);
        $food = Category::create(['user_id' => $this->user->id, 'name' => 'Food', 'type' => 'expense']);

        $base = ['user_id' => $this->user->id];
        Transaction::create($base + ['type' => 'expense', 'amount' => 100, 'title' => 'long ago', 'txn_date' => '2026-08-01', 'account_id' => $this->cash->id, 'category_id' => $food->id]);
        Transaction::create($base + ['type' => 'transfer', 'amount' => 200, 'fee' => 5, 'title' => 'shiftfunds', 'txn_date' => '2026-09-29', 'account_id' => $this->bank->id, 'to_account_id' => $this->cash->id]);

        $this->actingAs($this->user);
    }

    public function test_the_feed_opens_on_two_weeks_with_a_balance_across_accounts(): void
    {
        $response = $this->get(route('money.accounts.index'))->assertOk()
            ->assertSee('aria-label="Edit shiftfunds"', false)
            ->assertDontSee('long ago')
            // Moving money between my own accounts only costs the charge.
            ->assertViewHas('brought', 1400.0)
            ->assertViewHas('closing', 1395.0)
            ->assertViewHas('out', 5.0);

        $sides = $response->viewData('rows')->first()['sides'];
        $this->assertSame([500.0, 295.0], [$sides[0]['before'], $sides[0]['after']]);
        $this->assertSame([900.0, 1100.0], [$sides[1]['before'], $sides[1]['after']]);

        $this->get(route('money.accounts.index', ['all' => 1]))->assertSee('long ago')->assertViewHas('closing', 1395.0);
    }

    public function test_a_chosen_card_is_marked_and_shows_only_its_own_statement(): void
    {
        $this->get(route('money.accounts.ledger', $this->bank))
            ->assertOk()
            ->assertSee('aria-current="true"', false)
            ->assertSee('View transactions for Cash')
            ->assertSee('aria-label="Edit shiftfunds"', false)
            ->assertDontSee('aria-label="Edit long ago"', false);
    }

    public function test_both_screens_carry_the_entry_pop_up_and_it_returns_to_them(): void
    {
        $this->get(route('money.accounts.ledger', $this->bank))
            ->assertSee('open-entry', false)
            ->assertSee('name="return_account_id" value="'.$this->bank->id.'"', false);

        $this->get(route('money.accounts.index'))->assertSee('name="return_to" value="'.route('money.accounts.index').'"', false);

        $this->post(route('money.transactions.store'), [
            'type' => 'income', 'amount' => 50, 'title' => 'from pop up', 'txn_date' => '2026-09-30',
            'account_id' => $this->bank->id, 'return_to' => route('money.accounts.index'),
            'category_id' => Category::create(['user_id' => $this->user->id, 'name' => 'Pay', 'type' => 'income'])->id,
        ])->assertRedirect(route('money.accounts.index'));
    }

    public function test_long_lists_are_paged_without_changing_any_balance(): void
    {
        $food = Category::first();

        foreach (range(1, 30) as $n) {
            Transaction::create([
                'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 1, 'title' => "row {$n}.",
                'txn_date' => '2026-09-30', 'account_id' => $this->cash->id, 'category_id' => $food->id,
            ]);
        }

        foreach ([route('money.accounts.index'), route('money.accounts.ledger', $this->cash)] as $url) {
            $first = $this->get($url)->assertSee('aria-label="Edit row 30."', false)->assertDontSee('aria-label="Edit row 1."', false);
            $this->assertCount(25, $first->viewData('visible'));
            $closing = $first->viewData('closing');

            $second = $this->get($url.'?page=2')->assertSee('aria-label="Edit row 1."', false)->assertViewHas('closing', $closing);
            $this->assertSame(2, $second->viewData('visible')->currentPage());

            // Past the end lands on the last page, not on an empty one.
            $this->assertSame(2, $this->get($url.'?page=99')->viewData('visible')->currentPage());
            $this->assertSame(1, $this->get($url.'?per_page=50')->viewData('visible')->lastPage());
        }

        $ledger = route('money.accounts.ledger', $this->cash);
        $this->get($ledger)->assertDontSee('Opening balance</td>', false);
        $this->get($ledger.'?page=2')->assertSee('Opening balance</td>', false);
    }

    public function test_another_persons_feed_is_empty_of_mine(): void
    {
        $this->actingAs(User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'secret123']));

        $this->get(route('money.accounts.index', ['all' => 1]))->assertOk()
            ->assertDontSee('shiftfunds')
            ->assertDontSee('OwnerBankXyz')
            ->assertViewHas('closing', 0.0);
    }
}
