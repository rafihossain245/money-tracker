<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Models\User;
use App\Services\Money\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
            'print transactions' => ['/transactions/print'],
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

    public function test_the_root_url_welcomes_guests_and_forwards_the_signed_in(): void
    {
        config(['billing.registration_open' => false, 'billing.plans.monthly.price' => null, 'billing.plans.yearly.price' => null]);

        // Closed sign-up: nothing points at a page that would 404, and no price is invented.
        $this->get('/')->assertOk()->assertSee('Sign in')->assertDontSee(route('register'))->assertDontSee('id="pricing"', false);

        config(['billing.registration_open' => true, 'billing.trial_days' => 9, 'billing.plans.monthly.price' => 150]);

        $this->get('/')->assertOk()->assertSee(route('register'))->assertSee('9 দিন')->assertSee('id="pricing"', false)->assertSee('৳150');

        $this->actingAs($this->user)->get('/')->assertRedirect(route('money.dashboard'));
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
            'fee' => 0,
            'vat' => 0,
        ]);

        $this->assertSame(-2000.0, (float) $this->account->fresh()->current_balance);
    }

    public function test_a_negative_vat_amount_is_rejected(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'expense',
            'amount' => 200,
            'vat' => -1,
            'txn_date' => '2026-08-16',
            'title' => 'invalid vat',
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
        ])->assertSessionHasErrors('vat');

        $this->assertDatabaseCount('mm_transactions', 0);
    }

    public function test_transaction_date_presets_and_custom_ranges_filter_results(): void
    {
        Carbon::setTestNow('2026-08-14 12:00:00');

        try {
            foreach ([
                ['title' => 'today transaction', 'date' => '2026-08-14'],
                ['title' => 'yesterday transaction', 'date' => '2026-08-13'],
                ['title' => 'this week transaction', 'date' => '2026-08-11'],
                ['title' => 'older transaction', 'date' => '2026-08-01'],
            ] as $entry) {
                Transaction::create([
                    'user_id' => $this->user->id,
                    'type' => 'expense',
                    'amount' => 100,
                    'txn_date' => $entry['date'],
                    'title' => $entry['title'],
                    'account_id' => $this->account->id,
                    'category_id' => $this->expenseCategory->id,
                ]);
            }

            $this->actingAs($this->user)->get('/transactions?period=today')
                ->assertOk()->assertSee('today transaction')
                ->assertDontSee('yesterday transaction');

            $this->get('/transactions?period=yesterday')
                ->assertOk()->assertSee('yesterday transaction')
                ->assertDontSee('today transaction')
                ->assertDontSee('older transaction');

            $this->get('/transactions?period=this_week')
                ->assertOk()->assertSee('today transaction')
                ->assertSee('this week transaction')
                ->assertDontSee('older transaction');

            $this->get('/transactions?period=custom&from=2026-08-11&to=2026-08-13')
                ->assertOk()->assertSee('yesterday transaction')
                ->assertSee('this week transaction')
                ->assertDontSee('today transaction')
                ->assertDontSee('older transaction');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_transaction_search_combines_all_filters_and_matches_related_fields(): void
    {
        $person = Person::create([
            'user_id' => $this->user->id, 'name' => 'Arif Bhai',
        ]);
        $match = Transaction::create([
            'user_id' => $this->user->id,
            'type' => 'expense',
            'amount' => 300,
            'txn_date' => '2026-08-16',
            'title' => 'Travel payment',
            'note' => 'Bus fare',
            'reference' => 'BUS-123',
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
            'person_id' => $person->id,
        ]);
        Transaction::create([
            'user_id' => $this->user->id,
            'type' => 'expense',
            'amount' => 300,
            'txn_date' => '2026-08-16',
            'title' => 'Different account payment',
            'account_id' => Account::create([
                'user_id' => $this->user->id, 'name' => 'DBBL', 'type' => 'bank',
            ])->id,
            'category_id' => $this->expenseCategory->id,
            'person_id' => $person->id,
        ]);

        $filters = [
            'period' => 'custom',
            'from' => '2026-08-16',
            'to' => '2026-08-16',
            'type' => 'expense',
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
            'person_id' => $person->id,
            'q' => 'Arif',
        ];

        $this->actingAs($this->user)
            ->get(route('money.transactions.index', $filters))
            ->assertOk()
            ->assertSee($match->title)
            ->assertDontSee('Different account payment');
    }

    public function test_print_view_contains_every_matching_transaction_not_only_the_current_page(): void
    {
        foreach (range(1, 26) as $number) {
            Transaction::create([
                'user_id' => $this->user->id,
                'type' => 'expense',
                'amount' => 100,
                'txn_date' => '2026-08-16',
                'title' => 'Print row '.$number,
                'account_id' => $this->account->id,
                'category_id' => $this->expenseCategory->id,
            ]);
        }

        $this->actingAs($this->user)
            ->get('/transactions/print?period=custom&from=2026-08-16&to=2026-08-16')
            ->assertOk()
            ->assertSee('Print row 1')
            ->assertSee('Print row 26')
            ->assertSee('26 entries');
    }

    public function test_a_transfer_can_record_optional_charge_and_vat(): void
    {
        $destination = Account::create([
            'user_id' => $this->user->id, 'name' => 'Bank', 'type' => 'bank', 'opening_balance' => 0,
        ]);

        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'transfer',
            'amount' => 500,
            'fee' => 12,
            'vat' => 1.80,
            'txn_date' => '2026-08-16',
            'title' => 'bank transfer',
            'account_id' => $this->account->id,
            'to_account_id' => $destination->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('mm_transactions', [
            'title' => 'bank transfer',
            'fee' => 12,
            'vat' => 1.80,
        ]);
        $this->assertSame(-513.8, (float) $this->account->fresh()->current_balance);
        $this->assertSame(500.0, (float) $destination->fresh()->current_balance);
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

    public function test_an_account_ledger_shows_only_transactions_that_touch_that_account(): void
    {
        $bank = Account::create([
            'user_id' => $this->user->id, 'name' => 'DBBL', 'type' => 'bank', 'opening_balance' => 250,
        ]);
        $other = Account::create([
            'user_id' => $this->user->id, 'name' => 'Other', 'type' => 'cash', 'opening_balance' => 0,
        ]);

        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'transfer', 'amount' => 500, 'fee' => 20,
            'txn_date' => '2026-08-16', 'title' => 'cash to bank',
            'account_id' => $this->account->id, 'to_account_id' => $bank->id,
        ]);
        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 100,
            'txn_date' => '2026-08-17', 'title' => 'bank purchase',
            'account_id' => $bank->id, 'category_id' => $this->expenseCategory->id,
        ]);
        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 50,
            'txn_date' => '2026-08-17', 'title' => 'other purchase',
            'account_id' => $other->id, 'category_id' => $this->expenseCategory->id,
        ]);

        $this->actingAs($this->user)->get("/accounts/{$bank->id}/ledger")
            ->assertOk()
            ->assertSee('cash to bank')
            ->assertSee('bank purchase')
            ->assertDontSee('other purchase')
            ->assertSee(__('terms.cash_in'))
            ->assertSee(__('terms.cash_out'))
            ->assertSee('আয় যোগ')
            ->assertSee('খরচ যোগ');
    }

    public function test_an_entry_started_from_an_account_returns_to_its_ledger(): void
    {
        $this->actingAs($this->user)
            ->get(route('money.transactions.create', [
                'account_id' => $this->account->id,
                'return_account_id' => $this->account->id,
            ]))
            ->assertOk()
            ->assertSee('name="return_account_id" value="'.$this->account->id.'"', false);

        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'expense',
            'amount' => 200,
            'txn_date' => '2026-08-16',
            'title' => 'account ledger entry',
            'account_id' => $this->account->id,
            'category_id' => $this->expenseCategory->id,
            'return_account_id' => $this->account->id,
        ])->assertRedirect(route('money.accounts.ledger', $this->account));

        $this->assertDatabaseHas('mm_transactions', [
            'title' => 'account ledger entry',
            'account_id' => $this->account->id,
        ]);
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
            ->assertSee('data-side="payable"', false)
            ->assertDontSee('data-side="receivable"', false)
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
            ->assertSee('data-side="receivable"', false)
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

        $totals = app(ReportService::class)->lendingTotals($this->user->id);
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

        $row = app(ReportService::class)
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
            'reference' => 'BUS-123',
            'account_id' => $this->account->id, 'category_id' => $this->expenseCategory->id,
        ]);
        Transaction::create([
            'user_id' => $this->user->id, 'type' => 'expense', 'amount' => 500,
            'txn_date' => '2026-08-16', 'title' => 'groceries',
            'account_id' => $this->account->id, 'category_id' => $this->expenseCategory->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get('/reports/export?period=custom&from=2026-08-16&to=2026-08-16&q=BUS-123')
            ->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('transportation', $content);
        $this->assertStringNotContainsString('groceries', $content);
        $this->assertStringContainsString('Fee,VAT,Note', $content);
    }
}
