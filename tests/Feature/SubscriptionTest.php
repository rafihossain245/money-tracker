<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Category;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Sign-up, the free trial, read-only expiry and manual payment approval. */
class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'billing.registration_open' => true,
            'billing.trial_days' => 14,
            'billing.plans.monthly.price' => 100,
            'billing.methods.bkash.account' => '01700000000',
        ]);
    }

    private function user(string $email = 'a@example.test', bool $admin = false): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'secret123', 'is_super_admin' => $admin]);
    }

    private function expired(string $email = 'a@example.test'): User
    {
        $user = $this->user($email);
        $user->forceFill(['trial_ends_at' => now()->subDay()])->save();

        return $user;
    }

    private function signUp(array $overrides = [])
    {
        return $this->post('/register', $overrides + [
            'name' => 'আরিফ', 'email' => 'new@example.test', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ]);
    }

    private function pay(array $overrides = [])
    {
        return $this->post(route('billing.store'), $overrides + [
            'plan' => 'monthly', 'method' => 'bkash', 'sender' => '01800000000', 'trx_id' => 'abc123',
        ]);
    }

    public function test_signing_up_starts_a_trial_with_starter_data_and_no_extra_rights(): void
    {
        $this->signUp(['is_super_admin' => 1, 'subscription_ends_at' => '2099-01-01'])->assertRedirect(route('money.dashboard'));

        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertFalse($user->is_super_admin);
        $this->assertNull($user->subscription_ends_at);
        $this->assertTrue($user->trial_ends_at->isSameDay(now()->addDays(14)));
        $this->assertNotEmpty($user->username);
        $this->assertSame(5, Account::owned($user->id)->count());
        $this->assertSame(19, Category::owned($user->id)->count());
        $this->get(route('money.dashboard'))->assertOk();
    }

    public function test_sign_up_is_closed_by_default_and_rate_limited(): void
    {
        config(['billing.registration_open' => false]);
        $this->get('/register')->assertNotFound();
        $this->signUp()->assertNotFound();

        config(['billing.registration_open' => true]);
        foreach (range(1, 5) as $i) {
            $this->signUp(['email' => "n{$i}@example.test"]);
            auth()->logout();
        }
        $this->signUp(['email' => 'n6@example.test'])->assertSessionHasErrors('email');
        $this->assertSame(5, User::count());
    }

    public function test_an_expired_account_can_read_and_export_but_not_write(): void
    {
        $this->actingAs($this->expired());

        $this->get(route('money.dashboard'))->assertOk()->assertSee('Renew');
        // Controls that change things are hidden, not just refused.
        $this->get(route('money.accounts.index'))->assertSee('read-only', false)->assertSee('data-write', false);
        $this->get(route('money.reports.export'))->assertOk();
        $this->post(route('money.accounts.store'), ['name' => 'X', 'type' => 'cash'])->assertRedirect(route('billing.index'));
        $this->assertSame(0, Account::count());

        // The ways out stay open.
        $this->put(route('money.profile.update'), ['name' => 'Still me'])->assertSessionHasNoErrors();
        $this->pay()->assertSessionHasNoErrors();
        $this->assertSame(1, SubscriptionPayment::count());
    }

    public function test_the_admin_is_never_blocked_and_others_cannot_see_admin_pages(): void
    {
        $admin = $this->user('boss@example.test', true);
        $this->assertTrue($admin->canWrite());
        $this->assertNull($admin->trial_ends_at);

        $this->actingAs($admin)->get(route('admin.payments'))->assertOk();
        $this->get(route('admin.users'))->assertOk();

        $this->actingAs($this->user());
        $this->get(route('admin.payments'))->assertNotFound();
        $this->get(route('admin.users'))->assertNotFound();
        $this->post(route('admin.users.toggle', $admin))->assertNotFound();
    }

    public function test_approving_twice_extends_once_and_keeps_unused_trial_days(): void
    {
        $user = $this->user();
        $trialEnd = $user->trial_ends_at->copy();
        $this->actingAs($user);
        $this->pay(['amount' => 1, 'months' => 99]);

        $payment = SubscriptionPayment::firstOrFail();
        $this->assertSame(100.0, (float) $payment->amount);
        $this->assertSame(1, (int) $payment->months);

        $this->actingAs($this->user('boss@example.test', true));
        $this->post(route('admin.payments.approve', $payment));
        $this->post(route('admin.payments.approve', $payment));
        $this->post(route('admin.payments.reject', $payment));

        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertSame(
            $trialEnd->addMonthsNoOverflow(1)->toDateString(),
            $user->fresh()->subscription_ends_at->toDateString()
        );
    }

    public function test_a_transaction_id_cannot_be_used_twice(): void
    {
        $this->actingAs($this->user());
        $this->pay();
        $this->pay(['trx_id' => 'ABC123'])->assertSessionHasErrors('trx_id');

        $this->actingAs($this->user('b@example.test'));
        $this->pay()->assertSessionHasErrors('trx_id');
        $this->assertSame(1, SubscriptionPayment::count());
    }

    public function test_a_payment_screenshot_is_private(): void
    {
        Storage::fake('local');
        $owner = $this->user();
        $this->actingAs($owner);
        $this->pay(['screenshot' => UploadedFile::fake()->image('p.png')]);
        $url = route('billing.screenshot', SubscriptionPayment::firstOrFail());

        $this->get($url)->assertOk();
        $this->actingAs($this->user('boss@example.test', true))->get($url)->assertOk();
        $this->actingAs($this->user('b@example.test'))->get($url)->assertNotFound();
        $this->get(route('billing.index'))->assertOk()->assertDontSee('ABC123');
    }

    public function test_a_turned_off_account_cannot_sign_in_or_carry_on(): void
    {
        $user = $this->user();
        $user->forceFill(['status' => 'inactive'])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get(route('money.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_forgotten_password_can_be_reset(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
        $this->post(route('password.email'), ['email' => 'nobody@example.test'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user) {
            $this->get(route('password.reset', ['token' => $mail->token, 'email' => $user->email]))->assertOk();
            $this->post(route('password.update'), [
                'token' => $mail->token, 'email' => $user->email,
                'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->post('/login', ['email' => $user->email, 'password' => 'brand-new-pass']);
        $this->assertAuthenticated();
    }
}
