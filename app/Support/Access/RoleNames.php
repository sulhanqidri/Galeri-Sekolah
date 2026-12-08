<?php

namespace App\Support\Access;

final class RoleNames
{
    public const SUPER_ADMIN = 'super_admin';

    public const DOCUMENTATION_EDITOR = 'documentation_editor';

    public const TEACHER = 'teacher';

    public const STUDENT = 'student';

    public const ALL = [
        self::SUPER_ADMIN,
        self::DOCUMENTATION_EDITOR,
        self::TEACHER,
        self::STUDENT,
    ];

    private function __construct() {}
}
