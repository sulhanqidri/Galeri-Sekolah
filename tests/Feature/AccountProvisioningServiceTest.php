<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountProvisioningService;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountProvisioningServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_provision_pending_account_and_receive_token_once(): void
    {
        $admin = $this->superAdmin();

        $result = app(AccountProvisioningService::class)->provision(
            $admin,
            'Guru Contoh',
            'guru@example.test'
        );

        $user = $result['user'];
        $token = $result['activation_token'];

        $this->assertSame('pending', $user->account_status);
        $this->assertNull($user->username);
        $this->assertNull($user->activated_at);
        $this->assertNotEmpty($user->password);
        $this->assertNotSame($token, $user->password);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $token);

        $this->assertDatabaseHas('account_activation_tokens', [
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'issued_by_user_id' => $admin->id,
            'used_at' => null,
            'invalidated_at' => null,
        ]);

        $this->assertDatabaseMissing('account_activation_tokens', [
            'user_id' => $user->id,
            'token_hash' => $token,
        ]);

        $this->assertDatabaseHas('account_status_events', [
            'user_id' => $user->id,
            'old_status' => null,
            'new_status' => 'pending',
            'reason_code' => 'account_provisioned',
            'actor_user_id' => $admin->id,
        ]);
    }

    public function test_super_admin_can_provision_account_without_email(): void
    {
        $admin = $this->superAdmin();

        $result = app(AccountProvisioningService::class)->provision(
            $admin,
            'Siswa Tanpa Email'
        );

        $this->assertNull($result['user']->email);
        $this->assertSame('pending', $result['user']->account_status);
        $this->assertNotEmpty($result['activation_token']);
    }

    public function test_multiple_accounts_can_have_null_email(): void
    {
        $admin = $this->superAdmin();
        $service = app(AccountProvisioningService::class);

        $first = $service->provision($admin, 'Siswa Pertama');
        $second = $service->provision($admin, 'Siswa Kedua');

        $this->assertNotSame(
            $first['user']->id,
            $second['user']->id
        );

        $this->assertNull($first['user']->email);
        $this->assertNull($second['user']->email);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $admin = $this->superAdmin();
        $service = app(AccountProvisioningService::class);

        $service->provision($admin, 'Guru Pertama', 'same@example.test');

        $this->expectException(ValidationException::class);

        $service->provision($admin, 'Guru Kedua', 'same@example.test');
    }

    public function test_teacher_cannot_provision_account(): void
    {
        $teacher = $this->activeTeacher();

        $this->expectException(AuthorizationException::class);

        app(AccountProvisioningService::class)->provision(
            $teacher,
            'Akun Tidak Sah'
        );
    }

    public function test_inactive_super_admin_cannot_provision_account(): void
    {
        $admin = $this->superAdmin();

        $admin->forceFill([
            'account_status' => 'suspended',
        ])->save();

        $this->expectException(AuthorizationException::class);

        app(AccountProvisioningService::class)->provision(
            $admin,
            'Akun Tidak Sah'
        );
    }

    public function test_failed_provisioning_does_not_leave_partial_account_or_token(): void
    {
        $admin = $this->superAdmin();

        try {
            app(AccountProvisioningService::class)->provision(
                $admin,
                ''
            );

            $this->fail('Nama kosong seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('account_activation_tokens', 0);
            $this->assertDatabaseCount('account_status_events', 0);
            $this->assertSame(1, User::query()->count());
        }
    }

    private function superAdmin(): User
    {
        $user = $this->newUser();

        $user->forceFill([
            'username' => 'admin'.$user->id,
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $user->assignRole(RoleNames::SUPER_ADMIN);

        return $user->fresh();
    }

    private function activeTeacher(): User
    {
        $user = $this->newUser();

        $user->forceFill([
            'username' => 'teacher'.$user->id,
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $user->assignRole(RoleNames::TEACHER);

        return $user->fresh();
    }

    private function newUser(): User
    {
        return User::factory()->create([
            'account_status' => 'pending',
            'activated_at' => null,
        ]);
    }
}
