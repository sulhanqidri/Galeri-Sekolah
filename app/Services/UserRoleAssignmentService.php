<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserRoleAssignmentService
{
    private const IDENTITY_ROLES = [
        'teacher' => RoleNames::TEACHER,
        'student' => RoleNames::STUDENT,
    ];

    public function grantForVerifiedIdentity(
        User $subject,
        User $actor,
        string $identityType
    ): bool {
        return DB::transaction(function () use (
            $subject,
            $actor,
            $identityType
        ): bool {
            $this->authorizeActor($subject, $actor);

            $roleName = $this->roleForIdentity($identityType);

            $lockedSubject = User::query()
                ->lockForUpdate()
                ->findOrFail($subject->getKey());

            $this->requireEffectiveDecision(
                $lockedSubject,
                $actor,
                $identityType,
                'verified'
            );

            $role = Role::findByName($roleName, 'web');

            if ($lockedSubject->hasRole($role)) {
                return false;
            }

            $lockedSubject->assignRole($role);

            DB::table('user_role_assignment_events')->insert([
                'user_id' => $lockedSubject->getKey(),
                'role_id' => $role->id,
                'event_type' => 'granted',
                'actor_user_id' => $actor->getKey(),
                'reason_code' => 'school_identity_verified',
                'created_at' => now(),
            ]);

            return true;
        }, 3);
    }

    public function revokeForRevokedIdentity(
        User $subject,
        User $actor,
        string $identityType
    ): bool {
        return DB::transaction(function () use (
            $subject,
            $actor,
            $identityType
        ): bool {
            $this->authorizeActor($subject, $actor);

            $roleName = $this->roleForIdentity($identityType);

            $lockedSubject = User::query()
                ->lockForUpdate()
                ->findOrFail($subject->getKey());

            $this->requireEffectiveDecision(
                $lockedSubject,
                $actor,
                $identityType,
                'revoked'
            );

            $role = Role::findByName($roleName, 'web');

            if (! $lockedSubject->hasRole($role)) {
                return false;
            }

            $lockedSubject->removeRole($role);

            DB::table('user_role_assignment_events')->insert([
                'user_id' => $lockedSubject->getKey(),
                'role_id' => $role->id,
                'event_type' => 'revoked',
                'actor_user_id' => $actor->getKey(),
                'reason_code' => 'school_identity_revoked',
                'created_at' => now(),
            ]);

            return true;
        }, 3);
    }

    private function requireEffectiveDecision(
        User $subject,
        User $actor,
        string $identityType,
        string $requiredStatus
    ): void {
        $decision = DB::table('school_identity_verifications')
            ->where('user_id', $subject->getKey())
            ->where('identity_type', $identityType)
            ->whereIn('status', ['verified', 'revoked'])
            ->orderByDesc('id')
            ->first(['status', 'reviewed_by_user_id']);

        if (
            $decision === null
            || $decision->status !== $requiredStatus
            || (int) $decision->reviewed_by_user_id !== (int) $actor->getKey()
        ) {
            throw ValidationException::withMessages([
                'identity' => 'Keputusan verifikasi identitas yang sah diperlukan sebelum perubahan role.',
            ]);
        }
    }

    private function authorizeActor(User $subject, User $actor): void
    {
        if ($subject->getKey() === $actor->getKey()) {
            throw new AuthorizationException(
                'Reviewer tidak boleh memverifikasi atau mengubah role akunnya sendiri.'
            );
        }

        $currentActor = User::query()->find($actor->getKey());

        if (
            $currentActor === null
            || $currentActor->account_status !== 'active'
            || ! $currentActor->can(
                PermissionNames::USERS_VERIFY_SCHOOL_IDENTITY
            )
        ) {
            throw new AuthorizationException(
                'Tidak memiliki izin untuk melakukan verifikasi identitas sekolah.'
            );
        }
    }

    private function roleForIdentity(string $identityType): string
    {
        return self::IDENTITY_ROLES[$identityType]
            ?? throw new \InvalidArgumentException(
                'Jenis identitas sekolah tidak valid.'
            );
    }
}
