<?php

namespace App\Support\Access;

final class PermissionNames
{
    public const USERS_VIEW = 'users.view';

    public const USERS_CREATE = 'users.create';

    public const USERS_UPDATE = 'users.update';

    public const USERS_VERIFY_SCHOOL_IDENTITY = 'users.verify_school_identity';

    public const ROLES_ASSIGN = 'roles.assign';

    public const EVENTS_CREATE = 'events.create';

    public const EVENTS_MANAGE_ASSIGNED = 'events.manage.assigned';

    public const ALBUMS_MANAGE_ASSIGNED = 'albums.manage.assigned';

    public const MEDIA_UPLOAD = 'media.upload';

    public const MEDIA_VIEW_OWN_CONTRIBUTIONS = 'media.view.own_contributions';

    public const MEDIA_REVIEW = 'media.review';

    public const MEDIA_APPROVE = 'media.approve';

    public const MEDIA_REJECT = 'media.reject';

    public const MEDIA_PUBLISH = 'media.publish';

    public const LIVE_MANAGE = 'live.manage';

    public const STORAGE_QUOTA_MANAGE = 'storage.quota.manage';

    public const STORAGE_USAGE_VIEW = 'storage.usage.view';

    public const AUDIT_VIEW = 'audit.view';

    public const ALL = [
        self::USERS_VIEW,
        self::USERS_CREATE,
        self::USERS_UPDATE,
        self::USERS_VERIFY_SCHOOL_IDENTITY,
        self::ROLES_ASSIGN,
        self::EVENTS_CREATE,
        self::EVENTS_MANAGE_ASSIGNED,
        self::ALBUMS_MANAGE_ASSIGNED,
        self::MEDIA_UPLOAD,
        self::MEDIA_VIEW_OWN_CONTRIBUTIONS,
        self::MEDIA_REVIEW,
        self::MEDIA_APPROVE,
        self::MEDIA_REJECT,
        self::MEDIA_PUBLISH,
        self::LIVE_MANAGE,
        self::STORAGE_QUOTA_MANAGE,
        self::STORAGE_USAGE_VIEW,
        self::AUDIT_VIEW,
    ];

    private function __construct() {}
}
