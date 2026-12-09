<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountActivationService;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountActivationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_issued_token_is_random_hashed_and_expires_in_24_hours(): void
    {
        $user = $this->pendingUser();
        $plainToken = app(AccountActivationService::class)->issue($user);

        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $plainToken);

        $record = DB::table('account_activation_tokens')
            ->where('user_id', $user->id)
            ->first();

        $this->assertNotNull($record);
        $this->assertSame(hash('sha256', $plainToken), $record->token_hash);
        $this->assertNotSame($plainToken, $record->token_hash);
        $this->assertGreaterThan(
            now()->addHours(23)->timestamp,
            strtotime($record->expires_at)
        );
        $this->assertSame('pending', $user->fresh()->account_status);
    }

    public function test_activation_saves_username_and_password_but_keeps_account_pending(): void
    {
        $user = $this->pendingUser();
        $service = app(AccountActivationService::class);
        $token = $service->issue($user);

        $activated = $service->activate(
            $token,
            ' New.User_01 ',
            'Strong-Password-123!'
        );

        $this->assertSame('new.user_01', $activated->username);
        $this->assertSame('pending', $activated->account_status);
        $this->assertNotNull($activated->activated_at);
        $this->assertTrue(
            Hash::check('Strong-Password-123!', $activated->password)
        );
        $this->assertCount(0, $activated->getRoleNames());

        $this->assertNotNull(
            DB::table('account_activation_tokens')
                ->where('token_hash', hash('sha256', $token))
                ->value('used_at')
        );
    }

    public function test_used_token_cannot_be_used_again(): void
    {
        $user = $this->pendingUser();
        $service = app(AccountActivationService::class);
        $token = $service->issue($user);

        $service->activate($token, 'reuser01', 'Strong-Password-123!');

        $this->assertValidationFailure(
            fn () => $service->activate(
                $token,
                'reuser02',
                'Another-Password-123!'
            ),
            'token'
        );
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->pendingUser();
        $service = app(AccountActivationService::class);
        $token = $service->issue($user);

        DB::table('account_activation_tokens')
            ->where('user_id', $user->id)
            ->update(['expires_at' => now()->subMinute()]);

        $this->assertValidationFailure(
            fn () => $service->activate(
                $token,
                'expired01',
                'Strong-Password-123!'
            ),
            'token'
        );

        $this->assertNull($user->fresh()->activated_at);
        $this->assertNull($user->fresh()->username);
    }

    public function test_reissuing_token_invalidates_the_previous_token(): void
    {
        $user = $this->pendingUser();
        $service = app(AccountActivationService::class);

        $oldToken = $service->issue($user);
        $newToken = $service->issue($user);

        $this->assertNotSame($oldToken, $newToken);

        $oldRecord = DB::table('account_activation_tokens')
            ->where('token_hash', hash('sha256', $oldToken))
            ->first();

        $this->assertNotNull($oldRecord->invalidated_at);

        $this->assertValidationFailure(
            fn () => $service->activate(
                $oldToken,
                'oldtoken01',
                'Strong-Password-123!'
            ),
            'token'
        );

        $activated = $service->activate(
            $newToken,
            'newtoken01',
            'Strong-Password-123!'
        );

        $this->assertSame('newtoken01', $activated->username);
        $this->assertSame('pending', $activated->account_status);
    }

    public function test_duplicate_username_is_rejected_without_consuming_token(): void
    {
        $service = app(AccountActivationService::class);

        $firstUser = $this->pendingUser();
        $secondUser = $this->pendingUser();

        $firstToken = $service->issue($firstUser);
        $secondToken = $service->issue($secondUser);

        $service->activate(
            $firstToken,
            'shareduser01',
            'Strong-Password-123!'
        );

        $this->assertValidationFailure(
            fn () => $service->activate(
                $secondToken,
                'shareduser01',
                'Another-Password-123!'
            ),
            'username'
        );

        $this->assertNull($secondUser->fresh()->username);

        $unusedAt = DB::table('account_activation_tokens')
            ->where('token_hash', hash('sha256', $secondToken))
            ->value('used_at');

        $this->assertNull($unusedAt);
    }

    public function test_reserved_and_invalid_usernames_are_rejected(): void
    {
        $user = $this->pendingUser();
        $service = app(AccountActivationService::class);
        $token = $service->issue($user);

        foreach (['admin', 'ab c', '-invalid', 'a'] as $username) {
            $this->assertValidationFailure(
                fn () => $service->activate(
                    $token,
                    $username,
                    'Strong-Password-123!'
                ),
                'username'
            );
        }

        $this->assertNull($user->fresh()->username);

        $activated = $service->activate(
            $token,
            'valid.user01',
            'Strong-Password-123!'
        );

        $this->assertSame('valid.user01', $activated->username);
    }

    public function test_token_cannot_be_issued_to_an_already_active_account(): void
    {
        $user = User::factory()->create();

        $user->forceFill([
            'username' => 'alreadyactive01',
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $this->assertValidationFailure(
            fn () => app(AccountActivationService::class)->issue($user),
            'account'
        );

        $this->assertSame(
            0,
            DB::table('account_activation_tokens')
                ->where('user_id', $user->id)
                ->count()
        );
    }

    public function test_verified_identity_before_activation_activates_account_and_records_system_event(): void
    {
        $reviewer = User::factory()->create();

        $reviewer->forceFill([
            'username' => 'reviewer'.$reviewer->id,
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $reviewer->assignRole(RoleNames::SUPER_ADMIN);

        $user = $this->pendingUser();

        DB::table('school_identity_verifications')->insert([
            'user_id' => $user->id,
            'identity_type' => 'teacher',
            'status' => 'verified',
            'verification_method' => 'school_register',
            'submitted_by_user_id' => $reviewer->id,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'created_at' => now(),
        ]);

        $user->assignRole(RoleNames::TEACHER);

        $service = app(AccountActivationService::class);
        $token = $service->issue($user);

        $activated = $service->activate(
            $token,
            'verified.first01',
            'Strong-Password-123!'
        );

        $this->assertSame('active', $activated->account_status);
        $this->assertNotNull($activated->activated_at);
        $this->assertTrue($activated->hasRole(RoleNames::TEACHER));

        $event = DB::table('account_status_events')
            ->where('user_id', $user->id)
            ->first();

        $this->assertNotNull($event);
        $this->assertSame('pending', $event->old_status);
        $this->assertSame('active', $event->new_status);
        $this->assertSame(
            'user_activation_after_identity_verified',
            $event->reason_code
        );
        $this->assertNull($event->actor_user_id);
    }

    private function pendingUser(): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'username' => null,
            'account_status' => 'pending',
            'activated_at' => null,
        ])->save();

        return $user->refresh();
    }

    private function assertValidationFailure(
        callable $callback,
        string $field
    ): void {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());

            return;
        }

        $this->fail("Expected validation failure for field [{$field}].");
    }
}
