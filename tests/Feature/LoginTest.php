<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to your workspace')
            ->assertSee('Email address')
            ->assertSee('Password')
            ->assertSee('Forgot password?')
            ->assertSee('Show')
            ->assertDontSee('Remember me')
            ->assertDontSee('name="remember"', false);
    }

    public function test_invalid_credentials_do_not_authenticate_a_user(): void
    {
        User::factory()->create([
            'email' => 'manager@example.com',
            'password' => Hash::make('correct horse battery staple'),
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'manager@example.com',
                'password' => 'incorrect password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_valid_credentials_authenticate_the_user(): void
    {
        $user = User::factory()->create([
            'email' => 'manager@example.com',
            'password' => Hash::make('correct horse battery staple'),
            'role' => 'staff',
        ]);

        $this->post(route('login.store'), [
            'email' => 'manager@example.com',
            'password' => 'correct horse battery staple',
            'remember' => '1',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertCookie(Auth::guard()->getRecallerName());

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        $this->actingAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
