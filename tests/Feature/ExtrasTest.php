<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Copying an entry, naming things inline, the yearly report, backup and manual extension. */
class ExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'owner@example.test', bool $admin = false): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'secret123', 'is_super_admin' => $admin]);
    }

    private function cash(User $user): Account
    {
        return Account::create(['user_id' => $user->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
    }

    private function entry(User $user, array $values = []): Transaction
    {
        return Transaction::create($values + [
            'user_id' => $user->id, 'type' => 'expense', 'amount' => 80, 'title' => 'rickshaw',
            'txn_date' => '2026-03-05', 'account_id' => $this->cash($user)->id,
        ]);
    }

    public function test_copying_an_entry_leaves_its_receipt_and_dates_behind(): void
    {
        Carbon::setTestNow('2026-09-15 10:00:00');
        $user = $this->user();
        $source = $this->entry($user, ['attachment' => 'receipts/a.pdf', 'reference' => 'TRX1', 'due_date' => '2026-04-01']);

        $copy = $this->actingAs($user)->get(route('money.transactions.create', ['copy' => $source->id]))
            ->assertOk()->assertSee('Copy entry')->viewData('transaction');

        $this->assertFalse($copy->exists);
        $this->assertSame('rickshaw', $copy->title);
        $this->assertSame('2026-09-15', $copy->txn_date->toDateString());
        $this->assertNull($copy->attachment);
        $this->assertNull($copy->reference);
        $this->assertNull($copy->due_date);

        $this->actingAs($this->user('b@example.test'))
            ->get(route('money.transactions.create', ['copy' => $source->id]))->assertNotFound();
    }

    public function test_a_new_person_or_category_can_be_named_on_the_entry_form(): void
    {
        $other = $this->user('b@example.test');
        Person::create(['user_id' => $other->id, 'name' => 'Arif']);

        $user = $this->user();
        $cash = $this->cash($user);
        $base = ['amount' => 50, 'title' => 'x', 'txn_date' => '2026-09-15', 'account_id' => $cash->id];

        $this->actingAs($user);
        $this->post(route('money.transactions.store'), $base + ['type' => 'lend', 'new_person' => 'Arif'])->assertSessionHasNoErrors();
        $this->post(route('money.transactions.store'), $base + ['type' => 'lend', 'new_person' => 'Arif'])->assertSessionHasNoErrors();
        $this->post(route('money.transactions.store'), $base + ['type' => 'expense', 'new_category' => 'Tea'])->assertSessionHasNoErrors();

        // One of each, mine and usable, however often the name is typed.
        $person = Person::owned($user->id)->sole();
        $this->assertTrue($person->is_active);
        $category = Category::owned($user->id)->sole();
        $this->assertSame(['Tea', 'expense', true], [$category->name, $category->type, $category->is_active]);
        $this->assertSame(2, Transaction::owned($user->id)->where('person_id', $person->id)->count());
        $this->assertSame(1, Transaction::owned($user->id)->where('category_id', $category->id)->count());

        // Neither list nor name is still an error, and a failed entry leaves nothing behind.
        $this->post(route('money.transactions.store'), $base + ['type' => 'lend'])->assertSessionHasErrors('person_id');
        $this->post(route('money.transactions.store'), ['type' => 'lend', 'new_person' => 'Ghost'])->assertSessionHasErrors('amount');
        $this->assertSame(1, Person::owned($user->id)->count());
    }

    public function test_the_yearly_report_adds_up_one_users_year(): void
    {
        $user = $this->user();
        $this->entry($user, ['fee' => 5]);
        $this->entry($user, ['type' => 'income', 'amount' => 500, 'txn_date' => '2026-12-31']);
        $this->entry($user, ['txn_date' => '2025-12-31', 'amount' => 999]);
        $this->entry($this->user('b@example.test'), ['amount' => 7000]);

        $response = $this->actingAs($user)->get(route('money.reports.yearly', ['year' => 2026]))->assertOk();
        $months = $response->viewData('months')->keyBy('month');

        $this->assertCount(12, $months);
        $this->assertSame(-85.0, $months['2026-03']['net']);
        $this->assertSame(500.0, $months['2026-12']['income']);
        $this->assertSame(415.0, $response->viewData('summary')['net']);

        $this->get(route('money.reports.yearly.print', ['year' => 2026]))->assertOk()->assertSee('Month by month');
        $this->get(route('money.reports.yearly', ['year' => 'abc']))->assertSessionHasErrors('year');
    }

    public function test_the_backup_holds_only_my_records_even_after_access_ends(): void
    {
        $this->entry($this->user('b@example.test'), ['title' => 'someone-elses-secret']);

        $user = $this->user();
        $this->entry($user, ['title' => 'চা নাস্তা']);
        $this->entry($user, ['title' => 'deleted-line'])->delete();
        $user->forceFill(['trial_ends_at' => now()->subDay()])->save();

        $body = $this->actingAs($user)->get(route('money.profile.backup'))->assertOk()->assertDownload()->streamedContent();
        $data = json_decode($body, true);

        $this->assertSame(['চা নাস্তা'], array_column($data['transactions'], 'title'));
        $this->assertCount(2, $data['accounts']);
        $this->assertSame(['name', 'email', 'phone', 'address'], array_keys($data['profile']));
        $this->assertStringNotContainsString('someone-elses-secret', $body);
        $this->assertStringNotContainsString('password', $body);
    }

    public function test_only_the_admin_can_extend_an_account_by_hand(): void
    {
        $user = $this->user();
        $trialEnd = $user->trial_ends_at->copy();
        $admin = $this->user('boss@example.test', true);

        $this->actingAs($user)->post(route('admin.users.extend', $user), ['months' => 12])->assertNotFound();
        $this->assertNull($user->fresh()->subscription_ends_at);

        $this->actingAs($admin);
        $this->post(route('admin.users.extend', $user), ['months' => 99])->assertSessionHasErrors('months');
        $this->post(route('admin.users.extend', $admin), ['months' => 1])->assertForbidden();
        $this->post(route('admin.users.extend', $user), ['months' => 3])->assertSessionHasNoErrors();

        // Added after the unused trial, not instead of it.
        $this->assertSame($trialEnd->addMonthsNoOverflow(3)->toDateString(), $user->fresh()->subscription_ends_at->toDateString());
        $this->get(route('admin.users'))->assertOk()->assertSee('Subscribed');
    }
}
