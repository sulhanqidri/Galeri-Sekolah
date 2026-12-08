<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Galeri Sekolah')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'password' => 'Correct-Password-123!',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Correct-Password-123!',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Correct-Password-123!',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Wrong-Password-123!',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_public_registration_and_password_reset_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Synthetic User',
            'email' => 'synthetic@example.test',
            'password' => 'Testing-Password-123!',
            'password_confirmation' => 'Testing-Password-123!',
        ])->assertNotFound();

        $this->get('/forgot-password')->assertNotFound();
        $this->get('/reset-password/test-token')->assertNotFound();
    }

    public function test_two_factor_and_passkey_routes_are_disabled(): void
    {
        $this->get('/two-factor-challenge')->assertNotFound();
        $this->get('/passkeys/login')->assertNotFound();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'auth-rate-limit@example.test',
            'password' => 'Correct-Password-123!',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/login')
                ->post('/login', [
                    'email' => $user->email,
                    'password' => 'Wrong-Password-123!',
                ])
                ->assertRedirect('/login');
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Wrong-Password-123!',
        ])->assertTooManyRequests();

        $this->assertGuest();
    }
}
