<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'secret123',
        ]);
    }

    public function test_the_login_screen_loads(): void
    {
        $this->get('/login')->assertOk()->assertSee('Admin Login', false);
        $this->get('/admin/login')->assertOk();
    }

    public function test_correct_details_sign_you_in_and_land_on_the_dashboard(): void
    {
        $user = $this->owner();

        $this->post('/admin/login', [
            'email' => 'owner@example.test',
            'password' => 'secret123',
        ])->assertRedirect(route('money.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_alternate_login_url_works_too(): void
    {
        $this->owner();

        $this->post('/login', [
            'email' => 'owner@example.test',
            'password' => 'secret123',
        ])->assertRedirect(route('money.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $this->owner();

        $this->post('/admin/login', [
            'email' => 'owner@example.test',
            'password' => 'wrong',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_signing_in_sends_you_on_to_where_you_were_headed(): void
    {
        $this->owner();

        // Guest hits a deep link, gets bounced to login, then lands back there.
        $this->get('/people')->assertRedirect(route('admin.login'));

        $this->post('/admin/login', [
            'email' => 'owner@example.test',
            'password' => 'secret123',
        ])->assertRedirect('/people');
    }

    public function test_an_already_signed_in_person_visiting_login_goes_to_the_dashboard(): void
    {
        $this->actingAs($this->owner())
            ->get('/login')
            ->assertRedirect(route('money.dashboard'));
    }

    public function test_logging_out_ends_the_session(): void
    {
        $this->actingAs($this->owner())
            ->post('/logout')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_the_password_can_be_changed(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->post('/change-password', [
            'current_password' => 'secret123',
            'new_password' => 'brandnew456',
            'new_password_confirmation' => 'brandnew456',
        ])->assertOk()->assertJson(['success' => true]);

        Auth::logout();

        $this->assertTrue(Auth::attempt([
            'email' => 'owner@example.test',
            'password' => 'brandnew456',
        ]), 'The new password should work after the change.');
    }

    public function test_the_wrong_current_password_is_refused(): void
    {
        $this->actingAs($this->owner())->post('/change-password', [
            'current_password' => 'nope',
            'new_password' => 'brandnew456',
            'new_password_confirmation' => 'brandnew456',
        ])->assertOk()->assertJson(['success' => false]);
    }
}
