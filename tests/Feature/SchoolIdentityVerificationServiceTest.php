<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountActivationService;
use App\Services\SchoolIdentityVerificationService;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SchoolIdentityVerificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_administrator_can_submit_school_identity(): void
    {
        $actor = $this->superAdmin();
        $subject = $this->pendingUser();

        $id = app(SchoolIdentityVerificationService::class)->submit(
            $subject,
            $actor,
            'teacher',
            'school_register'
        );

        $this->assertDatabaseHas('school_identity_verifications', [
            'id' => $id,
            'user_id' => $subject->id,
            'identity_type' => 'teacher',
            'status' => 'pending',
            'submitted_by_user_id' => $actor->id,
            'reviewed_by_user_id' => null,
        ]);

        $this->assertSame('pending', $subject->fresh()->account_status);
    }

    public function test_verification_before_activation_activates_account_after_credentials_are_set(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();
        $service = app(SchoolIdentityVerificationService::class);

        $service->submit($subject, $reviewer, 'teacher', 'school_register');

        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'verified',
            'school_register'
        );

        $subject->refresh();

        $this->assertSame('pending', $subject->account_status);
        $this->assertNull($subject->activated_at);
        $this->assertTrue($subject->hasRole(RoleNames::TEACHER));

        $token = app(AccountActivationService::class)->issue($subject);

        $activated = app(AccountActivationService::class)->activate(
            $token,
            'teacher.first01',
            'Strong-Password-123!'
        );

        $this->assertSame('active', $activated->account_status);
        $this->assertTrue($activated->hasRole(RoleNames::TEACHER));

        $this->assertDatabaseHas('account_status_events', [
            'user_id' => $subject->id,
            'old_status' => 'pending',
            'new_status' => 'active',
            'reason_code' => 'user_activation_after_identity_verified',
            'actor_user_id' => null,
        ]);
    }

    public function test_activation_before_verification_activates_account_after_approval(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();

        $token = app(AccountActivationService::class)->issue($subject);

        $activated = app(AccountActivationService::class)->activate(
            $token,
            'teacher.second01',
            'Strong-Password-123!'
        );

        $this->assertSame('pending', $activated->account_status);

        $service = app(SchoolIdentityVerificationService::class);

        $service->submit($activated, $reviewer, 'teacher', 'school_register');

        $service->review(
            $activated,
            $reviewer,
            'teacher',
            'verified',
            'school_register'
        );

        $this->assertSame('active', $activated->fresh()->account_status);

        $this->assertDatabaseHas('account_status_events', [
            'user_id' => $subject->id,
            'old_status' => 'pending',
            'new_status' => 'active',
            'reason_code' => 'school_identity_verified',
            'actor_user_id' => $reviewer->id,
        ]);
    }

    public function test_rejected_identity_does_not_grant_role_or_activate_account(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();

        $service = app(SchoolIdentityVerificationService::class);

        $service->submit($subject, $reviewer, 'student', 'school_register');

        $service->review(
            $subject,
            $reviewer,
            'student',
            'rejected',
            'school_register'
        );

        $subject->refresh();

        $this->assertSame('pending', $subject->account_status);
        $this->assertFalse($subject->hasRole(RoleNames::STUDENT));
        $this->assertDatabaseCount('user_role_assignment_events', 0);
        $this->assertDatabaseCount('account_status_events', 0);

        $this->assertDatabaseHas('school_identity_verifications', [
            'user_id' => $subject->id,
            'identity_type' => 'student',
            'status' => 'rejected',
            'reviewed_by_user_id' => $reviewer->id,
        ]);
    }

    public function test_rejected_reverification_preserves_previous_verified_role(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();
        $this->activateCredentials($subject, 'teacher.third01');

        $service = app(SchoolIdentityVerificationService::class);

        $service->submit($subject, $reviewer, 'teacher', 'school_register');
        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'verified',
            'school_register'
        );

        $service->submit($subject, $reviewer, 'teacher', 'school_register');
        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'rejected',
            'school_register'
        );

        $subject->refresh();

        $this->assertSame('active', $subject->account_status);
        $this->assertTrue($subject->hasRole(RoleNames::TEACHER));
        $this->assertDatabaseCount('user_role_assignment_events', 1);
    }

    public function test_revoking_teacher_preserves_independently_verified_student_role(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();
        $this->activateCredentials($subject, 'both.identities01');

        $service = app(SchoolIdentityVerificationService::class);

        foreach (['teacher', 'student'] as $identityType) {
            $service->submit(
                $subject,
                $reviewer,
                $identityType,
                'school_register'
            );

            $service->review(
                $subject,
                $reviewer,
                $identityType,
                'verified',
                'school_register'
            );
        }

        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'revoked',
            'school_register'
        );

        $subject->refresh();

        $this->assertSame('active', $subject->account_status);
        $this->assertFalse($subject->hasRole(RoleNames::TEACHER));
        $this->assertTrue($subject->hasRole(RoleNames::STUDENT));
        $this->assertDatabaseCount('user_role_assignment_events', 3);
    }

    public function test_revoking_last_role_suspends_account_and_records_status_event(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();
        $this->activateCredentials($subject, 'teacher.fourth01');

        $service = app(SchoolIdentityVerificationService::class);

        $service->submit($subject, $reviewer, 'teacher', 'school_register');
        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'verified',
            'school_register'
        );

        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'revoked',
            'school_register'
        );

        $subject->refresh();

        $this->assertSame('suspended', $subject->account_status);
        $this->assertFalse($subject->hasRole(RoleNames::TEACHER));

        $this->assertDatabaseHas('account_status_events', [
            'user_id' => $subject->id,
            'old_status' => 'active',
            'new_status' => 'suspended',
            'reason_code' => 'school_identity_revoked_no_roles',
            'actor_user_id' => $reviewer->id,
        ]);
    }

    public function test_teacher_cannot_review_school_identity(): void
    {
        $reviewer = $this->superAdmin();
        $teacher = $this->activeTeacher();
        $subject = $this->pendingUser();

        $service = app(SchoolIdentityVerificationService::class);

        $service->submit($subject, $reviewer, 'student', 'school_register');

        $this->expectException(AuthorizationException::class);

        $service->review(
            $subject,
            $teacher,
            'student',
            'verified',
            'school_register'
        );
    }

    public function test_reviewer_cannot_review_own_account(): void
    {
        $reviewer = $this->superAdmin();

        DB::table('school_identity_verifications')->insert([
            'user_id' => $reviewer->id,
            'identity_type' => 'teacher',
            'status' => 'pending',
            'verification_method' => 'school_register',
            'submitted_by_user_id' => $reviewer->id,
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
            'created_at' => now(),
        ]);

        $this->expectException(AuthorizationException::class);

        app(SchoolIdentityVerificationService::class)->review(
            $reviewer,
            $reviewer,
            'teacher',
            'verified',
            'school_register'
        );
    }

    public function test_account_suspended_after_last_identity_revocation_can_resubmit_and_reactivate(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();

        $subject->forceFill([
            'username' => 'recheckteacher'.$subject->id,
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $subject->assignRole(RoleNames::TEACHER);

        DB::table('school_identity_verifications')->insert([
            'user_id' => $subject->id,
            'identity_type' => 'teacher',
            'status' => 'verified',
            'verification_method' => 'school_register',
            'submitted_by_user_id' => $reviewer->id,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'created_at' => now(),
        ]);

        $service = app(SchoolIdentityVerificationService::class);

        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'revoked',
            'school_register'
        );

        $this->assertSame('suspended', $subject->fresh()->account_status);

        $service->submit(
            $subject,
            $reviewer,
            'teacher',
            'school_register'
        );

        $service->review(
            $subject,
            $reviewer,
            'teacher',
            'verified',
            'school_register'
        );

        $subject->refresh();

        $this->assertSame('active', $subject->account_status);
        $this->assertTrue($subject->hasRole(RoleNames::TEACHER));

        $this->assertDatabaseHas('account_status_events', [
            'user_id' => $subject->id,
            'old_status' => 'suspended',
            'new_status' => 'active',
            'reason_code' => 'school_identity_verified',
            'actor_user_id' => $reviewer->id,
        ]);
    }

    public function test_duplicate_pending_submission_is_rejected(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();
        $service = app(SchoolIdentityVerificationService::class);

        $service->submit($subject, $reviewer, 'teacher', 'school_register');

        $this->expectException(ValidationException::class);

        $service->submit($subject, $reviewer, 'teacher', 'school_register');
    }

    public function test_unapproved_verification_method_is_rejected(): void
    {
        $reviewer = $this->superAdmin();
        $subject = $this->pendingUser();

        $this->expectException(ValidationException::class);

        app(SchoolIdentityVerificationService::class)->submit(
            $subject,
            $reviewer,
            'teacher',
            'unapproved_method'
        );
    }

    private function superAdmin(): User
    {
        $user = $this->pendingUser();

        $user->forceFill([
            'username' => 'reviewer'.$user->id,
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $user->assignRole(RoleNames::SUPER_ADMIN);

        return $user->fresh();
    }

    private function activeTeacher(): User
    {
        $user = $this->pendingUser();

        $user->forceFill([
            'username' => 'teacher'.$user->id,
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $user->assignRole(RoleNames::TEACHER);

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

    private function activateCredentials(User $user, string $username): User
    {
        $token = app(AccountActivationService::class)->issue($user);

        return app(AccountActivationService::class)->activate(
            $token,
            $username,
            'Strong-Password-123!'
        );
    }
}
