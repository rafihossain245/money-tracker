<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Models\User;
use App\Services\Money\StatementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** A printed statement must agree with the balances the app already shows. */
class StatementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $cash;

    private Account $bank;

    private Person $person;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-09-15 12:00:00');

        $this->user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123']);
        $this->cash = Account::create(['user_id' => $this->user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 1000]);
        $this->bank = Account::create(['user_id' => $this->user->id, 'name' => 'DBBL', 'type' => 'bank', 'opening_balance' => 0]);
        $this->person = Person::create(['user_id' => $this->user->id, 'name' => 'Arif Bhai', 'opening_balance' => 100]);

        $this->txn(['type' => 'income', 'amount' => 500, 'account_id' => $this->cash->id, 'txn_date' => '2026-08-20']);
        $this->txn(['type' => 'lend', 'amount' => 200, 'account_id' => $this->cash->id, 'person_id' => $this->person->id, 'txn_date' => '2026-08-25']);
        $this->txn(['type' => 'transfer', 'amount' => 300, 'fee' => 10, 'vat' => 1.5, 'account_id' => $this->cash->id, 'to_account_id' => $this->bank->id, 'txn_date' => '2026-09-01']);
        $this->txn(['type' => 'collect', 'amount' => 50, 'account_id' => $this->cash->id, 'person_id' => $this->person->id, 'txn_date' => '2026-09-10']);
    }

    private function txn(array $attributes): Transaction
    {
        return Transaction::create($attributes + ['user_id' => $this->user->id, 'title' => 'entry']);
    }

    private function statement(Account $account, ?string $from): array
    {
        return app(StatementService::class)->account($account, $from ? Carbon::parse($from) : null, now());
    }

    public function test_an_account_statement_brings_the_earlier_balance_forward(): void
    {
        $statement = $this->statement($this->cash, '2026-09-01');

        $this->assertSame(1300.0, $statement['brought']);
        $this->assertSame(311.5, $statement['out']);
        $this->assertSame(50.0, $statement['in']);
        $this->assertSame(1038.5, $statement['closing']);
        $this->assertCount(2, $statement['rows']);
    }

    public function test_a_full_statement_closes_on_the_account_balance(): void
    {
        foreach ([$this->cash, $this->bank] as $account) {
            $this->assertSame((float) $account->fresh()->current_balance, $this->statement($account, null)['closing']);
        }
    }

    public function test_a_person_statement_closes_on_the_person_balance(): void
    {
        $statement = app(StatementService::class)->person($this->person, Carbon::parse('2026-09-01'), now());

        $this->assertSame(300.0, $statement['brought']);
        $this->assertSame($this->person->balance(), $statement['closing']);
    }

    public function test_every_printable_page_loads_for_its_owner_only(): void
    {
        $owned = [
            route('money.accounts.statement', $this->cash),
            route('money.people.statement', $this->person),
            route('money.transactions.receipt', Transaction::first()),
        ];
        $all = array_merge($owned, [
            route('money.day.print', '2026-09-01'),
            route('money.reports.monthly.print', ['month' => '2026-09']),
            route('money.transactions.print'),
        ]);

        foreach ($all as $url) {
            $this->get($url)->assertRedirect();
        }

        $this->actingAs($this->user);

        foreach ($all as $url) {
            $this->get($url)->assertOk()->assertSee('Print / Save as PDF');
        }

        $this->actingAs(User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'secret123']));

        foreach ($owned as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_amounts_are_written_in_lakh_and_crore(): void
    {
        $this->assertSame('Zero Taka Only', taka_in_words(0));
        $this->assertSame('One Lakh Twenty Three Thousand Four Hundred Fifty Six Taka Only', taka_in_words(123456));
        $this->assertSame('Two Crore Five Taka Only', taka_in_words(20000005));
        $this->assertSame('Fifteen Taka and Seventy Five Paisa Only', taka_in_words(15.75));
        $this->assertSame('Minus Ten Taka Only', taka_in_words(-10));
    }
}
