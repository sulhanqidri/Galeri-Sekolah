<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_authorization_checks_do_not_throw_a_type_error(): void
    {
        $this->assertFalse(Gate::allows(PermissionNames::MEDIA_UPLOAD));
    }

    public function test_student_gets_only_contribution_permissions(): void
    {
        $student = User::factory()->create();
        $student->assignRole(RoleNames::STUDENT);

        $this->assertTrue($student->can(PermissionNames::MEDIA_UPLOAD));
        $this->assertTrue($student->can(PermissionNames::MEDIA_VIEW_OWN_CONTRIBUTIONS));

        $this->assertFalse($student->can(PermissionNames::USERS_CREATE));
        $this->assertFalse($student->can(PermissionNames::MEDIA_APPROVE));
        $this->assertFalse($student->can(PermissionNames::MEDIA_PUBLISH));
    }

    public function test_teacher_gets_assigned_event_and_contribution_permissions(): void
    {
        $teacher = User::factory()->create();
        $teacher->assignRole(RoleNames::TEACHER);

        $this->assertTrue($teacher->can(PermissionNames::EVENTS_MANAGE_ASSIGNED));
        $this->assertTrue($teacher->can(PermissionNames::ALBUMS_MANAGE_ASSIGNED));
        $this->assertTrue($teacher->can(PermissionNames::MEDIA_UPLOAD));

        $this->assertFalse($teacher->can(PermissionNames::MEDIA_APPROVE));
        $this->assertFalse($teacher->can(PermissionNames::MEDIA_PUBLISH));
        $this->assertFalse($teacher->can(PermissionNames::ROLES_ASSIGN));
    }

    public function test_documentation_editor_can_moderate_but_cannot_manage_users(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole(RoleNames::DOCUMENTATION_EDITOR);

        $this->assertTrue($editor->can(PermissionNames::MEDIA_REVIEW));
        $this->assertTrue($editor->can(PermissionNames::MEDIA_APPROVE));
        $this->assertTrue($editor->can(PermissionNames::MEDIA_REJECT));
        $this->assertTrue($editor->can(PermissionNames::MEDIA_PUBLISH));

        $this->assertFalse($editor->can(PermissionNames::USERS_CREATE));
        $this->assertFalse($editor->can(PermissionNames::ROLES_ASSIGN));
        $this->assertFalse($editor->can(PermissionNames::STORAGE_QUOTA_MANAGE));
    }

    public function test_user_can_hold_multiple_explicitly_assigned_roles(): void
    {
        $user = User::factory()->create();

        $user->assignRole([
            RoleNames::TEACHER,
            RoleNames::DOCUMENTATION_EDITOR,
        ]);

        $this->assertTrue($user->hasRole(RoleNames::TEACHER));
        $this->assertTrue($user->hasRole(RoleNames::DOCUMENTATION_EDITOR));
        $this->assertTrue($user->can(PermissionNames::EVENTS_MANAGE_ASSIGNED));
        $this->assertTrue($user->can(PermissionNames::MEDIA_APPROVE));
    }

    public function test_super_admin_passes_registered_application_permissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleNames::SUPER_ADMIN);

        foreach (PermissionNames::ALL as $permission) {
            $this->assertTrue(Gate::forUser($admin)->allows($permission));
        }
    }

    public function test_user_without_a_role_is_denied_application_permissions(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->can(PermissionNames::MEDIA_UPLOAD));
        $this->assertFalse($user->can(PermissionNames::USERS_VIEW));
    }

    public function test_only_super_admin_can_verify_school_identity(): void
    {
        $permission = PermissionNames::USERS_VERIFY_SCHOOL_IDENTITY;

        $this->assertTrue(
            Role::findByName(RoleNames::SUPER_ADMIN, 'web')
                ->hasPermissionTo($permission)
        );

        foreach ([
            RoleNames::TEACHER,
            RoleNames::STUDENT,
            RoleNames::DOCUMENTATION_EDITOR,
        ] as $roleName) {
            $this->assertFalse(
                Role::findByName($roleName, 'web')
                    ->hasPermissionTo($permission)
            );
        }
    }

    public function test_role_permission_seeder_is_idempotent(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertDatabaseCount('roles', count(RoleNames::ALL));
        $this->assertDatabaseCount('permissions', count(PermissionNames::ALL));

        $this->seed(RolePermissionSeeder::class);

        $this->assertDatabaseCount('roles', count(RoleNames::ALL));
        $this->assertDatabaseCount('permissions', count(PermissionNames::ALL));

        $this->assertSame(
            count(PermissionNames::ALL),
            Role::findByName(RoleNames::SUPER_ADMIN, 'web')->permissions()->count()
        );
    }

    public function test_default_database_seeder_does_not_create_a_synthetic_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseMissing('users', [
            'email' => 'test@example.com',
        ]);
    }
}
