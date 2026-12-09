<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access\RoleNames;
use App\Support\Accounts\UsernamePolicy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountActivationService
{
    /**
     * Issue a single-use activation token.
     * The plain token is returned once and must not be logged or persisted.
     */
    public function issue(User $user, ?int $issuedByUserId = null): string
    {
        $plainToken = bin2hex(random_bytes(32));

        DB::transaction(function () use (
            $user,
            $issuedByUserId,
            $plainToken
        ): void {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            if (
                $lockedUser->account_status !== 'pending'
                || $lockedUser->activated_at !== null
            ) {
                throw ValidationException::withMessages([
                    'account' => 'Token hanya dapat diterbitkan untuk akun pending yang belum diaktivasi.',
                ]);
            }

            DB::table('account_activation_tokens')
                ->where('user_id', $lockedUser->getKey())
                ->whereNull('used_at')
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);

            DB::table('account_activation_tokens')->insert([
                'user_id' => $lockedUser->getKey(),
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addHours(24),
                'used_at' => null,
                'invalidated_at' => null,
                'issued_by_user_id' => $issuedByUserId,
                'created_at' => now(),
            ]);
        }, 3);

        return $plainToken;
    }

    /**
     * Activate credentials without granting roles or activating account status.
     */
    public function activate(
        string $plainToken,
        string $username,
        string $password
    ): User {
        $username = UsernamePolicy::normalize($username);

        if (! UsernamePolicy::isValid($username)) {
            throw ValidationException::withMessages([
                'username' => 'Format username tidak valid atau menggunakan nama yang dicadangkan.',
            ]);
        }

        $tokenHash = hash('sha256', $plainToken);

        // Read the subject ID first. Locks are then always acquired user-first,
        // followed by token, matching the issuance transaction.
        $tokenReference = DB::table('account_activation_tokens')
            ->where('token_hash', $tokenHash)
            ->first(['user_id']);

        if ($tokenReference === null) {
            throw $this->invalidToken();
        }

        try {
            return DB::transaction(function () use (
                $tokenReference,
                $tokenHash,
                $username,
                $password
            ): User {
                $user = User::query()
                    ->lockForUpdate()
                    ->find($tokenReference->user_id);

                $token = DB::table('account_activation_tokens')
                    ->where('token_hash', $tokenHash)
                    ->lockForUpdate()
                    ->first();

                if (
                    $token === null
                    || $token->used_at !== null
                    || $token->invalidated_at !== null
                    || Carbon::parse($token->expires_at)->isPast()
                    || $token->user_id !== $tokenReference->user_id
                ) {
                    throw $this->invalidToken();
                }

                if (
                    $user === null
                    || $user->account_status !== 'pending'
                    || $user->activated_at !== null
                    || $user->username !== null
                ) {
                    throw $this->invalidToken();
                }

                if (User::query()->where('username', $username)->exists()) {
                    throw ValidationException::withMessages([
                        'username' => 'Username sudah digunakan.',
                    ]);
                }

                // User model's hashed cast hashes this password on save.
                $user->forceFill([
                    'username' => $username,
                    'password' => $password,
                    'activated_at' => now(),
                ])->save();

                DB::table('account_activation_tokens')
                    ->where('id', $token->id)
                    ->update(['used_at' => now()]);

                // Account intentionally stays pending. School verification
                // must approve the required identity before activation.
                $activatedUser = $user->refresh();

                $this->activateAccountIfIdentityAlreadyVerified($activatedUser);

                return $activatedUser->refresh();
            }, 3);
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? null;

            if (
                $sqlState === '23505'
                && str_contains(
                    $exception->getMessage(),
                    'users_username_unique'
                )
            ) {
                throw ValidationException::withMessages([
                    'username' => 'Username sudah digunakan.',
                ]);
            }

            throw $exception;
        }
    }

    private function invalidToken(): ValidationException
    {
        return ValidationException::withMessages([
            'token' => 'Token aktivasi tidak valid atau sudah tidak berlaku.',
        ]);
    }

    private function activateAccountIfIdentityAlreadyVerified(User $user): void
    {
        if ($user->account_status !== 'pending') {
            return;
        }

        $identityRoles = [
            'teacher' => RoleNames::TEACHER,
            'student' => RoleNames::STUDENT,
        ];

        foreach ($identityRoles as $identityType => $roleName) {
            $effectiveStatus = DB::table('school_identity_verifications')
                ->where('user_id', $user->getKey())
                ->where('identity_type', $identityType)
                ->whereIn('status', ['verified', 'revoked'])
                ->orderByDesc('id')
                ->value('status');

            if (
                $effectiveStatus !== 'verified'
                || ! $user->hasRole($roleName)
            ) {
                continue;
            }

            $oldStatus = $user->account_status;

            $user->forceFill([
                'account_status' => 'active',
            ])->save();

            DB::table('account_status_events')->insert([
                'user_id' => $user->getKey(),
                'old_status' => $oldStatus,
                'new_status' => 'active',
                'reason_code' => 'user_activation_after_identity_verified',
                'actor_user_id' => null,
                'created_at' => now(),
            ]);

            return;
        }
    }
}
