<?php

namespace Tests\Feature;

use App\Models\MediaStorageQuota;
use App\Models\StorageQuotaHistory;
use App\Models\User;
use App\Support\Access\RoleNames;
use App\Services\Operations\ServerDiskUsageMonitor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorageUsageTest extends TestCase
{
    use RefreshDatabase;

    private const GIB = 1_073_741_824;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_cannot_open_the_storage_dashboard(): void
    {
        $this->get(route('admin.storage.index'))
            ->assertRedirect(route('login'));
    }

    public function test_teacher_cannot_view_or_change_storage_capacity(): void
    {
        $teacher = $this->accountWithRole(RoleNames::TEACHER);

        $this->actingAs($teacher)
            ->get(route('admin.storage.index'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->put(route('admin.storage.update'), [
                'quota_gib' => '10',
                'reason' => 'Perubahan kapasitas uji',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('storage_quota_histories', 0);
    }

    public function test_super_admin_can_view_storage_dashboard_and_current_quota(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);

        $this->actingAs($admin)
            ->get(route('admin.storage.index'))
            ->assertOk()
            ->assertSee('Penggunaan Storage')
            ->assertSee('8.00 GiB')
            ->assertSee('Reservasi aktif')
            ->assertSee('Rincian media')
            ->assertSee('Riwayat perubahan kapasitas');
    }

    public function test_super_admin_can_view_physical_disk_usage_warning_separately_from_app_quota(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);

        $monitor = Mockery::mock(ServerDiskUsageMonitor::class);
        $monitor->shouldReceive('inspect')->once()->andReturn([
            'available' => true,
            'path' => '/var/www/galeri-sekolah/storage/app/private',
            'total_bytes' => 100 * self::GIB,
            'used_bytes' => 85 * self::GIB,
            'free_bytes' => 15 * self::GIB,
            'usage_percentage' => 85.0,
            'warning_percentage' => 80.0,
            'critical_percentage' => 90.0,
            'state' => 'warning',
        ]);
        $this->app->instance(ServerDiskUsageMonitor::class, $monitor);

        $this->actingAs($admin)
            ->get(route('admin.storage.index'))
            ->assertOk()
            ->assertSee('Monitoring disk VPS')
            ->assertSee('Peringatan · disk VPS hampir penuh')
            ->assertSee('85.0%')
            ->assertSee('15.00 GiB')
            ->assertSee('Berbeda dari kuota upload internal aplikasi');
    }

    public function test_super_admin_can_update_capacity_and_change_is_audited(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);

        $this->actingAs($admin)
            ->put(route('admin.storage.update'), [
                'quota_gib' => '10.5',
                'reason' => 'Penyesuaian kapasitas dokumentasi semester baru',
            ])
            ->assertRedirect(route('admin.storage.index'))
            ->assertSessionHas('status', 'Kapasitas penyimpanan berhasil diperbarui.');

        $quota = MediaStorageQuota::query()
            ->where('scope_key', 'application')
            ->firstOrFail();

        $this->assertSame((int) (10.5 * self::GIB), (int) $quota->quota_bytes);

        $this->assertDatabaseHas('storage_quota_histories', [
            'actor_user_id' => $admin->getKey(),
            'actor_name' => $admin->name,
            'previous_quota_bytes' => 8 * self::GIB,
            'new_quota_bytes' => (int) (10.5 * self::GIB),
            'reason' => 'Penyesuaian kapasitas dokumentasi semester baru',
        ]);
    }

    public function test_capacity_cannot_be_lowered_below_used_plus_reserved_bytes(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);

        DB::table('media_storage_quotas')
            ->where('scope_key', 'application')
            ->update([
                'used_bytes' => 100 * 1_048_576,
                'reserved_bytes' => 30 * 1_048_576,
            ]);

        $this->actingAs($admin)
            ->from(route('admin.storage.index'))
            ->put(route('admin.storage.update'), [
                'quota_gib' => '0.1',
                'reason' => 'Menguji pembatasan kapasitas',
            ])
            ->assertRedirect(route('admin.storage.index'))
            ->assertSessionHasErrors('quota_gib');

        $this->assertDatabaseHas('media_storage_quotas', [
            'scope_key' => 'application',
            'quota_bytes' => 8 * self::GIB,
            'used_bytes' => 100 * 1_048_576,
            'reserved_bytes' => 30 * 1_048_576,
        ]);

        $this->assertDatabaseCount('storage_quota_histories', 0);
    }

    public function test_capacity_warning_is_critical_at_ninety_percent(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);

        DB::table('media_storage_quotas')
            ->where('scope_key', 'application')
            ->update([
                'used_bytes' => (int) ceil(8 * self::GIB * 0.9),
                'reserved_bytes' => 0,
            ]);

        $this->actingAs($admin)
            ->get(route('admin.storage.index'))
            ->assertOk()
            ->assertSee('Kritis · kapasitas hampir penuh');
    }

    public function test_storage_quota_history_is_append_only(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);

        $this->actingAs($admin)
            ->put(route('admin.storage.update'), [
                'quota_gib' => '9',
                'reason' => 'Pengujian catatan audit kuota',
            ])
            ->assertRedirect(route('admin.storage.index'));

        $history = StorageQuotaHistory::query()->firstOrFail();

        $this->expectException(QueryException::class);

        DB::table('storage_quota_histories')
            ->where('id', $history->getKey())
            ->update(['reason' => 'Catatan diubah']);
    }

    private function accountWithRole(string $role): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'username' => Str::lower(Str::random(12)),
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $user->assignRole($role);

        return $user;
    }
}
