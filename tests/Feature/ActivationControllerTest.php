<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ActivationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_activation_form(): void
    {
        $this->get(route('activation.create'))
            ->assertOk()
            ->assertSee('Aktivasi Akun')
            ->assertSee('name="token"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_valid_activation_works_through_http(): void
    {
        $user = $this->pendingUser();
        $token = app(AccountActivationService::class)->issue($user);

        $this->post(route('activation.store'), [
            'token' => $token,
            'username' => 'http.user01',
            'password' => 'Strong-Password-123!',
            'password_confirmation' => 'Strong-Password-123!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertSame('http.user01', $user->username);
        $this->assertSame('pending', $user->account_status);
        $this->assertNotNull($user->activated_at);
        $this->assertGuest();

        $usedAt = DB::table('account_activation_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->value('used_at');

        $this->assertNotNull($usedAt);
    }

    public function test_invalid_token_is_rejected_and_not_flashed_to_session(): void
    {
        $this->from(route('activation.create'))
            ->post(route('activation.store'), [
                'token' => str_repeat('a', 64),
                'username' => 'invalid.user01',
                'password' => 'Strong-Password-123!',
                'password_confirmation' => 'Strong-Password-123!',
            ])
            ->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('token');

        $this->assertFalse(session()->has('_old_input.token'));
    }

    public function test_reserved_username_is_rejected_without_consuming_token(): void
    {
        $user = $this->pendingUser();
        $token = app(AccountActivationService::class)->issue($user);

        $this->from(route('activation.create'))
            ->post(route('activation.store'), [
                'token' => $token,
                'username' => 'admin',
                'password' => 'Strong-Password-123!',
                'password_confirmation' => 'Strong-Password-123!',
            ])
            ->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('username');

        $this->assertNull($user->fresh()->username);

        $usedAt = DB::table('account_activation_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->value('used_at');

        $this->assertNull($usedAt);
    }

    public function test_password_confirmation_is_required(): void
    {
        $user = $this->pendingUser();
        $token = app(AccountActivationService::class)->issue($user);

        $this->from(route('activation.create'))
            ->post(route('activation.store'), [
                'token' => $token,
                'username' => 'confirm.user01',
                'password' => 'Strong-Password-123!',
                'password_confirmation' => 'Different-Password-123!',
            ])
            ->assertRedirect(route('activation.create'))
            ->assertSessionHasErrors('password');

        $this->assertNull($user->fresh()->username);
    }

    public function test_activation_limiter_has_token_and_ip_limits(): void
    {
        $request = Request::create(
            '/activate',
            'POST',
            ['token' => str_repeat('a', 64)],
            [],
            [],
            ['REMOTE_ADDR' => '192.0.2.20']
        );

        $limiter = RateLimiter::limiter('activation');

        $this->assertNotNull($limiter);

        $limits = $limiter($request);

        $this->assertCount(2, $limits);
        $this->assertSame(30, $limits[0]->maxAttempts);
        $this->assertSame(5, $limits[1]->maxAttempts);
        $this->assertSame('activation-ip:192.0.2.20', $limits[0]->key);
        $this->assertSame(
            'activation-token:'.hash('sha256', str_repeat('a', 64)).'|192.0.2.20',
            $limits[1]->key
        );
    }

    private function pendingUser(): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'username' => null,
            'account_status' => 'pending',
            'activated_at' => null,
        ])->save();

        return $user->refresh();
    }
}
