<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Models\User;
use App\Services\Money\BalanceService;
use App\Services\Money\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The money rules that would be expensive to get wrong: which direction each
 * transaction type moves an account, how fees are charged, and whether a
 * person's ledger nets out correctly.
 */
class LedgerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $cash;

    private Account $bank;

    private Person $person;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Test Owner',
            'email' => 'owner@example.test',
            'password' => 'secret123',
        ]);

        $this->cash = Account::create([
            'user_id' => $this->user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0,
        ]);

        $this->bank = Account::create([
            'user_id' => $this->user->id, 'name' => 'DBBL', 'type' => 'bank', 'opening_balance' => 0,
        ]);

        $this->person = Person::create([
            'user_id' => $this->user->id, 'name' => 'Arif Bhai', 'opening_balance' => 0,
        ]);
    }

    private function txn(array $attributes): Transaction
    {
        return Transaction::create($attributes + [
            'user_id' => $this->user->id,
            'txn_date' => '2026-08-16',
            'title' => 'entry',
        ]);
    }

    private function cashBalance(): float
    {
        return (float) $this->cash->fresh()->current_balance;
    }

    public function test_income_adds_to_the_account(): void
    {
        $this->txn(['type' => 'income', 'amount' => 9000, 'account_id' => $this->cash->id]);

        $this->assertSame(9000.0, $this->cashBalance());
    }

    public function test_expense_subtracts_from_the_account(): void
    {
        $this->txn(['type' => 'income', 'amount' => 9000, 'account_id' => $this->cash->id]);
        $this->txn(['type' => 'expense', 'amount' => 2000, 'account_id' => $this->cash->id]);

        $this->assertSame(7000.0, $this->cashBalance());
    }

    public function test_a_fee_leaves_the_source_but_not_the_destination(): void
    {
        $this->txn(['type' => 'income', 'amount' => 9000, 'account_id' => $this->cash->id]);
        $this->txn([
            'type' => 'transfer', 'amount' => 4500, 'fee' => 100,
            'account_id' => $this->cash->id, 'to_account_id' => $this->bank->id,
        ]);

        // 9000 - 4500 - 100 charge
        $this->assertSame(4400.0, $this->cashBalance());
        // The other side receives the amount, never the charge.
        $this->assertSame(4500.0, (float) $this->bank->fresh()->current_balance);
    }

    public function test_a_transfer_charge_and_vat_are_deducted_only_from_the_source_account(): void
    {
        $this->txn(['type' => 'income', 'amount' => 9000, 'account_id' => $this->cash->id]);
        $transfer = $this->txn([
            'type' => 'transfer', 'amount' => 4500, 'fee' => 100, 'vat' => 15,
            'account_id' => $this->cash->id, 'to_account_id' => $this->bank->id,
        ]);

        $this->assertSame(4385.0, $this->cashBalance());
        $this->assertSame(4500.0, (float) $this->bank->fresh()->current_balance);
        $this->assertSame(4615.0, $transfer->totalAmount());

        $day = Carbon::parse('2026-08-16');
        $summary = app(ReportService::class)->summary($this->user->id, $day, $day->copy()->endOfDay());

        $this->assertSame(100.0, $summary['fees']);
        $this->assertSame(15.0, $summary['vat']);
        $this->assertSame(8885.0, app(ReportService::class)->balanceAsOf($this->user->id, $day));
    }

    public function test_lending_moves_money_out_and_records_a_receivable(): void
    {
        $this->txn([
            'type' => 'lend', 'amount' => 5000,
            'account_id' => $this->cash->id, 'person_id' => $this->person->id,
        ]);

        $this->assertSame(-5000.0, $this->cashBalance());
        $this->assertSame(5000.0, $this->person->fresh()->balance());
    }

    public function test_collecting_reduces_what_is_owed_to_me(): void
    {
        $this->txn(['type' => 'lend', 'amount' => 5000, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);
        $this->txn(['type' => 'collect', 'amount' => 2000, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);

        $this->assertSame(-3000.0, $this->cashBalance());
        $this->assertSame(3000.0, $this->person->fresh()->balance());
    }

    public function test_borrowing_and_repaying_run_the_other_way(): void
    {
        $this->txn(['type' => 'borrow', 'amount' => 1000, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);

        $this->assertSame(1000.0, $this->cashBalance());
        // Negative means I owe them.
        $this->assertSame(-1000.0, $this->person->fresh()->balance());

        $this->txn(['type' => 'repay', 'amount' => 400, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);

        $this->assertSame(600.0, $this->cashBalance());
        $this->assertSame(-600.0, $this->person->fresh()->balance());
    }

    public function test_a_person_can_flip_from_owing_me_to_being_owed(): void
    {
        // They owe me 21,500.
        $this->txn(['type' => 'lend', 'amount' => 21500, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);
        $this->assertSame(21500.0, $this->person->fresh()->balance());

        // Then I take 30,000 from them — one ledger, so it nets rather than
        // opening a second balance in the other direction.
        $this->txn(['type' => 'borrow', 'amount' => 30000, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);
        $this->assertSame(-8500.0, $this->person->fresh()->balance());

        $totals = app(ReportService::class)->lendingTotals($this->user->id);

        // The receivable is gone entirely; only the payable side is left.
        $this->assertSame(0.0, $totals['receivable']);
        $this->assertSame(8500.0, $totals['payable']);
        $this->assertSame(-8500.0, $totals['net']);
    }

    public function test_repaying_the_remainder_settles_the_person(): void
    {
        $this->txn(['type' => 'borrow', 'amount' => 5000, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);
        $this->txn(['type' => 'repay', 'amount' => 5000, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);

        $this->assertSame(0.0, $this->person->fresh()->balance());

        $totals = app(ReportService::class)->lendingTotals($this->user->id);
        $this->assertSame(0.0, $totals['receivable']);
        $this->assertSame(0.0, $totals['payable']);
    }

    public function test_moving_a_transaction_to_another_account_fixes_both(): void
    {
        $txn = $this->txn(['type' => 'expense', 'amount' => 2000, 'account_id' => $this->cash->id]);
        $this->assertSame(-2000.0, $this->cashBalance());

        $txn->update(['account_id' => $this->bank->id]);

        $this->assertSame(0.0, $this->cashBalance());
        $this->assertSame(-2000.0, (float) $this->bank->fresh()->current_balance);
    }

    public function test_deleting_and_restoring_keeps_balances_honest(): void
    {
        $txn = $this->txn(['type' => 'expense', 'amount' => 2000, 'account_id' => $this->cash->id]);

        $txn->delete();
        $this->assertSame(0.0, $this->cashBalance());

        $txn->restore();
        $this->assertSame(-2000.0, $this->cashBalance());
    }

    public function test_opening_balance_is_part_of_the_running_total(): void
    {
        $this->cash->update(['opening_balance' => 1500]);
        app(BalanceService::class)->recalculate($this->cash);

        $this->assertSame(1500.0, $this->cashBalance());

        $this->txn(['type' => 'expense', 'amount' => 500, 'account_id' => $this->cash->id]);
        $this->assertSame(1000.0, $this->cashBalance());
    }

    public function test_a_full_recalculate_lands_on_the_same_numbers(): void
    {
        $this->txn(['type' => 'income', 'amount' => 9000, 'account_id' => $this->cash->id]);
        $this->txn(['type' => 'transfer', 'amount' => 1000, 'fee' => 20, 'account_id' => $this->cash->id, 'to_account_id' => $this->bank->id]);

        $before = $this->cashBalance();
        app(BalanceService::class)->recalculateAll($this->user->id);

        $this->assertSame($before, $this->cashBalance());
    }

    public function test_lending_is_reported_separately_from_spending(): void
    {
        $this->txn(['type' => 'expense', 'amount' => 2000, 'account_id' => $this->cash->id]);
        $this->txn(['type' => 'lend', 'amount' => 5000, 'account_id' => $this->cash->id, 'person_id' => $this->person->id]);

        $day = Carbon::parse('2026-08-16');
        $summary = app(ReportService::class)->summary($this->user->id, $day, $day->copy()->endOfDay());

        // Money lent out is not money spent, so it must not inflate expenses.
        $this->assertSame(2000.0, $summary['expense']);
        $this->assertSame(5000.0, $summary['lent']);
    }

    public function test_accounts_flagged_out_of_the_total_are_excluded(): void
    {
        $invest = Account::create([
            'user_id' => $this->user->id, 'name' => 'Invest', 'type' => 'investment',
            'opening_balance' => 0, 'include_in_total' => false,
        ]);

        $this->txn(['type' => 'income', 'amount' => 1000, 'account_id' => $this->cash->id]);
        $this->txn(['type' => 'income', 'amount' => 5000, 'account_id' => $invest->id]);

        $reports = app(ReportService::class);

        $this->assertSame(1000.0, $reports->availableBalance($this->user->id));
        $this->assertSame(6000.0, $reports->totalBalance($this->user->id));
    }

    public function test_report_helpers_run_against_the_real_database(): void
    {
        $category = Category::create([
            'user_id' => $this->user->id, 'name' => 'Transportation', 'type' => 'expense',
        ]);

        $this->txn(['type' => 'expense', 'amount' => 2000, 'account_id' => $this->cash->id, 'category_id' => $category->id]);

        $reports = app(ReportService::class);
        $day = Carbon::parse('2026-08-16');

        // These use MySQL date functions, so this is really a SQL smoke test.
        $this->assertCount(6, $reports->monthlyTrend($this->user->id, 6));
        $this->assertCount(1, $reports->dailyTotals($this->user->id, $day, $day));
        $this->assertSame('Transportation', $reports->categoryBreakdown($this->user->id, $day, $day)->first()->name);
        $this->assertIsFloat($reports->balanceAsOf($this->user->id, $day));
    }
}
