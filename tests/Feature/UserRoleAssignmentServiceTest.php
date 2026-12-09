<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserRoleAssignmentService;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserRoleAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_verified_identity_grant_creates_one_role_event(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();
        $this->recordDecision($subject, $actor, 'teacher', 'verified');

        $changed = app(UserRoleAssignmentService::class)
            ->grantForVerifiedIdentity($subject, $actor, 'teacher');

        $subject->refresh();

        $this->assertTrue($changed);
        $this->assertTrue($subject->hasRole(RoleNames::TEACHER));

        $this->assertDatabaseHas('user_role_assignment_events', [
            'user_id' => $subject->id,
            'event_type' => 'granted',
            'actor_user_id' => $actor->id,
            'reason_code' => 'school_identity_verified',
        ]);
    }

    public function test_role_cannot_be_granted_without_verified_identity_decision(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();

        $this->expectException(ValidationException::class);

        try {
            app(UserRoleAssignmentService::class)
                ->grantForVerifiedIdentity($subject, $actor, 'teacher');
        } finally {
            $this->assertDatabaseCount('user_role_assignment_events', 0);
        }
    }

    public function test_repeated_role_grant_does_not_create_duplicate_events(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();
        $this->recordDecision($subject, $actor, 'teacher', 'verified');

        $service = app(UserRoleAssignmentService::class);

        $first = $service->grantForVerifiedIdentity(
            $subject,
            $actor,
            'teacher'
        );

        $second = $service->grantForVerifiedIdentity(
            $subject,
            $actor,
            'teacher'
        );

        $this->assertTrue($first);
        $this->assertFalse($second);
        $this->assertDatabaseCount('user_role_assignment_events', 1);
    }

    public function test_pending_or_rejected_reverification_does_not_cancel_verified_grant(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();

        $this->recordDecision($subject, $actor, 'teacher', 'verified');
        $this->recordDecision($subject, $actor, 'teacher', 'pending');
        $this->recordDecision($subject, $actor, 'teacher', 'rejected');

        $changed = app(UserRoleAssignmentService::class)
            ->grantForVerifiedIdentity($subject, $actor, 'teacher');

        $this->assertTrue($changed);
        $this->assertTrue($subject->fresh()->hasRole(RoleNames::TEACHER));
    }

    public function test_revoking_teacher_preserves_other_independent_roles(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();

        $this->recordDecision($subject, $actor, 'teacher', 'verified');

        $service = app(UserRoleAssignmentService::class);
        $service->grantForVerifiedIdentity($subject, $actor, 'teacher');

        $subject->assignRole([
            RoleNames::STUDENT,
            RoleNames::DOCUMENTATION_EDITOR,
        ]);

        $this->recordDecision($subject, $actor, 'teacher', 'revoked');

        $changed = $service->revokeForRevokedIdentity(
            $subject,
            $actor,
            'teacher'
        );

        $subject->refresh();

        $this->assertTrue($changed);
        $this->assertFalse($subject->hasRole(RoleNames::TEACHER));
        $this->assertTrue($subject->hasRole(RoleNames::STUDENT));
        $this->assertTrue(
            $subject->hasRole(RoleNames::DOCUMENTATION_EDITOR)
        );

        $this->assertDatabaseCount('user_role_assignment_events', 2);
        $this->assertDatabaseHas('user_role_assignment_events', [
            'user_id' => $subject->id,
            'event_type' => 'revoked',
            'actor_user_id' => $actor->id,
        ]);
    }

    public function test_repeated_role_revocation_does_not_create_duplicate_events(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();
        $this->recordDecision($subject, $actor, 'teacher', 'verified');

        $service = app(UserRoleAssignmentService::class);
        $service->grantForVerifiedIdentity($subject, $actor, 'teacher');

        $this->recordDecision($subject, $actor, 'teacher', 'revoked');

        $first = $service->revokeForRevokedIdentity(
            $subject,
            $actor,
            'teacher'
        );

        $second = $service->revokeForRevokedIdentity(
            $subject,
            $actor,
            'teacher'
        );

        $this->assertTrue($first);
        $this->assertFalse($second);
        $this->assertDatabaseCount('user_role_assignment_events', 2);
    }

    public function test_non_privileged_actor_cannot_assign_identity_role(): void
    {
        $actor = $this->pendingUser();

        $actor->forceFill([
            'account_status' => 'active',
            'username' => 'ordinaryactor01',
            'activated_at' => now(),
        ])->save();

        $actor->assignRole(RoleNames::TEACHER);

        $subject = $this->pendingUser();
        $this->recordDecision($subject, $actor, 'teacher', 'verified');

        $this->expectException(AuthorizationException::class);

        app(UserRoleAssignmentService::class)
            ->grantForVerifiedIdentity($subject, $actor, 'teacher');
    }

    public function test_reviewer_cannot_change_own_identity_role(): void
    {
        $actor = $this->superAdmin();
        $this->recordDecision($actor, $actor, 'teacher', 'verified');

        $this->expectException(AuthorizationException::class);

        app(UserRoleAssignmentService::class)
            ->grantForVerifiedIdentity($actor, $actor, 'teacher');
    }

    public function test_inactive_super_admin_cannot_assign_identity_role(): void
    {
        $actor = $this->superAdmin();

        $actor->forceFill([
            'account_status' => 'disabled',
        ])->save();

        $subject = $this->pendingUser();
        $this->recordDecision($subject, $actor, 'teacher', 'verified');

        $this->expectException(AuthorizationException::class);

        app(UserRoleAssignmentService::class)
            ->grantForVerifiedIdentity($subject, $actor, 'teacher');
    }

    public function test_invalid_identity_type_is_rejected(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();

        $this->expectException(\InvalidArgumentException::class);

        app(UserRoleAssignmentService::class)
            ->grantForVerifiedIdentity($subject, $actor, 'administrator');
    }

    private function recordDecision(
        User $subject,
        User $reviewer,
        string $identityType,
        string $status
    ): void {
        DB::table('school_identity_verifications')->insert([
            'user_id' => $subject->id,
            'identity_type' => $identityType,
            'status' => $status,
            'verification_method' => 'school_register',
            'submitted_by_user_id' => $reviewer->id,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'created_at' => now(),
        ]);
    }

    private function superAdmin(): User
    {
        $user = $this->pendingUser();

        $user->forceFill([
            'account_status' => 'active',
            'username' => 'superadmin'.$user->id,
            'activated_at' => now(),
        ])->save();

        $user->assignRole(RoleNames::SUPER_ADMIN);

        return $user->fresh();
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
