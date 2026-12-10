<?php

namespace App\Policies;

use App\Models\Album;
use App\Models\Event;
use App\Models\EventMembership;
use App\Models\Media;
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

    public function review(User $user, Media $media): bool
    {
        if ($user->account_status !== 'active') {
            return false;
        }

        return $user->hasRole(RoleNames::SUPER_ADMIN)
            || $user->can(PermissionNames::MEDIA_REVIEW)
            || $user->can(PermissionNames::MEDIA_APPROVE)
            || $user->can(PermissionNames::MEDIA_REJECT)
            || $this->isActiveEventManager($user, $media);
    }

    public function approve(User $user, Media $media): bool
    {
        if ($user->account_status !== 'active') {
            return false;
        }

        return $user->hasRole(RoleNames::SUPER_ADMIN)
            || $user->can(PermissionNames::MEDIA_APPROVE)
            || $this->isActiveEventManager($user, $media);
    }

    public function reject(User $user, Media $media): bool
    {
        if ($user->account_status !== 'active') {
            return false;
        }

        return $user->hasRole(RoleNames::SUPER_ADMIN)
            || $user->can(PermissionNames::MEDIA_REJECT)
            || $this->isActiveEventManager($user, $media);
    }

    public function delete(User $user, Media $media): bool
    {
        if ($user->account_status !== 'active') {
            return false;
        }

        $canManageEventMedia = $user->hasRole(RoleNames::SUPER_ADMIN)
            || $user->can(PermissionNames::MEDIA_REVIEW)
            || $this->isActiveEventManager($user, $media);

        $canDeleteOwnPendingMedia = (int) $media->uploaded_by_user_id === (int) $user->getKey()
            && $media->moderation_status === 'pending'
            && $media->publication_status === 'unpublished'
            && in_array($media->processing_status, ['ready', 'failed'], true);

        return $canManageEventMedia || $canDeleteOwnPendingMedia;
    }

    private function isActiveEventManager(User $user, Media $media): bool
    {
        if (! $user->hasRole(RoleNames::TEACHER)) {
            return false;
        }

        $eventId = Album::query()
            ->whereKey($media->album_id)
            ->value('event_id');

        if ($eventId === null) {
            return false;
        }

        return EventMembership::query()
            ->where('event_id', $eventId)
            ->where('user_id', $user->getKey())
            ->where('membership_role', 'manager')
            ->where('status', 'active')
            ->exists();
    }
}
