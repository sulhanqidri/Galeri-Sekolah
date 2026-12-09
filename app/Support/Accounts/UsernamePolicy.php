<?php

namespace App\Support\Accounts;

use Illuminate\Validation\Rule;

final class UsernamePolicy
{
    public const RESERVED = [
        'admin',
        'administrator',
        'root',
        'superadmin',
        'support',
        'login',
        'logout',
        'profile',
        'register',
        'activate',
        'password',
        'storage',
        'up',
        'api',
        'assets',
    ];

    public static function normalize(string $username): string
    {
        return strtolower(trim($username));
    }

    public static function rules(): array
    {
        return [
            'required',
            'string',
            'min:4',
            'max:32',
            'regex:/\A[a-z0-9][a-z0-9._-]{2,30}[a-z0-9]\z/',
            Rule::notIn(self::RESERVED),
        ];
    }

    public static function isValid(string $username): bool
    {
        $username = self::normalize($username);

        return preg_match(
            '/\A[a-z0-9][a-z0-9._-]{2,30}[a-z0-9]\z/',
            $username
        ) === 1
            && ! in_array($username, self::RESERVED, true);
    }
}
