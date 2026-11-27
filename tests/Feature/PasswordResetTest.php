<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_recovery_form_is_available_to_guests(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee('Email address');
    }

    public function test_reset_link_is_sent_without_disclosing_if_an_email_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'employee@example.com']);
        $genericStatus = 'If an account exists for that email, a password reset link has been sent.';

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $genericStatus);

        Notification::assertSentTo($user, ResetPassword::class);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $genericStatus);

        Notification::assertCount(1);
    }

    public function test_valid_reset_token_updates_the_password_and_returns_to_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'original password']);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee('name="token" value="'.$token.'"', false);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a new secure password',
            'password_confirmation' => 'a new secure password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password has been reset. You can now sign in.');

        $this->assertTrue(Hash::check('a new secure password', $user->fresh()->password));
    }

    public function test_invalid_reset_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create(['password' => 'original password']);

        $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'a new secure password',
                'password_confirmation' => 'a new secure password',
            ])
            ->assertRedirect(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->assertSessionHasErrors([
                'email' => 'This password reset link is invalid or has expired.',
            ]);

        $this->assertTrue(Hash::check('original password', $user->fresh()->password));
    }

    public function test_password_reset_requires_a_valid_email_token_and_confirmed_eight_character_password(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.update'), [
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['token', 'email', 'password']);
    }
}
