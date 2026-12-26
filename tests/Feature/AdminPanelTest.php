<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Transaction;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** The overview, and finding people and payments. Approving is in SubscriptionTest. */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 12:00'));
    }

    private function admin(): User
    {
        return User::create(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => 'secret123', 'is_super_admin' => true]);
    }

    private function customer(string $name, array $values = []): User
    {
        $user = User::create(['name' => $name, 'email' => strtolower($name).'@example.test', 'password' => 'secret123']);
        $user->forceFill($values)->save();

        return $user;
    }

    /** One customer in every state, and one more whose paid time stops this week. */
    private function everyState(): void
    {
        $this->customer('Tina', ['trial_ends_at' => now()->addDays(10)]);
        $this->customer('Paul', ['trial_ends_at' => now()->subMonth(), 'subscription_ends_at' => now()->addDays(40)]);
        $this->customer('Sam', ['trial_ends_at' => now()->subMonth(), 'subscription_ends_at' => now()->addDays(3)]);
        $this->customer('Edna', ['trial_ends_at' => now()->subMonth(), 'subscription_ends_at' => now()->subDay()]);
        $this->customer('Otto', ['status' => 'inactive']);
    }

    private function payment(User $user, string $trx, float $amount, string $status = 'approved', ?string $when = null): SubscriptionPayment
    {
        $payment = new SubscriptionPayment;
        $payment->timestamps = false;
        $at = Carbon::parse($when ?? now());
        $payment->forceFill([
            'user_id' => $user->id, 'plan' => 'monthly', 'months' => 1, 'amount' => $amount, 'method' => 'bkash',
            'sender' => '01800000000', 'trx_id' => $trx, 'status' => $status,
            'reviewed_at' => $status === 'pending' ? null : $at, 'created_at' => $at, 'updated_at' => $at,
        ])->save();

        return $payment;
    }

    public function test_only_the_admin_can_open_the_panel(): void
    {
        $this->get('/manage')->assertRedirect(route('admin.login'));
        $this->actingAs($this->customer('Tina'))->get('/manage')->assertNotFound();
        $this->actingAs($this->admin())->get('/manage')->assertOk()->assertSee('Overview');
    }

    public function test_the_overview_counts_customers_and_what_is_waiting(): void
    {
        $this->everyState();
        $this->payment(User::where('name', 'Tina')->firstOrFail(), 'LATER', 100, 'pending', '2026-12-15 11:00');
        $this->payment(User::where('name', 'Edna')->firstOrFail(), 'FIRST', 100, 'pending', '2026-12-13 11:00');

        $this->actingAs($this->admin())->get(route('admin.overview'))->assertOk()
            ->assertViewHas('counts', fn ($counts) => $counts->map(fn ($n) => (int) $n)->sortKeys()->all()
                === ['admin' => 1, 'ended' => 1, 'off' => 1, 'subscribed' => 2, 'trial' => 1])
            ->assertViewHas('soon', fn ($soon) => $soon->pluck('name')->all() === ['Sam'])
            ->assertViewHas('newest', fn ($newest) => $newest->count() === 5 && ! $newest->contains('name', 'Boss'))
            ->assertSee('2টা payment মেলানো বাকি, 1 জনের মেয়াদ শেষের পথে')
            ->assertSee('5 জন গ্রাহক')
            ->assertSeeInOrder(['FIRST', '2 দিন ধরে অপেক্ষায়', 'LATER', '1 ঘণ্টা ধরে অপেক্ষায়']);
    }

    public function test_the_overview_adds_up_approved_payments_by_the_month_they_were_approved(): void
    {
        $user = $this->customer('Paul');
        $this->payment($user, 'A', 100, 'approved', '2026-12-01 00:00');
        $this->payment($user, 'B', 250, 'approved', '2026-12-15 09:00');
        $this->payment($user, 'C', 500, 'approved', '2026-11-30 23:59');
        $this->payment($user, 'D', 70, 'approved', '2026-07-01 00:00');
        $this->payment($user, 'E', 9000, 'approved', '2026-06-30 23:59');
        $this->payment($user, 'F', 9000, 'rejected');
        $this->payment($user, 'G', 9000, 'pending');

        $this->actingAs($this->admin())->get(route('admin.overview'))->assertOk()
            ->assertViewHas('received', fn ($months) => $months->map(fn ($row) => [$row['month']->format('Y-m'), $row['total'], $row['payments']])->all() === [
                ['2026-07', 70.0, 1], ['2026-08', 0.0, 0], ['2026-09', 0.0, 0],
                ['2026-10', 0.0, 0], ['2026-11', 500.0, 1], ['2026-12', 350.0, 2],
            ])
            ->assertSee('৳350');
    }

    public function test_an_empty_site_says_so(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.overview'))->assertOk()->assertSee('আজ কিছু বাকি নেই')->assertSee('0 জন গ্রাহক');
        $this->get(route('admin.payments'))->assertOk()->assertSee('এখনো কোনো payment আসেনি');
    }

    public function test_the_state_agrees_with_what_the_account_can_do(): void
    {
        $past = now()->subDay();
        $future = now()->addDay();

        foreach ([
            ['trial', null, $future], ['ended', null, $past], ['ended', $past, $past],
            ['subscribed', $future, $past], ['subscribed', $future, null], ['trial', $past, $future], ['subscribed', null, null],
        ] as $i => [$state, $paid, $trial]) {
            $user = $this->customer("Case{$i}", ['subscription_ends_at' => $paid, 'trial_ends_at' => $trial]);
            $found = User::withState()->findOrFail($user->id);

            $this->assertSame($state, $found->getAttribute('state'), "case {$i}");
            $this->assertSame($state !== 'ended', $found->canWrite(), "case {$i}");
            $this->assertSame($found->accessEndsAt()?->toDateTimeString(), $found->getAttribute('access_ends'), "case {$i}");
        }
    }

    public function test_users_can_be_filtered_by_state(): void
    {
        $this->everyState();
        $this->actingAs($this->admin());

        foreach ([
            'trial' => ['Tina'], 'subscribed' => ['Paul', 'Sam'], 'soon' => ['Sam'], 'ended' => ['Edna'], 'off' => ['Otto'], 'admin' => ['Boss'],
        ] as $show => $names) {
            $this->get(route('admin.users', ['show' => $show]))->assertOk()
                ->assertViewHas('users', fn ($users) => $users->pluck('name')->sort()->values()->all() === $names);
        }

        $this->get(route('admin.users'))->assertViewHas('users', fn ($users) => $users->total() === 6);
        $this->get(route('admin.users', ['show' => 'nonsense']))->assertSessionHasErrors('show');
    }

    public function test_users_can_be_found_by_name_email_or_phone(): void
    {
        $this->customer('Rahim', ['phone' => '01711223344']);
        $this->customer('Karim', ['email' => 'a_b@example.test', 'status' => 'inactive']);
        $this->customer('Salma', ['email' => 'axb@example.test']);
        $this->actingAs($this->admin());

        $names = fn (array $query) => $this->get(route('admin.users', $query))->assertOk()->viewData('users')->pluck('name')->all();

        $this->assertSame(['Rahim'], $names(['q' => 'rahi']));
        $this->assertSame(['Rahim'], $names(['q' => '1122']));
        $this->assertSame(['Salma'], $names(['q' => 'axb@']));
        // Wildcards are looked for as they are written.
        $this->assertSame(['Karim'], $names(['q' => 'a_b']));
        $this->assertSame([], $names(['q' => '%']));

        // The search and the filter narrow the list together, and so do the counts.
        $this->assertSame([], $names(['q' => 'karim', 'show' => 'trial']));
        $this->get(route('admin.users', ['q' => 'karim']))
            ->assertViewHas('counts', fn ($counts) => $counts->map(fn ($n) => (int) $n)->all() === ['off' => 1]);
    }

    public function test_the_next_page_keeps_the_search_and_the_filter(): void
    {
        foreach (range(1, 11) as $i) {
            $this->customer("Person{$i}");
        }

        $this->actingAs($this->admin())->get(route('admin.users', ['q' => 'person', 'show' => 'trial']))->assertOk()
            ->assertViewHas('users', fn ($users) => str_contains($users->nextPageUrl(), 'q=person') && str_contains($users->nextPageUrl(), 'show=trial'));
    }

    public function test_payments_can_be_filtered_and_the_longest_wait_comes_first(): void
    {
        $user = $this->customer('Paul');
        $this->payment($user, 'NEW', 100, 'pending', '2026-12-15 10:00');
        $this->payment($user, 'OLD', 100, 'pending', '2026-12-10 10:00');
        $this->payment($user, 'DONE', 100, 'approved', '2026-12-14 10:00');
        $this->payment($user, 'NO', 100, 'rejected', '2026-12-12 10:00');
        $this->actingAs($this->admin());

        $found = fn (array $query) => $this->get(route('admin.payments', $query))->assertOk()->viewData('payments')->pluck('trx_id')->all();

        $this->assertSame(['OLD', 'NEW', 'DONE', 'NO'], $found([]));
        $this->assertSame(['OLD', 'NEW'], $found(['show' => 'pending']));
        $this->assertSame(['DONE'], $found(['show' => 'approved']));
        $this->assertSame(['NO'], $found(['show' => 'rejected']));
    }

    public function test_the_panel_never_shows_anyones_money(): void
    {
        $user = $this->customer('Paul', ['phone' => '01711223344']);
        $account = Account::create(['user_id' => $user->id, 'name' => 'Secret wallet', 'type' => 'cash', 'opening_balance' => 987654, 'current_balance' => 987654]);
        Transaction::create(['user_id' => $user->id, 'type' => 'expense', 'amount' => 4321, 'account_id' => $account->id, 'txn_date' => now()->toDateString(), 'title' => 'Secret purchase']);
        $this->payment($user, 'WAITING', 100, 'pending');
        $this->actingAs($this->admin());

        foreach (['admin.overview', 'admin.payments', 'admin.users'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('Paul')
                ->assertDontSee('Secret')->assertDontSee('9,87,654')->assertDontSee('9,83,333')->assertDontSee('4,321');
        }
    }

    public function test_the_menu_fits_who_is_looking_and_where(): void
    {
        $user = $this->customer('Paul');
        $this->payment($user, 'WAITING', 100, 'pending');

        $this->actingAs($user)->get(route('money.dashboard'))->assertOk()->assertDontSee(route('admin.overview'));

        $this->actingAs($this->admin())->get(route('money.dashboard'))->assertOk()
            ->assertSee(route('admin.overview'))->assertSee('1<span class="sr-only"> payment অপেক্ষায়</span>', false);

        // The way back, the password and signing out are all still there.
        $this->get(route('admin.users'))->assertOk()
            ->assertSeeInOrder([route('admin.overview'), route('admin.payments'), route('admin.users'), route('money.dashboard'), 'changePasswordBtn', route('logout')])
            ->assertDontSee(route('money.transactions.create'));
    }
}
