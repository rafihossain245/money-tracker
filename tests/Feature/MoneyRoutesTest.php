<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every screen loads, guests are kept out, one person cannot touch another's
 * records, and the entry form rejects combinations that would corrupt reports.
 */
class MoneyRoutesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $account;
    private Category $expenseCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123',
        ]);

        $this->account = Account::create([
            'user_id' => $this->user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0,
        ]);

        $this->expenseCategory = Category::create([
            'user_id' => $this->user->id, 'name' => 'Transportation', 'type' => 'expense',
        ]);
    }

    public static function screenProvider(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'day sheet' => ['/day'],
            'a specific day' => ['/day/2026-08-16'],
            'transactions' => ['/transactions'],
            'new entry' => ['/transactions/create'],
            'accounts' => ['/accounts'],
            'people' => ['/people'],
            'categories' => ['/categories'],
            'budgets' => ['/budgets'],
            'goals' => ['/goals'],
            'monthly report' => ['/reports/monthly'],
            'csv export' => ['/reports/export'],
        ];
    }

    #[DataProvider('screenProvider')]
    public function test_every_screen_loads_for_a_signed_in_person(string $path): void
    {
        $this->actingAs($this->user)->get($path)->assertOk();
    }

    #[DataProvider('screenProvider')]
    public function test_guests_are_sent_to_the_login_screen(string $path): void
    {
        $this->get($path)->assertRedirect(route('admin.login'));
    }

    public function test_the_root_url_forwards_to_the_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('money.dashboard'));
    }

    public function test_an_expense_can_be_recorded_through_the_form(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'expense',
            'amount' => 2000,
            'txn_date' => '2026-08-16',
            'title' => 'transportation',
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('mm_transactions', [
            'title' => 'transportation',
            'type' => 'expense',
            'user_id' => $this->user->id,
        ]);

        $this->assertSame(-2000.0, (float) $this->account->fresh()->current_balance);
    }

    public function test_a_transfer_needs_a_destination(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'transfer',
            'amount' => 500,
            'txn_date' => '2026-08-16',
            'title' => 'cash out',
            'account_id' => $this->account->id,
        ])->assertSessionHasErrors('to_account_id');

        $this->assertDatabaseCount('mm_transactions', 0);
    }

    public function test_a_transfer_cannot_land_in_its_own_account(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'transfer',
            'amount' => 500,
            'txn_date' => '2026-08-16',
            'title' => 'cash out',
            'account_id' => $this->account->id,
            'to_account_id' => $this->account->id,
        ])->assertSessionHasErrors('to_account_id');
    }

    public function test_lending_needs_a_person(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'lend',
            'amount' => 500,
            'txn_date' => '2026-08-16',
            'title' => 'lent out',
            'account_id' => $this->account->id,
        ])->assertSessionHasErrors('person_id');
    }

    public function test_income_cannot_be_filed_under_an_expense_category(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'income',
            'amount' => 500,
            'txn_date' => '2026-08-16',
            'title' => 'salary',
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
        ])->assertSessionHasErrors('category_id');
    }

    public function test_another_persons_account_cannot_be_used(): void
    {
        $stranger = User::create([
            'name' => 'Stranger', 'email' => 'stranger@example.test', 'password' => 'secret123',
        ]);

        $theirAccount = Account::create([
            'user_id' => $stranger->id, 'name' => 'Their Cash', 'type' => 'cash', 'opening_balance' => 0,
        ]);

        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'expense',
            'amount' => 500,
            'txn_date' => '2026-08-16',
            'title' => 'not mine',
            'account_id' => $theirAccount->id,
            'category_id' => $this->expenseCategory->id,
        ])->assertSessionHasErrors('account_id');
    }

    public function test_another_persons_entry_cannot_be_opened_or_deleted(): void
    {
        $stranger = User::create([
            'name' => 'Stranger', 'email' => 'stranger2@example.test', 'password' => 'secret123',
        ]);

        $theirAccount = Account::create([
            'user_id' => $stranger->id, 'name' => 'Their Cash', 'type' => 'cash', 'opening_balance' => 0,
        ]);

        $theirEntry = Transaction::create([
            'user_id' => $stranger->id, 'type' => 'expense', 'amount' => 100,
            'txn_date' => '2026-08-16', 'title' => 'theirs', 'account_id' => $theirAccount->id,
        ]);

        $this->actingAs($this->user)->get("/transactions/{$theirEntry->id}/edit")->assertNotFound();
        $this->actingAs($this->user)->delete("/transactions/{$theirEntry->id}")->assertNotFound();

        $this->assertDatabaseHas('mm_transactions', ['id' => $theirEntry->id, 'deleted_at' => null]);
    }

    public function test_an_account_with_history_is_deactivated_rather_than_deleted(): void
    {
        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 100,
            'txn_date' => '2026-08-16', 'title' => 'spent', 'account_id' => $this->account->id,
        ]);

        $this->actingAs($this->user)->delete("/accounts/{$this->account->id}")->assertRedirect();

        $this->assertDatabaseHas('mm_accounts', ['id' => $this->account->id, 'deleted_at' => null]);
        $this->assertFalse((bool) $this->account->fresh()->is_active);
    }

    public function test_an_unused_account_is_deleted_outright(): void
    {
        $spare = Account::create([
            'user_id' => $this->user->id, 'name' => 'Spare', 'type' => 'cash', 'opening_balance' => 0,
        ]);

        $this->actingAs($this->user)->delete("/accounts/{$spare->id}")->assertRedirect();

        $this->assertSoftDeleted('mm_accounts', ['id' => $spare->id]);
    }

    public function test_a_person_ledger_shows_only_that_persons_entries(): void
    {
        $arif = Person::create(['user_id' => $this->user->id, 'name' => 'Arif Bhai', 'opening_balance' => 0]);
        $mama = Person::create(['user_id' => $this->user->id, 'name' => 'Mama', 'opening_balance' => 0]);

        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'lend', 'amount' => 5000,
            'txn_date' => '2026-08-16', 'title' => 'to arif',
            'account_id' => $this->account->id, 'person_id' => $arif->id,
        ]);

        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'lend', 'amount' => 3000,
            'txn_date' => '2026-08-16', 'title' => 'to mama',
            'account_id' => $this->account->id, 'person_id' => $mama->id,
        ]);

        $this->actingAs($this->user)->get("/people/{$arif->id}/ledger")
            ->assertOk()
            ->assertSee('to arif')
            ->assertDontSee('to mama');
    }

    public function test_the_people_page_flips_to_i_owe_them_when_the_balance_goes_negative(): void
    {
        $person = Person::create(['user_id' => $this->user->id, 'name' => 'Abbu', 'opening_balance' => 0]);

        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'borrow', 'amount' => 8500,
            'txn_date' => '2026-08-16', 'title' => 'took from abbu',
            'account_id' => $this->account->id, 'person_id' => $person->id,
        ]);

        $this->actingAs($this->user)->get('/people')
            ->assertOk()
            ->assertSee('দিবো — I owe them', false)
            ->assertDontSee('পাবো — they owe me', false)
            // The quick-add button should offer paying them back, not lending more.
            ->assertSee('type=repay', false);
    }

    public function test_the_quick_add_button_offers_collecting_when_they_owe_me(): void
    {
        $person = Person::create(['user_id' => $this->user->id, 'name' => 'Arif Bhai', 'opening_balance' => 0]);

        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'lend', 'amount' => 5000,
            'txn_date' => '2026-08-16', 'title' => 'lent to arif',
            'account_id' => $this->account->id, 'person_id' => $person->id,
        ]);

        $this->actingAs($this->user)->get('/people')
            ->assertOk()
            ->assertSee('পাবো — they owe me', false)
            ->assertSee('type=collect', false);
    }

    public function test_a_person_can_be_created_as_a_receivable(): void
    {
        $this->actingAs($this->user)->post('/people', [
            'name' => 'Arif Bhai',
            'opening_balance' => 5000,
            'balance_direction' => 'receivable',
            'is_active' => 1,
        ])->assertRedirect();

        $person = Person::where('name', 'Arif Bhai')->firstOrFail();

        $this->assertSame(5000.0, (float) $person->opening_balance);
        $this->assertSame(5000.0, $person->balance());
    }

    public function test_a_person_can_be_created_as_a_payable(): void
    {
        // Entered as a positive 8500 with the "আমি দিবো" direction; stored negative.
        $this->actingAs($this->user)->post('/people', [
            'name' => 'Abbu',
            'opening_balance' => 8500,
            'balance_direction' => 'payable',
            'is_active' => 1,
        ])->assertRedirect();

        $person = Person::where('name', 'Abbu')->firstOrFail();

        $this->assertSame(-8500.0, (float) $person->opening_balance);
        $this->assertSame(-8500.0, $person->balance());

        $totals = app(\App\Services\Money\ReportService::class)->lendingTotals($this->user->id);
        $this->assertSame(8500.0, $totals['payable']);
        $this->assertSame(0.0, $totals['receivable']);
    }

    public function test_a_negative_opening_balance_is_rejected_rather_than_double_negated(): void
    {
        $this->actingAs($this->user)->post('/people', [
            'name' => 'Bad Input',
            'opening_balance' => -500,
            'balance_direction' => 'payable',
            'is_active' => 1,
        ])->assertSessionHasErrors('opening_balance');
    }

    public function test_the_direction_can_be_switched_when_editing(): void
    {
        $person = Person::create([
            'user_id' => $this->user->id, 'name' => 'Abbu', 'opening_balance' => 5000,
        ]);

        $this->actingAs($this->user)->put("/people/{$person->id}", [
            'name' => 'Abbu',
            'opening_balance' => 5000,
            'balance_direction' => 'payable',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertSame(-5000.0, (float) $person->fresh()->opening_balance);
    }

    public function test_the_people_list_carries_every_field_the_edit_form_writes_back(): void
    {
        // Regression: the list query once selected only the displayed columns, so
        // opening a person and saving wiped their note, opening balance and
        // active flag.
        Person::create([
            'user_id' => $this->user->id, 'name' => 'Abbu', 'phone' => '01792180114',
            'relation' => 'Family', 'opening_balance' => -8500,
            'note' => 'house advance', 'is_active' => true,
        ]);

        $row = app(\App\Services\Money\ReportService::class)
            ->peopleBalances($this->user->id)
            ->firstOrFail();

        $this->assertSame('house advance', $row->note);
        $this->assertSame(-8500.0, (float) $row->opening_balance);
        $this->assertTrue((bool) $row->is_active);
    }

    public function test_the_day_sheet_only_shows_that_day(): void
    {
        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 100,
            'txn_date' => '2026-08-16', 'title' => 'on the sixteenth', 'account_id' => $this->account->id,
        ]);

        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 100,
            'txn_date' => '2026-08-17', 'title' => 'on the seventeenth', 'account_id' => $this->account->id,
        ]);

        $this->actingAs($this->user)->get('/day/2026-08-16')
            ->assertOk()
            ->assertSee('on the sixteenth')
            ->assertDontSee('on the seventeenth');
    }

    public function test_the_csv_export_contains_the_entries(): void
    {
        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 2000,
            'txn_date' => '2026-08-16', 'title' => 'transportation',
            'account_id' => $this->account->id, 'category_id' => $this->expenseCategory->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get('/reports/export?from=2026-08-16&to=2026-08-16')
            ->assertOk();

        $this->assertStringContainsString('transportation', $response->streamedContent());
    }
}
