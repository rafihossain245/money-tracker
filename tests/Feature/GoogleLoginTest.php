<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** "Continue with Google": who gets in, who gets an account, and who is asked for a password first. */
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'the-client',
            'services.google.client_secret' => 'the-secret',
            'billing.registration_open' => true,
            'billing.trial_days' => 14,
        ]);
    }

    /** @param  array<string, mixed>  $force */
    private function customer(array $force = []): User
    {
        $user = User::create(['name' => 'Arif', 'email' => 'arif@example.test', 'password' => 'secret123']);
        $user->forceFill($force)->save();

        return $user;
    }

    /** Arrives back from Google as this person. */
    private function backFromGoogle(array $claims = [])
    {
        $claims += ['sub' => 'google-1', 'name' => 'আরিফ', 'email' => 'arif@example.test', 'email_verified' => true];

        Socialite::fake('google', (new GoogleUser)->setRaw($claims)->map([
            'id' => $claims['sub'], 'name' => $claims['name'], 'email' => $claims['email'],
        ]));

        return $this->get(route('google.callback'));
    }

    private function signIn(string $password = 'secret123', string $email = 'arif@example.test')
    {
        return $this->post('/login', ['email' => $email, 'password' => $password]);
    }

    public function test_without_both_keys_there_is_no_button_and_no_route(): void
    {
        config(['services.google.client_secret' => null]);

        $this->get('/login')->assertOk()->assertDontSee('Continue with Google');
        $this->get('/register')->assertOk()->assertDontSee('Continue with Google');
        $this->get(route('google.redirect'))->assertNotFound();
        $this->get(route('google.callback'))->assertNotFound();
    }

    public function test_customers_see_the_button_and_admins_do_not(): void
    {
        $this->get('/login')->assertSee('Continue with Google')->assertSee(route('google.redirect'));
        $this->get('/register')->assertSee('Continue with Google');
        $this->get('/admin/login')->assertDontSee('Continue with Google');
    }

    public function test_the_button_leads_to_google_and_back_to_this_address(): void
    {
        $location = $this->get(route('google.redirect'))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertSame('the-client', $query['client_id']);
        $this->assertSame(route('google.callback'), $query['redirect_uri']);
        $this->assertSame('openid profile email', $query['scope']);
        $this->assertNotEmpty($query['state']);
    }

    public function test_a_new_person_gets_an_account_with_a_trial_and_a_starter_ledger(): void
    {
        $this->backFromGoogle()->assertRedirect(route('money.dashboard'));

        $user = User::where('email', 'arif@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-1', $user->google_id);
        $this->assertSame('আরিফ', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->has_password);
        $this->assertFalse($user->is_super_admin);
        $this->assertTrue($user->trial_ends_at->isSameDay(now()->addDays(14)));
        $this->assertNull($user->subscription_ends_at);
        $this->assertSame(5, Account::owned($user->id)->count());
    }

    public function test_the_same_google_account_comes_back_to_the_same_ledger_even_with_a_new_email(): void
    {
        $user = $this->customer(['google_id' => 'google-1']);

        $this->backFromGoogle(['email' => 'renamed@example.test'])->assertRedirect(route('money.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
        $this->assertSame('arif@example.test', $user->fresh()->email);
    }

    public function test_signing_in_sends_you_on_to_where_you_were_headed(): void
    {
        $this->customer(['google_id' => 'google-1']);

        $this->get('/people')->assertRedirect(route('login'));
        $this->backFromGoogle()->assertRedirect('/people');
    }

    public function test_while_sign_up_is_closed_only_people_with_an_account_get_in(): void
    {
        config(['billing.registration_open' => false]);

        $this->backFromGoogle()->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertSame(0, User::count());

        $user = $this->customer(['google_id' => 'google-1']);
        $this->backFromGoogle()->assertRedirect(route('money.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_and_the_form_share_one_limit_on_new_accounts(): void
    {
        foreach (range(1, 4) as $i) {
            $this->backFromGoogle(['sub' => "google-{$i}", 'email' => "n{$i}@example.test"])->assertRedirect(route('money.dashboard'));
            auth()->logout();
        }

        $this->post('/register', ['name' => 'Five', 'email' => 'n5@example.test', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertSessionHasNoErrors();
        auth()->logout();

        $this->backFromGoogle(['sub' => 'google-6', 'email' => 'n6@example.test'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(5, User::count());
    }

    public function test_an_account_with_a_proven_email_is_linked_and_keeps_its_password(): void
    {
        $user = $this->customer(['email_verified_at' => now()]);

        $this->backFromGoogle(['email' => 'Arif@Example.test'])->assertRedirect(route('money.dashboard'));

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertSame('google-1', $user->google_id);
        $this->assertTrue($user->has_password);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertSame(1, User::count());
    }

    /** Someone may have registered this address before its owner ever came here. */
    public function test_an_account_with_an_unproven_email_is_not_linked_without_its_password(): void
    {
        $user = $this->customer();

        $this->backFromGoogle()->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);

        // The form says what is needed and already has the address.
        $this->get('/login')->assertSee('Password একবার দিন')->assertSee('value="arif@example.test"', false);

        // A wrong password changes nothing, and neither does asking Google again.
        $this->signIn('wrong')->assertSessionHasErrors('email');
        $this->backFromGoogle()->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);

        $this->signIn()->assertRedirect(route('money.dashboard'))->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertSame('google-1', $user->google_id);
        $this->assertNotNull($user->email_verified_at);

        // From now on Google is enough.
        $this->post('/logout');
        $this->backFromGoogle()->assertRedirect(route('money.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_waiting_link_is_dropped_when_someone_else_signs_in(): void
    {
        $arif = $this->customer();
        $sumi = User::create(['name' => 'Sumi', 'email' => 'sumi@example.test', 'password' => 'secret123']);

        $this->backFromGoogle();
        $this->signIn(email: 'sumi@example.test')->assertRedirect(route('money.dashboard'))->assertSessionMissing('google_link');

        $this->assertAuthenticatedAs($sumi);
        $this->assertNull($sumi->fresh()->google_id);
        $this->assertNull($arif->fresh()->google_id);
    }

    public function test_resetting_the_password_proves_the_email_so_google_then_links_by_itself(): void
    {
        Notification::fake();
        $user = $this->customer(['has_password' => false]);

        $this->post(route('password.email'), ['email' => $user->email]);
        $token = '';
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->has_password);

        $this->backFromGoogle()->assertRedirect(route('money.dashboard'));
        $this->assertSame('google-1', $user->fresh()->google_id);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function refusedAccounts(): array
    {
        return [
            'turned off' => [['google_id' => 'google-1', 'status' => 'inactive']],
            'deleted' => [['google_id' => 'google-1', 'deleted_at' => '2026-01-01']],
            'deleted, never linked' => [['email_verified_at' => '2026-01-01', 'deleted_at' => '2026-01-01']],
            'tied to another google account' => [['google_id' => 'google-2', 'email_verified_at' => '2026-01-01']],
            'super admin' => [['is_super_admin' => true, 'email_verified_at' => '2026-01-01']],
            'super admin, somehow linked' => [['is_super_admin' => true, 'google_id' => 'google-1']],
        ];
    }

    #[DataProvider('refusedAccounts')]
    public function test_an_account_google_may_not_open_stays_shut(array $state): void
    {
        $user = $this->customer($state);

        $this->backFromGoogle()->assertRedirect(route('login'))->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertSame($state['google_id'] ?? null, User::withTrashed()->find($user->id)->google_id);
        $this->assertSame(1, User::withTrashed()->count());
    }

    public function test_the_admin_role_is_refused_too(): void
    {
        $user = $this->customer(['email_verified_at' => now()]);
        $user->assignRole(Role::firstOrCreate(['name' => 'admin']));

        $this->backFromGoogle()->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    /** MySQL treats é and e as the same letter; two addresses are not the same person. */
    public function test_a_look_alike_address_does_not_open_someone_elses_account(): void
    {
        $user = $this->customer(['email_verified_at' => now()]);

        $this->backFromGoogle(['email' => 'árif@example.test'])->assertRedirect(route('login'))->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_an_email_google_has_not_verified_is_refused(): void
    {
        $user = $this->customer(['email_verified_at' => now()]);

        $this->backFromGoogle(['email_verified' => false])->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_a_cancelled_repeated_or_failed_trip_ends_at_the_login_screen(): void
    {
        Exceptions::fake();

        // Cancelled on Google's side.
        $this->get(route('google.callback', ['error' => 'access_denied']))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        // A link that did not start in this browser.
        $this->get(route('google.callback', ['code' => 'x', 'state' => 'not-ours']))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        Exceptions::assertNothingReported();

        Socialite::fake('google', fn () => throw new RuntimeException('Google is down'));
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        Exceptions::assertReported(RuntimeException::class);

        $this->assertGuest();
        $this->assertSame(0, User::count());
        $this->get('/login')->assertSee('আবার চেষ্টা করুন');
    }

    public function test_someone_without_a_password_is_told_so_instead_of_asked_for_it(): void
    {
        $google = $this->customer(['google_id' => 'google-1', 'has_password' => false])->fresh();
        $this->actingAs($google)->get(route('money.profile.edit'))
            ->assertOk()
            ->assertSee('যুক্ত আছে')
            ->assertSee('Password নেই')
            ->assertSee('Forgot password?')
            ->assertDontSee('name="current_password"', false);

        $ordinary = User::create(['name' => 'Sumi', 'email' => 'sumi@example.test', 'password' => 'secret123'])->fresh();
        $this->actingAs($ordinary)->get(route('money.profile.edit'))
            ->assertSee('যুক্ত নেই')
            ->assertSee('name="current_password"', false);
    }

    public function test_no_form_can_claim_a_google_account(): void
    {
        $claims = ['google_id' => 'google-9', 'has_password' => 0, 'email_verified_at' => '2020-01-01'];

        $this->post('/register', $claims + ['name' => 'Arif', 'email' => 'arif@example.test', 'password' => 'secret123', 'password_confirmation' => 'secret123']);
        $this->put(route('money.profile.update'), $claims + ['name' => 'Arif'])->assertSessionHasNoErrors();

        $user = User::where('email', 'arif@example.test')->firstOrFail();
        $this->assertNull($user->google_id);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->has_password);
    }
}
