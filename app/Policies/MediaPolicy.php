<?php

namespace App\Policies;

use App\Models\Album;
use App\Models\Event;
use App\Models\EventMembership;
use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;

class MediaPolicy
{
    public function upload(User $user, Album $album, Event $event): bool
    {
        if (
            $user->account_status !== 'active'
            || $album->event_id !== $event->getKey()
            || $event->status !== 'open'
            || $album->status !== 'open'
        ) {
            return false;
        }

        if ($user->hasRole(RoleNames::SUPER_ADMIN)) {
            return true;
        }

        if (! $user->can(PermissionNames::MEDIA_UPLOAD)) {
            return false;
        }

        return EventMembership::query()
            ->where('event_id', $event->getKey())
            ->where('user_id', $user->getKey())
            ->whereIn('membership_role', ['manager', 'contributor'])
            ->where('status', 'active')
            ->exists();
    }
}
