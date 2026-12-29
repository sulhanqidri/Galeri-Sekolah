<?php

namespace App\Support\Live;

use App\Models\User;
use App\Support\Access\PermissionNames;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use JsonException;

final class LivePublishToken
{
    public function issue(User $user): string
    {
        $ttl = max(30, (int) config('live.publish_token_ttl_seconds', 120));

        $payload = [
            'version' => 1,
            'subject' => (string) $user->getKey(),
            'scope' => 'live:publish',
            'path' => 'live',
            'expires_at' => now()->addSeconds($ttl)->timestamp,
            'nonce' => bin2hex(random_bytes(16)),
        ];

        return Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public function isValid(?string $token): bool
    {
        if (! is_string($token) || $token === '' || strlen($token) > 4096) {
            return false;
        }

        try {
            $payload = json_decode(
                Crypt::decryptString($token),
                true,
                16,
                JSON_THROW_ON_ERROR,
            );
        } catch (DecryptException|JsonException) {
            return false;
        }

        if (
            ! is_array($payload)
            || ($payload['version'] ?? null) !== 1
            || ($payload['scope'] ?? null) !== 'live:publish'
            || ($payload['path'] ?? null) !== 'live'
            || ! isset($payload['subject'], $payload['expires_at'], $payload['nonce'])
            || ! is_string($payload['subject'])
            || ! is_numeric($payload['expires_at'])
            || ! is_string($payload['nonce'])
            || (int) $payload['expires_at'] < now()->timestamp
        ) {
            return false;
        }

        $user = User::query()->find($payload['subject']);

        return $user instanceof User
            && $user->account_status === 'active'
            && $user->can(PermissionNames::LIVE_MANAGE);
    }
}
