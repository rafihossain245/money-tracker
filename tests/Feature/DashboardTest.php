<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Budget;
use App\Models\Money\Category;
use App\Models\Money\Person;
use App\Models\Money\Recurring;
use App\Models\Money\Transaction;
use App\Models\User;
use App\Services\Money\StarterData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The page people land on after signing in, from an empty ledger to a full one. */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private const CHECKLIST = 'শুরুর ব্যালেন্স লিখুন';

    private const TRIAL = 'Free trial-এর আর';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-09-15 10:00:00');
        config(['billing.trial_days' => 14]);
    }

    private function customer(string $email = 'a@example.test', bool $admin = false): User
    {
        $user = User::create(['name' => 'Customer', 'email' => $email, 'password' => 'secret123', 'is_super_admin' => $admin]);
        app(StarterData::class)->seed($user->id);

        return $user;
    }

    private function entry(User $user, array $overrides = []): Transaction
    {
        return Transaction::create($overrides + [
            'user_id' => $user->id,
            'type' => 'expense',
            'amount' => 120,
            'account_id' => $this->account($user)->id,
            'category_id' => Category::owned($user->id)->where('name', 'Food')->value('id'),
            'txn_date' => '2026-09-15',
            'title' => 'Tea',
        ]);
    }

    private function account(User $user): Account
    {
        return Account::owned($user->id)->where('name', 'Cash')->firstOrFail();
    }

    private function budget(User $user): Budget
    {
        return Budget::create([
            'user_id' => $user->id, 'month' => '2026-09-01', 'amount' => 5000,
            'category_id' => Category::owned($user->id)->where('name', 'Food')->value('id'),
        ]);
    }

    private function recurring(User $user, array $overrides = []): Recurring
    {
        return Recurring::create($overrides + [
            'user_id' => $user->id, 'type' => 'expense', 'amount' => 9000, 'account_id' => $this->account($user)->id,
            'title' => 'House rent', 'frequency' => 'monthly', 'start_date' => '2026-10-01', 'next_date' => '2026-10-01',
        ]);
    }

    private function home(User $user): TestResponse
    {
        return $this->actingAs($user)->get(route('money.dashboard'))->assertOk();
    }

    public function test_a_new_account_is_shown_how_to_start_instead_of_zeros(): void
    {
        $this->home($this->customer())
            ->assertViewHas('steps', ['opening' => false, 'entry' => false, 'plan' => false])
            ->assertSee(self::CHECKLIST)
            ->assertSee('href="'.route('money.accounts.index').'" class="flex min-h-16', false)
            ->assertSee('href="'.route('money.transactions.create').'" class="flex min-h-16', false)
            ->assertSee('href="'.route('money.budgets.index').'" class="btn', false)
            ->assertSee('href="'.route('money.recurring.index').'" class="btn', false)
            ->assertSee('আজ এখনো কিছু লেখা হয়নি')
            ->assertDontSee('September মাস')
            ->assertDontSee('সাম্প্রতিক লেনদেন')
            ->assertDontSee('আমার account');
    }

    public function test_each_step_is_ticked_by_what_has_been_recorded(): void
    {
        $user = $this->customer();

        $this->account($user)->update(['opening_balance' => 500, 'current_balance' => 500]);
        $this->home($user)
            ->assertViewHas('steps', ['opening' => true, 'entry' => false, 'plan' => false])
            ->assertSee('3টার মধ্যে 1টা হয়েছে')
            // There is a balance to show now, but still nothing written.
            ->assertSee('আমার account')
            ->assertDontSee('সাম্প্রতিক লেনদেন');

        $this->entry($user);
        $this->home($user)
            ->assertViewHas('steps', ['opening' => true, 'entry' => true, 'plan' => false])
            ->assertSee('September মাস')
            ->assertSee('Details of Tea');

        // Either a budget or a recurring bill finishes the list.
        $budget = $this->budget($user);
        $this->home($user)->assertViewHas('steps', fn ($steps) => $steps === null)->assertDontSee(self::CHECKLIST);

        $budget->delete();
        $this->home($user)->assertSee(self::CHECKLIST);

        $this->recurring($user);
        $this->home($user)->assertViewHas('steps', fn ($steps) => $steps === null)->assertDontSee(self::CHECKLIST);
    }

    public function test_the_checklist_leaves_at_the_tenth_entry_even_if_unfinished(): void
    {
        $user = $this->customer();

        foreach (range(1, 9) as $i) {
            $this->entry($user);
        }
        $this->home($user)->assertSee(self::CHECKLIST);

        $this->entry($user);
        $this->home($user)->assertViewHas('steps', fn ($steps) => $steps === null)->assertDontSee(self::CHECKLIST);
    }

    public function test_an_ended_account_is_not_asked_to_do_what_it_cannot(): void
    {
        $user = $this->customer();
        $user->forceFill(['trial_ends_at' => now()->subDay()])->save();

        $this->home($user)
            ->assertViewHas('steps', fn ($steps) => $steps === null)
            ->assertDontSee(self::CHECKLIST)
            ->assertDontSee(self::TRIAL)
            ->assertDontSee('আজকের একটা খরচ')
            ->assertSee('এখনো কিছু লেখা হয়নি')
            ->assertSee('Renew');
    }

    public function test_only_someone_on_a_free_trial_sees_the_days_left(): void
    {
        $user = $this->customer();
        $left = '<span class="figure font-semibold text-slate-900">14</span>';

        // The same count the Subscription page gives, and only on this page.
        $this->home($user)->assertSee(self::TRIAL)->assertSee($left, false);
        $this->get(route('billing.index'))->assertOk()->assertSee('>14</span>', false)->assertDontSee(self::TRIAL);

        // In the last three days the banner takes over, so it is never said twice.
        Carbon::setTestNow('2026-09-27 10:00:00');
        $this->home($user)->assertDontSee(self::TRIAL)->assertSee('তারিখে শেষ হবে');

        $user->extendSubscription(1);
        $this->home($user)->assertDontSee(self::TRIAL)->assertDontSee('তারিখে শেষ হবে');

        $this->home($this->customer('boss@example.test', true))->assertDontSee(self::TRIAL);
    }

    public function test_someone_elses_records_neither_show_nor_tick_a_step(): void
    {
        $other = $this->customer('b@example.test');
        $wallet = Account::create(['user_id' => $other->id, 'name' => 'Private wallet', 'type' => 'cash', 'opening_balance' => 77123]);
        $person = Person::create(['user_id' => $other->id, 'name' => 'Private friend', 'opening_balance' => 4321]);
        $this->budget($other);
        $this->recurring($other, ['title' => 'Private bill', 'next_date' => '2026-09-01']);
        foreach (['2026-08-10', '2026-09-10'] as $date) {
            $this->entry($other, ['account_id' => $wallet->id, 'title' => 'Private entry', 'txn_date' => $date]);
            $this->entry($other, ['account_id' => $wallet->id, 'title' => 'Private loan', 'type' => 'lend', 'category_id' => null, 'person_id' => $person->id, 'txn_date' => $date]);
        }

        $this->home($this->customer())
            ->assertViewHas('entries', 0)
            ->assertViewHas('steps', ['opening' => false, 'entry' => false, 'plan' => false])
            ->assertDontSee('Private')
            ->assertDontSee('76,643');

        // The other person does see them, so the check above means something.
        $this->home($other)->assertSee('Private wallet')->assertSee('76,643')->assertSee('Private bill')
            ->assertSee('Private entry')->assertSee('Private friend');
    }

    public function test_the_six_month_chart_prints_every_amount(): void
    {
        $user = $this->customer();
        $chart = 'id="home-trend"';
        $this->entry($user, ['amount' => 1250]);

        // One month has nothing to be compared with.
        $this->home($user)->assertDontSee($chart, false);

        $this->entry($user, ['type' => 'income', 'amount' => 45000, 'txn_date' => '2026-08-03', 'title' => 'Salary',
            'category_id' => Category::owned($user->id)->where('name', 'Salary')->value('id')]);
        $this->entry($user, ['amount' => 9750, 'txn_date' => '2026-08-05', 'title' => 'Bazar']);

        $this->home($user)->assertSeeInOrder([
            $chart, 'Jul', 'আয়-খরচ নেই',
            'Aug', __('terms.income'), '৳45,000', __('terms.expense'), '৳9,750',
            'Sep', 'চলছে', __('terms.income'), '৳0', __('terms.expense'), '৳1,250',
            'id="home-categories"', 'Food', '৳1,250',
        ], false);
    }
}
