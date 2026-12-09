<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Galeri Sekolah')
            ->assertSee('name="username"', false)
            ->assertDontSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->createLoginUser([
            'password' => 'Correct-Password-123!',
        ]);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'Correct-Password-123!',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = $this->createLoginUser([
            'password' => 'Correct-Password-123!',
        ]);

        $this->from('/login')
            ->post('/login', [
                'username' => $user->username,
                'password' => 'Wrong-Password-123!',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_username_login_is_case_insensitive(): void
    {
        $user = $this->createLoginUser([], 'active', 'Case.User_1');

        $this->post('/login', [
            'username' => 'CASE.USER_1',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_not_accepted_as_login_identifier(): void
    {
        $user = $this->createLoginUser([
            'password' => 'Correct-Password-123!',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Correct-Password-123!',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_non_active_accounts_cannot_login(): void
    {
        foreach (['pending', 'suspended', 'disabled'] as $status) {
            $user = $this->createLoginUser([
                'password' => 'Correct-Password-123!',
            ], $status, 'blocked'.$status);

            $this->from('/login')
                ->post('/login', [
                    'username' => $user->username,
                    'password' => 'Correct-Password-123!',
                ])
                ->assertRedirect('/login')
                ->assertSessionHasErrors('username');

            $this->assertGuest();
        }
    }

    public function test_login_limiter_defines_username_and_ip_wide_limits(): void
    {
        $request = Request::create(
            '/login',
            'POST',
            ['username' => 'Probe.User'],
            [],
            [],
            ['REMOTE_ADDR' => '192.0.2.10']
        );

        $limiter = RateLimiter::limiter('login');

        $this->assertNotNull($limiter);

        $limits = $limiter($request);

        $this->assertCount(2, $limits);
        $this->assertSame(5, $limits[0]->maxAttempts);
        $this->assertSame(300, $limits[1]->maxAttempts);
        $this->assertSame('login:probe.user|192.0.2.10', $limits[0]->key);
        $this->assertSame('login-ip:192.0.2.10', $limits[1]->key);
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
        $user = $this->createLoginUser([
            'email' => 'auth-rate-limit@example.test',
            'password' => 'Correct-Password-123!',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/login')
                ->post('/login', [
                    'username' => $user->username,
                    'password' => 'Wrong-Password-123!',
                ])
                ->assertRedirect('/login');
        }

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'Wrong-Password-123!',
        ])->assertTooManyRequests();

        $this->assertGuest();
    }

    private function createLoginUser(
        array $attributes = [],
        string $status = 'active',
        ?string $username = null
    ): User {
        $user = User::factory()->create($attributes);

        $user->forceFill([
            'username' => strtolower(
                $username ?? 'testuser'.$user->getKey()
            ),
            'account_status' => $status,
            'activated_at' => $status === 'active' ? now() : null,
        ])->save();

        return $user->refresh();
    }
}
