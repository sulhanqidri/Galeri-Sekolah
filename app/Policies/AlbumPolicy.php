<?php

namespace App\Policies;

use App\Models\Album;
use App\Models\Event;
use App\Models\EventMembership;
use App\Models\User;
use App\Support\Access\PermissionNames;

class AlbumPolicy
{
    public function create(User $user, Event $event): bool
    {
        if (! in_array($event->status, ['draft', 'open'], true)) {
            return false;
        }

        return $user->can(PermissionNames::EVENTS_CREATE)
            || (
                $user->can(PermissionNames::ALBUMS_MANAGE_ASSIGNED)
                && $this->isActiveManager($user, $event)
            );
    }

    public function update(User $user, Album $album, Event $event): bool
    {
        if ($album->event_id !== $event->getKey() || $event->status === 'archived') {
            return false;
        }

        return $user->can(PermissionNames::EVENTS_CREATE)
            || (
                $user->can(PermissionNames::ALBUMS_MANAGE_ASSIGNED)
                && $this->isActiveManager($user, $event)
            );
    }

    private function isActiveManager(User $user, Event $event): bool
    {
        return EventMembership::query()
            ->where('event_id', $event->getKey())
            ->where('user_id', $user->getKey())
            ->where('membership_role', 'manager')
            ->where('status', 'active')
            ->exists();
    }
}
