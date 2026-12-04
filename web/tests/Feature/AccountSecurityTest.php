<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_link(): void
    {
        Notification::fake();
        $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'mobile' => '09171112222',
            'password' => 'password123', 'password_confirmation' => 'password123', 'privacy' => '1',
        ])->assertRedirect(route('customer.home'));

        $user = User::where('email', 'ana@example.com')->first();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertNull($user->email_verified_at);
    }

    public function test_signed_link_verifies_and_tampered_link_does_not(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => null]);
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url.'x')->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user)->get($url)->assertRedirect('/');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_customer_cannot_confirm_a_booking(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => null]);
        $this->actingAs($user)->post('/book/confirm')->assertRedirect(route('verification.notice'));
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'customer']);

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('toast');
        Notification::assertSentTo($user, ResetPassword::class);

        // Unknown email gets the same answer and no mail.
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('toast');

        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'brand-new-pass'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_signs_out_existing_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['role' => 'customer']);
        \DB::table('sessions')->insert(['id' => 'old', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ]);
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
    }

    public function test_bad_reset_token_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->from('/login')->post('/reset-password', [
            'token' => 'bogus', 'email' => $user->email,
            'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ])->assertSessionHasErrors('email');
    }

    public function test_booking_confirm_is_rate_limited(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post('/book/confirm');
        }
        $this->actingAs($user)->post('/book/confirm')->assertStatus(429);
    }
}
