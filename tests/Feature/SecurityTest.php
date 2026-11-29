<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123']);
    }

    private function signIn(array $extra = [], string $ip = '10.0.0.1', string $password = 'secret123')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/admin/login', ['email' => 'owner@example.test', 'password' => $password] + $extra);
    }

    private function turnstileOn(): void
    {
        config(['services.turnstile.key' => 'site', 'services.turnstile.secret' => 'secret']);
    }

    public function test_pages_carry_the_security_headers(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_guessing_one_account_from_many_addresses_is_stopped(): void
    {
        $this->user();

        foreach (range(1, 30) as $i) {
            $this->signIn(ip: "10.0.1.{$i}", password: 'wrong');
        }

        // Even the right password, from a new address, now has to wait.
        $this->signIn(ip: '10.0.2.1')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_one_address_cannot_try_many_emails(): void
    {
        foreach (range(1, 20) as $i) {
            $this->post('/login', ['email' => "n{$i}@example.test", 'password' => 'x']);
        }

        $this->post('/login', ['email' => 'n21@example.test', 'password' => 'x'])->assertStatus(429);
    }

    public function test_turnstile_is_off_without_keys(): void
    {
        Http::fake();
        $this->user();

        $this->get('/login')->assertDontSee('cf-turnstile');
        $this->signIn()->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        Http::assertNothingSent();
    }

    public function test_with_turnstile_on_only_a_confirmed_token_gets_in(): void
    {
        $this->turnstileOn();
        Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push([], 500)->push(['success' => true])]);
        $this->user();

        $this->get('/login')->assertSee('cf-turnstile');
        $this->signIn()->assertSessionHasErrors('email');
        $this->signIn(['cf-turnstile-response' => 'bad'])->assertSessionHasErrors('email');
        $this->signIn(['cf-turnstile-response' => 'cloudflare-down'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->signIn(['cf-turnstile-response' => 'good']);
        $this->assertAuthenticated();
        // The empty token never reached Cloudflare.
        Http::assertSentCount(3);
    }

    public function test_turnstile_also_guards_sign_up_and_password_reset(): void
    {
        $this->turnstileOn();
        config(['billing.registration_open' => true]);
        Http::fake();

        $this->post('/register', ['name' => 'a', 'email' => 'a@example.test', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->post(route('password.email'), ['email' => 'a@example.test'])->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_only_a_trusted_proxy_may_name_the_visitor(): void
    {
        $this->app['router']->get('/_ip', fn () => request()->ip());
        $call = fn (string $proxy) => $this->withServerVariables(['REMOTE_ADDR' => $proxy])
            ->get('/_ip', ['X-Forwarded-For' => '203.0.113.9'])->getContent();

        config(['trustedproxy.proxies' => null]);
        $this->assertSame('173.245.48.5', $call('173.245.48.5'));

        config(['trustedproxy.proxies' => ['173.245.48.0/20']]);
        $this->assertSame('203.0.113.9', $call('173.245.48.5'));
        $this->assertSame('198.51.100.1', $call('198.51.100.1'));
    }

    public function test_changing_the_password_signs_other_devices_out(): void
    {
        $user = $this->user();
        $user->forceFill(['remember_token' => 'old-token'])->save();

        $this->actingAs($user)->postJson('/change-password', [
            'current_password' => 'secret123', 'new_password' => 'short12', 'new_password_confirmation' => 'short12',
        ])->assertJson(['success' => false]);

        $this->postJson('/change-password', [
            'current_password' => 'secret123', 'new_password' => 'a-better-one', 'new_password_confirmation' => 'a-better-one',
        ])->assertJson(['success' => true]);

        $this->assertTrue(Hash::check('a-better-one', $user->fresh()->password));
        $this->assertNotSame('old-token', $user->fresh()->remember_token);

        config(['session.driver' => 'database']);
        foreach (['here' => $user->id, 'elsewhere' => $user->id, 'someone-else' => $user->id + 1] as $id => $owner) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $owner, 'payload' => '', 'last_activity' => time()]);
        }
        $user->forgetOtherSessions('here');

        $this->assertEqualsCanonicalizing(['here', 'someone-else'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_seeding_again_never_resets_a_password(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('is_super_admin', true)->sole();
        $admin->update(['password' => 'chosen-by-the-owner']);

        $this->seed(UserSeeder::class);

        $this->assertTrue(Hash::check('chosen-by-the-owner', $admin->fresh()->password));
        $this->assertSame(1, User::count());
    }
}
