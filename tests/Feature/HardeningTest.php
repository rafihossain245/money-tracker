<?php

namespace Tests\Feature;

use App\Models\Money\Account;
use App\Models\Money\Person;
use App\Models\Money\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'owner@example.test'): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'secret123']);
    }

    public function test_the_sixth_wrong_password_is_refused_even_if_correct(): void
    {
        $this->user();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'owner@example.test', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_receipt_is_stored_privately_and_shown_only_to_its_owner(): void
    {
        Storage::fake('local');
        $owner = $this->user();
        $account = Account::create(['user_id' => $owner->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

        $this->actingAs($owner)->post(route('money.transactions.store'), [
            'type' => 'lend', 'amount' => 10, 'account_id' => $account->id, 'title' => 'x', 'txn_date' => '2026-09-01',
            'person_id' => Person::create(['user_id' => $owner->id, 'name' => 'A'])->id,
            'attachment' => UploadedFile::fake()->create('bill.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $txn = Transaction::firstOrFail();
        $this->assertStringStartsWith('receipts/', $txn->attachment);
        Storage::disk('local')->assertExists($txn->attachment);

        $url = route('money.transactions.attachment', $txn);
        $this->get($url)->assertOk();
        $this->actingAs($this->user('other@example.test'))->get($url)->assertNotFound();
        auth()->logout();
        $this->get($url)->assertRedirect();
    }

    public function test_the_install_files_are_public(): void
    {
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');
        $this->get('/sw.js')->assertOk()->assertSee('mt-offline-v2', false);
        $this->get('/offline')->assertOk();
        $this->get('/logo.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->get('/app-icon/192')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    /** A browser fetches sw.js between a form post and the page that follows it. */
    public function test_the_install_files_leave_an_error_message_alone(): void
    {
        $this->from('/login')->post('/login', ['email' => 'nobody@example.test', 'password' => 'wrong'])->assertRedirect('/login');

        foreach (['/sw.js', '/manifest.webmanifest', '/offline', '/logo.svg', '/app-icon/192'] as $file) {
            $this->get($file)->assertOk();
        }

        $this->get('/login')->assertSee('Those details do not match our records.')->assertSee('nobody@example.test');
    }

    public function test_the_profile_changes_name_phone_and_address_only(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put(route('money.profile.update'), [
            'name' => 'Real Name', 'phone' => '017', 'address' => 'Dhaka', 'email' => 'changed@example.test',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Real Name', $user->fresh()->name);
        $this->assertSame('owner@example.test', $user->fresh()->email);
    }
}
