<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access\PermissionNames;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AccountProvisioningService
{
    public function __construct(
        private readonly AccountActivationService $activation
    ) {}

    /**
     * @return array{user: User, activation_token: string}
     */
    public function provision(
        User $actor,
        string $name,
        ?string $email = null
    ): array {
        $name = trim($name);
        $email = blank($email) ? null : mb_strtolower(trim($email));

        $validated = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            ]
        )->validate();

        try {
            return DB::transaction(function () use (
                $actor,
                $validated
            ): array {
                $currentActor = User::query()
                    ->lockForUpdate()
                    ->find($actor->getKey());

                if (
                    $currentActor === null
                    || $currentActor->account_status !== 'active'
                    || ! $currentActor->can(PermissionNames::USERS_CREATE)
                ) {
                    throw new AuthorizationException(
                        'Tidak memiliki izin untuk membuat akun.'
                    );
                }

                $subject = new User;

                $subject->forceFill([
                    'name' => $validated['name'],
                    'email' => $validated['email'] ?? null,
                    'username' => null,
                    'password' => bin2hex(random_bytes(32)),
                    'account_status' => 'pending',
                    'activated_at' => null,
                ])->save();

                DB::table('account_status_events')->insert([
                    'user_id' => $subject->getKey(),
                    'old_status' => null,
                    'new_status' => 'pending',
                    'reason_code' => 'account_provisioned',
                    'actor_user_id' => $currentActor->getKey(),
                    'created_at' => now(),
                ]);

                $plainToken = $this->activation->issue(
                    $subject,
                    (int) $currentActor->getKey()
                );

                return [
                    'user' => $subject->fresh(),
                    'activation_token' => $plainToken,
                ];
            }, 3);
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? null;
            $databaseMessage = $exception->errorInfo[2] ?? $exception->getMessage();

            if (
                $sqlState === '23505'
                && str_contains($databaseMessage, 'users_email_unique')
            ) {
                throw ValidationException::withMessages([
                    'email' => 'Email sudah digunakan oleh akun lain.',
                ]);
            }

            throw $exception;
        }
    }
}
