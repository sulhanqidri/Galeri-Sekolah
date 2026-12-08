<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $user = User::factory()->create([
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
        $user = User::factory()->create([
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
        $user = User::factory()->create([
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

    public function test_profile_name_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => '',
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame($user->name, $user->fresh()->name);
    }
}
