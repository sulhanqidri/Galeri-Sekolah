<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\EventMembership;
use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionNames::EVENTS_CREATE)
            || $user->hasAnyRole([RoleNames::TEACHER, RoleNames::STUDENT])
            || $user->can(PermissionNames::MEDIA_REVIEW)
            || $user->can(PermissionNames::MEDIA_APPROVE)
            || $user->can(PermissionNames::MEDIA_REJECT);
    }

    public function view(User $user, Event $event): bool
    {
        if (
            $user->can(PermissionNames::EVENTS_CREATE)
            || $user->can(PermissionNames::MEDIA_REVIEW)
            || $user->can(PermissionNames::MEDIA_APPROVE)
            || $user->can(PermissionNames::MEDIA_REJECT)
        ) {
            return true;
        }

        return EventMembership::query()
            ->where('event_id', $event->getKey())
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionNames::EVENTS_CREATE);
    }

    public function update(User $user, Event $event): bool
    {
        return $user->can(PermissionNames::EVENTS_CREATE)
            || (
                $user->can(PermissionNames::EVENTS_MANAGE_ASSIGNED)
                && $this->isActiveManager($user, $event)
            );
    }

    public function manageMembers(User $user, Event $event): bool
    {
        return $this->update($user, $event);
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
