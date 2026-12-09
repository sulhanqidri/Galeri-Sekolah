<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventMembership;
use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EventMembershipService
{
    public function assign(
        User $actor,
        Event $event,
        User $target,
        string $membershipRole
    ): EventMembership {
        return DB::transaction(function () use (
            $actor,
            $event,
            $target,
            $membershipRole
        ): EventMembership {
            $lockedEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedActor = User::query()
                ->whereKey($actor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($lockedActor)->authorize('manageMembers', $lockedEvent);

            $isAdministrator = $lockedActor->can(PermissionNames::EVENTS_CREATE);

            if (! in_array($membershipRole, ['manager', 'contributor'], true)) {
                throw ValidationException::withMessages([
                    'membership_role' => 'Jenis penugasan kegiatan tidak valid.',
                ]);
            }

            if (! $isAdministrator && $membershipRole !== 'contributor') {
                throw new AuthorizationException(
                    'Pengelola kegiatan hanya dapat menugaskan kontributor.'
                );
            }

            $lockedTarget = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertEligibleTarget($lockedTarget, $membershipRole);

            if ($lockedEvent->status === 'archived' && ! $isAdministrator) {
                throw new AuthorizationException(
                    'Kegiatan yang diarsipkan tidak dapat diubah oleh pengelola.'
                );
            }

            $membership = EventMembership::query()
                ->where('event_id', $lockedEvent->getKey())
                ->where('user_id', $lockedTarget->getKey())
                ->lockForUpdate()
                ->first();

            if ($membership?->status === 'active'
                && $membership->membership_role === $membershipRole) {
                throw ValidationException::withMessages([
                    'user_public_id' => 'Pengguna tersebut sudah menjadi anggota aktif kegiatan ini.',
                ]);
            }

            if ($membership?->status === 'active'
                && ! $isAdministrator
                && $membership->membership_role !== $membershipRole) {
                throw new AuthorizationException(
                    'Hanya administrator yang dapat mengubah jenis penugasan yang sudah aktif.'
                );
            }

            if ($membership?->membership_role === 'manager'
                && $membershipRole !== 'manager') {
                $this->assertAnotherActiveManagerExists($lockedEvent);
            }

            $oldRole = $membership?->membership_role;
            $oldStatus = $membership?->status;
            $now = now();

            if ($membership === null) {
                $membership = EventMembership::query()->create([
                    'event_id' => $lockedEvent->getKey(),
                    'user_id' => $lockedTarget->getKey(),
                    'membership_role' => $membershipRole,
                    'status' => 'active',
                    'assigned_by_user_id' => $lockedActor->getKey(),
                    'assigned_at' => $now,
                    'revoked_at' => null,
                    'revoked_by_user_id' => null,
                ]);
                $reasonCode = 'member_assigned';
            } else {
                $membership->fill([
                    'membership_role' => $membershipRole,
                    'status' => 'active',
                    'assigned_by_user_id' => $lockedActor->getKey(),
                    'assigned_at' => $now,
                    'revoked_at' => null,
                    'revoked_by_user_id' => null,
                ])->save();

                $reasonCode = $oldStatus === 'revoked'
                    ? 'member_reactivated'
                    : 'member_role_changed';
            }

            DB::table('event_membership_events')->insert([
                'event_id' => $lockedEvent->getKey(),
                'event_membership_id' => $membership->getKey(),
                'user_id' => $lockedTarget->getKey(),
                'old_role' => $oldRole,
                'new_role' => $membershipRole,
                'old_status' => $oldStatus,
                'new_status' => 'active',
                'reason_code' => $reasonCode,
                'actor_user_id' => $lockedActor->getKey(),
                'created_at' => $now,
            ]);

            return $membership->fresh(['user', 'assignedBy']);
        });
    }

    public function revoke(User $actor, Event $event, User $target): EventMembership
    {
        return DB::transaction(function () use (
            $actor,
            $event,
            $target
        ): EventMembership {
            $lockedEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedActor = User::query()
                ->whereKey($actor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($lockedActor)->authorize('manageMembers', $lockedEvent);

            $isAdministrator = $lockedActor->can(PermissionNames::EVENTS_CREATE);

            if ($lockedEvent->status === 'archived' && ! $isAdministrator) {
                throw new AuthorizationException(
                    'Keanggotaan kegiatan yang diarsipkan hanya dapat diubah administrator.'
                );
            }

            $membership = EventMembership::query()
                ->where('event_id', $lockedEvent->getKey())
                ->where('user_id', $target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->status !== 'active') {
                throw ValidationException::withMessages([
                    'membership' => 'Keanggotaan tersebut tidak sedang aktif.',
                ]);
            }

            if ($membership->membership_role === 'manager') {
                if (! $isAdministrator) {
                    throw new AuthorizationException(
                        'Pengelola kegiatan tidak dapat mencabut penugasan pengelola lain.'
                    );
                }

                $this->assertAnotherActiveManagerExists($lockedEvent);
            }

            $now = now();
            $oldRole = $membership->membership_role;

            $membership->fill([
                'status' => 'revoked',
                'revoked_at' => $now,
                'revoked_by_user_id' => $lockedActor->getKey(),
            ])->save();

            DB::table('event_membership_events')->insert([
                'event_id' => $lockedEvent->getKey(),
                'event_membership_id' => $membership->getKey(),
                'user_id' => $target->getKey(),
                'old_role' => $oldRole,
                'new_role' => $oldRole,
                'old_status' => 'active',
                'new_status' => 'revoked',
                'reason_code' => 'member_revoked',
                'actor_user_id' => $lockedActor->getKey(),
                'created_at' => $now,
            ]);

            return $membership->fresh(['user', 'revokedBy']);
        });
    }

    private function assertEligibleTarget(User $target, string $membershipRole): void
    {
        if ($target->account_status !== 'active') {
            throw ValidationException::withMessages([
                'user_public_id' => 'Hanya akun aktif yang dapat ditugaskan ke kegiatan.',
            ]);
        }

        $eligible = $membershipRole === 'manager'
            ? $target->hasRole(RoleNames::TEACHER)
            : $target->hasAnyRole([RoleNames::TEACHER, RoleNames::STUDENT]);

        if (! $eligible) {
            throw ValidationException::withMessages([
                'user_public_id' => $membershipRole === 'manager'
                    ? 'Pengelola kegiatan harus memiliki role Guru yang sudah terverifikasi.'
                    : 'Kontributor harus memiliki role Guru atau Siswa yang sudah terverifikasi.',
            ]);
        }
    }

    private function assertAnotherActiveManagerExists(Event $event): void
    {
        $managerCount = EventMembership::query()
            ->where('event_id', $event->getKey())
            ->where('membership_role', 'manager')
            ->where('status', 'active')
            ->count();

        if ($managerCount <= 1) {
            throw ValidationException::withMessages([
                'membership' => 'Kegiatan harus memiliki sedikitnya satu pengelola aktif.',
            ]);
        }
    }
}
