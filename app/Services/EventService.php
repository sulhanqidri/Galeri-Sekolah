<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EventService
{
    public function __construct(
        private readonly EventMembershipService $memberships
    ) {}

    /**
     * Create a draft event and optionally assign its first active teacher manager.
     *
     * @param array<string, mixed> $data
     */
    public function create(User $actor, array $data): Event
    {
        return DB::transaction(function () use ($actor, $data): Event {
            $lockedActor = User::query()
                ->whereKey($actor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($lockedActor)->authorize('create', Event::class);

            $manager = null;
            $managerPublicId = $data['manager_public_id'] ?? null;

            if (filled($managerPublicId)) {
                $manager = User::query()
                    ->where('public_id', $managerPublicId)
                    ->lockForUpdate()
                    ->first();

                if ($manager === null) {
                    throw ValidationException::withMessages([
                        'manager_public_id' => 'Pilih guru aktif sebagai pengelola awal.',
                    ]);
                }
            }

            $event = Event::query()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'status' => 'draft',
                'visibility' => $data['visibility'] ?? 'internal',
                'created_by_user_id' => $lockedActor->getKey(),
            ]);

            if ($manager !== null) {
                $this->memberships->assign(
                    $lockedActor,
                    $event,
                    $manager,
                    'manager'
                );
            }

            return $event->fresh(['creator', 'memberships.user']);
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(User $actor, Event $event, array $data): Event
    {
        return DB::transaction(function () use ($actor, $event, $data): Event {
            $lockedEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedActor = User::query()
                ->whereKey($actor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($lockedActor)->authorize('update', $lockedEvent);

            $isAdministrator = $lockedActor->can(PermissionNames::EVENTS_CREATE);

            if ($lockedEvent->status === 'archived' && ! $isAdministrator) {
                abort(403);
            }

            if (! $isAdministrator && array_key_exists('visibility', $data)) {
                abort(403);
            }

            if (! $isAdministrator && ($data['status'] ?? null) === 'archived') {
                abort(403);
            }

            if (
                $lockedEvent->status !== 'open'
                && ($data['status'] ?? null) === 'open'
            ) {
                $hasActiveTeacherManager = $lockedEvent->memberships()
                    ->where('membership_role', 'manager')
                    ->where('status', 'active')
                    ->whereHas('user', fn ($builder) => $builder
                        ->where('account_status', 'active')
                        ->whereHas('roles', fn ($roles) => $roles
                            ->where('name', RoleNames::TEACHER)
                            ->where('guard_name', 'web')
                        )
                    )
                    ->exists();

                if (! $hasActiveTeacherManager) {
                    throw ValidationException::withMessages([
                        'status' => 'Kegiatan hanya dapat dibuka setelah memiliki setidaknya satu pengelola Guru yang aktif dan terverifikasi.',
                    ]);
                }
            }

            $lockedEvent->fill($data)->save();

            return $lockedEvent->fresh(['creator']);
        });
    }
}
