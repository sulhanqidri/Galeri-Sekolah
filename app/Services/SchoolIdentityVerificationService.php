<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access\PermissionNames;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolIdentityVerificationService
{
    private const IDENTITY_TYPES = ['teacher', 'student'];

    private const DECISIONS = ['verified', 'rejected', 'revoked'];

    public function __construct(
        private readonly UserRoleAssignmentService $roleAssignment
    ) {}

    public function submit(
        User $subject,
        User $actor,
        string $identityType,
        string $verificationMethod
    ): int {
        $this->validateIdentityType($identityType);
        $this->validateMethod($verificationMethod);

        return DB::transaction(function () use (
            $subject,
            $actor,
            $identityType,
            $verificationMethod
        ): int {
            $this->authorizeActor(
                $subject,
                $actor,
                PermissionNames::USERS_CREATE
            );

            $lockedSubject = User::query()
                ->lockForUpdate()
                ->findOrFail($subject->getKey());

            $canSubmit = in_array(
                $lockedSubject->account_status,
                ['pending', 'active'],
                true
            );

            if (
                ! $canSubmit
                && $lockedSubject->account_status === 'suspended'
                && $lockedSubject->activated_at !== null
            ) {
                $lastStatusEvent = DB::table('account_status_events')
                    ->where('user_id', $lockedSubject->getKey())
                    ->orderByDesc('id')
                    ->first();

                $canSubmit = $lastStatusEvent?->reason_code
                    === 'school_identity_revoked_no_roles';
            }

            if (! $canSubmit) {
                throw ValidationException::withMessages([
                    'account' => 'Akun tidak dapat mengajukan verifikasi dalam status saat ini.',
                ]);
            }

            $latest = DB::table('school_identity_verifications')
                ->where('user_id', $lockedSubject->getKey())
                ->where('identity_type', $identityType)
                ->orderByDesc('id')
                ->first();

            if ($latest?->status === 'pending') {
                throw ValidationException::withMessages([
                    'identity' => 'Pengajuan identitas masih menunggu keputusan.',
                ]);
            }

            return (int) DB::table('school_identity_verifications')->insertGetId([
                'user_id' => $lockedSubject->getKey(),
                'identity_type' => $identityType,
                'status' => 'pending',
                'verification_method' => $verificationMethod,
                'submitted_by_user_id' => $actor->getKey(),
                'reviewed_by_user_id' => null,
                'reviewed_at' => null,
                'created_at' => now(),
            ]);
        }, 3);
    }

    public function review(
        User $subject,
        User $reviewer,
        string $identityType,
        string $decision,
        string $verificationMethod
    ): bool {
        $this->validateIdentityType($identityType);
        $this->validateMethod($verificationMethod);

        if (! in_array($decision, self::DECISIONS, true)) {
            throw new \InvalidArgumentException('Keputusan verifikasi tidak valid.');
        }

        return DB::transaction(function () use (
            $subject,
            $reviewer,
            $identityType,
            $decision,
            $verificationMethod
        ): bool {
            $this->authorizeActor(
                $subject,
                $reviewer,
                PermissionNames::USERS_VERIFY_SCHOOL_IDENTITY
            );

            $lockedSubject = User::query()
                ->lockForUpdate()
                ->findOrFail($subject->getKey());

            if ($decision === 'revoked') {
                $effective = DB::table('school_identity_verifications')
                    ->where('user_id', $lockedSubject->getKey())
                    ->where('identity_type', $identityType)
                    ->whereIn('status', ['verified', 'revoked'])
                    ->orderByDesc('id')
                    ->first();

                if ($effective?->status !== 'verified') {
                    throw ValidationException::withMessages([
                        'identity' => 'Tidak ada persetujuan identitas aktif yang dapat dicabut.',
                    ]);
                }

                $submittedBy = null;
            } else {
                $submission = DB::table('school_identity_verifications')
                    ->where('user_id', $lockedSubject->getKey())
                    ->where('identity_type', $identityType)
                    ->where('status', 'pending')
                    ->orderByDesc('id')
                    ->first();

                if ($submission === null) {
                    throw ValidationException::withMessages([
                        'identity' => 'Pengajuan identitas pending tidak ditemukan.',
                    ]);
                }

                $submittedBy = $submission->submitted_by_user_id;
            }

            DB::table('school_identity_verifications')->insert([
                'user_id' => $lockedSubject->getKey(),
                'identity_type' => $identityType,
                'status' => $decision,
                'verification_method' => $verificationMethod,
                'submitted_by_user_id' => $submittedBy,
                'reviewed_by_user_id' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'created_at' => now(),
            ]);

            if ($decision === 'verified') {
                $this->roleAssignment->grantForVerifiedIdentity(
                    $lockedSubject,
                    $reviewer,
                    $identityType
                );

                $this->promoteActivatedAccount($lockedSubject, $reviewer);

                return true;
            }

            if ($decision === 'rejected') {
                // Rejection does not cancel a previously verified grant.
                return true;
            }

            $this->roleAssignment->revokeForRevokedIdentity(
                $lockedSubject,
                $reviewer,
                $identityType
            );

            $lockedSubject->refresh();

            if (
                $lockedSubject->account_status === 'active'
                && $lockedSubject->getRoleNames()->isEmpty()
            ) {
                $this->changeStatus(
                    $lockedSubject,
                    $reviewer,
                    'suspended',
                    'school_identity_revoked_no_roles'
                );
            }

            return true;
        }, 3);
    }

    private function promoteActivatedAccount(
        User $subject,
        User $actor
    ): void {
        $subject->refresh();

        if (
            $subject->activated_at === null
            || $subject->account_status === 'disabled'
            || $subject->account_status === 'active'
        ) {
            return;
        }

        if ($subject->account_status === 'suspended') {
            $lastEvent = DB::table('account_status_events')
                ->where('user_id', $subject->getKey())
                ->orderByDesc('id')
                ->first();

            if (
                $lastEvent?->reason_code !== 'school_identity_revoked_no_roles'
            ) {
                return;
            }
        }

        $this->changeStatus(
            $subject,
            $actor,
            'active',
            'school_identity_verified'
        );
    }

    private function changeStatus(
        User $subject,
        User $actor,
        string $newStatus,
        string $reason
    ): void {
        $oldStatus = $subject->account_status;

        if ($oldStatus === $newStatus) {
            return;
        }

        $subject->forceFill([
            'account_status' => $newStatus,
        ])->save();

        DB::table('account_status_events')->insert([
            'user_id' => $subject->getKey(),
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'reason_code' => $reason,
            'actor_user_id' => $actor->getKey(),
            'created_at' => now(),
        ]);
    }

    private function authorizeActor(
        User $subject,
        User $actor,
        string $permission
    ): void {
        if ($subject->getKey() === $actor->getKey()) {
            throw new AuthorizationException(
                'Pengguna tidak dapat memproses verifikasi identitas akunnya sendiri.'
            );
        }

        $currentActor = User::query()
            ->lockForUpdate()
            ->find($actor->getKey());

        if (
            $currentActor === null
            || $currentActor->account_status !== 'active'
            || ! $currentActor->can($permission)
        ) {
            throw new AuthorizationException(
                'Tidak memiliki izin untuk melakukan tindakan ini.'
            );
        }
    }

    private function validateIdentityType(string $identityType): void
    {
        if (! in_array($identityType, self::IDENTITY_TYPES, true)) {
            throw new \InvalidArgumentException(
                'Jenis identitas sekolah tidak valid.'
            );
        }
    }

    private function validateMethod(string $method): void
    {
        if (! in_array($method, config('accounts.verification_methods', []), true)) {
            throw ValidationException::withMessages([
                'verification_method' => 'Metode verifikasi tidak diizinkan.',
            ]);
        }
    }
}
