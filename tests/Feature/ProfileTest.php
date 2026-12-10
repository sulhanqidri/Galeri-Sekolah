<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_cannot_view_profile(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_own_profile(): void
    {
        $user = $this->createActiveUser([
            'name' => 'Guru Testing',
            'email' => 'guru@example.test',
        ]);

        $user->assignRole(RoleNames::TEACHER);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Guru Testing')
            ->assertSee('guru@example.test')
            ->assertSee('Guru');
    }

    public function test_user_can_update_own_name(): void
    {
        $user = $this->createActiveUser([
            'name' => 'Nama Lama',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => $user->email,
        ]);
    }

    public function test_profile_update_cannot_change_email_or_escalate_role(): void
    {
        $user = $this->createActiveUser([
            'email' => 'siswa@example.test',
        ]);

        $user->assignRole(RoleNames::STUDENT);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Siswa Baru',
                'email' => 'attacker@example.test',
                'role' => RoleNames::SUPER_ADMIN,
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('siswa@example.test', $user->email);
        $this->assertTrue($user->hasRole(RoleNames::STUDENT));
        $this->assertFalse($user->hasRole(RoleNames::SUPER_ADMIN));
    }

    public function test_suspended_account_is_logged_out_on_next_request(): void
    {
        $user = $this->createActiveUser();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk();

        $user->forceFill(['account_status' => 'suspended'])->save();

        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_disabled_account_is_logged_out_on_next_request(): void
    {
        $user = $this->createActiveUser();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk();

        $user->forceFill(['account_status' => 'disabled'])->save();

        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_active_super_admin_keeps_gate_bypass(): void
    {
        $user = $this->createActiveUser();
        $user->assignRole(RoleNames::SUPER_ADMIN);

        $this->assertTrue(
            Gate::forUser($user)->allows('profile.update')
        );
    }

    public function test_disabled_super_admin_cannot_bypass_gate(): void
    {
        $user = $this->createActiveUser();
        $user->assignRole(RoleNames::SUPER_ADMIN);

        $user->forceFill([
            'account_status' => 'disabled',
            'activated_at' => null,
        ])->save();

        $this->assertFalse(
            Gate::forUser($user)->allows('profile.update')
        );
    }

    public function test_profile_shows_password_change_form(): void
    {
        $user = $this->createActiveUser();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Ganti password')
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_authenticated_user_can_change_own_password(): void
    {
        $user = $this->createActiveUser();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'NewSecurePass123!',
                'password_confirmation' => 'NewSecurePass123!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Password berhasil diperbarui.');

        $this->assertTrue(
            Hash::check('NewSecurePass123!', $user->fresh()->password)
        );
    }

    public function test_password_change_rejects_an_incorrect_current_password(): void
    {
        $user = $this->createActiveUser();
        $originalHash = $user->password;

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'wrong-current-password',
                'password' => 'NewSecurePass123!',
                'password_confirmation' => 'NewSecurePass123!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_password_change_requires_eight_characters_and_confirmation(): void
    {
        $user = $this->createActiveUser();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'short7!',
                'password_confirmation' => 'short7!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'NewSecurePass123!',
                'password_confirmation' => 'DifferentSecurePass123!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue(
            Hash::check('password', $user->fresh()->password)
        );
    }

    public function test_guest_cannot_change_password(): void
    {
        $this->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'NewSecurePass123!',
            'password_confirmation' => 'NewSecurePass123!',
        ])->assertRedirect(route('login'));
    }

    public function test_profile_name_is_required(): void
    {
        $user = $this->createActiveUser();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => '',
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame($user->name, $user->fresh()->name);
    }

    private function createActiveUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        $user->forceFill([
            'username' => 'profileuser'.$user->getKey(),
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        return $user->refresh();
    }
}
