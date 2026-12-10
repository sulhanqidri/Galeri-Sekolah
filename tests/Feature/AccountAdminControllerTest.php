<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountActivationService;
use App\Services\SchoolIdentityVerificationService;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountAdminControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_without_view_permission_cannot_open_account_list(): void
    {
        $teacher = $this->activeTeacher();

        $this->actingAs($teacher)
            ->get(route('admin.accounts.index'))
            ->assertForbidden();
    }

    public function test_user_without_create_permission_cannot_provision_account(): void
    {
        $teacher = $this->activeTeacher();
        $before = User::query()->count();

        $this->actingAs($teacher)
            ->post(route('admin.accounts.store'), [
                'name' => 'Akun Tidak Sah',
            ])
            ->assertForbidden();

        $this->assertSame($before, User::query()->count());
    }

    public function test_suspended_account_after_identity_revocation_can_show_resubmission_form(): void
    {
        $admin = $this->superAdmin();
        $subject = $this->pendingUser('Guru yang Dipulihkan');

        $subject->forceFill([
            'username' => 'revokedteacher'.$subject->id,
            'account_status' => 'suspended',
            'activated_at' => now(),
        ])->save();

        DB::table('school_identity_verifications')->insert([
            [
                'user_id' => $subject->id,
                'identity_type' => 'teacher',
                'status' => 'verified',
                'verification_method' => 'school_register',
                'submitted_by_user_id' => $admin->id,
                'reviewed_by_user_id' => $admin->id,
                'reviewed_at' => now(),
                'created_at' => now()->subMinute(),
            ],
            [
                'user_id' => $subject->id,
                'identity_type' => 'teacher',
                'status' => 'revoked',
                'verification_method' => 'school_register',
                'submitted_by_user_id' => null,
                'reviewed_by_user_id' => $admin->id,
                'reviewed_at' => now(),
                'created_at' => now(),
            ],
        ]);

        DB::table('account_status_events')->insert([
            'user_id' => $subject->id,
            'old_status' => 'active',
            'new_status' => 'suspended',
            'reason_code' => 'school_identity_revoked_no_roles',
            'actor_user_id' => $admin->id,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.accounts.show', $subject))
            ->assertOk()
            ->assertSee('Guru yang Dipulihkan')
            ->assertSee('Ajukan verifikasi guru');
    }

    public function test_account_routes_use_public_ulids_instead_of_internal_numeric_ids(): void
    {
        $admin = $this->superAdmin();
        $subject = $this->pendingUser('Akun dengan ID Publik');

        $this->assertMatchesRegularExpression(
            '/\\A[0-9A-HJKMNP-TV-Z]{26}\\z/',
            $subject->public_id
        );

        $publicUrl = route('admin.accounts.show', $subject);

        $this->assertStringEndsWith('/admin/accounts/'.$subject->public_id, $publicUrl);

        $this->actingAs($admin)
            ->get($publicUrl)
            ->assertOk()
            ->assertSee('Akun dengan ID Publik');

        $this->get('/admin/accounts/'.$subject->getKey())
            ->assertNotFound();
    }

    public function test_account_import_reports_the_number_of_created_accounts(): void
    {
        $admin = $this->superAdmin();
        $file = UploadedFile::fake()->createWithContent(
            'accounts.csv',
            "name,email,account_type\r\nGuru Import,guru-import@example.test,teacher\r\n"
        );

        $response = $this->actingAs($admin)
            ->post(route('admin.accounts.import.store'), [
                'file' => $file,
            ]);

        $response->assertOk()
            ->assertHeader('X-Import-Count', '1')
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $user = User::query()
            ->where('email', 'guru-import@example.test')
            ->firstOrFail();

        $this->assertSame('pending', $user->account_status);

        $this->assertDatabaseHas('school_identity_verifications', [
            'user_id' => $user->id,
            'identity_type' => 'teacher',
            'status' => 'pending',
        ]);
    }

    public function test_reuploading_the_same_import_batch_does_not_create_duplicate_accounts(): void
    {
        $admin = $this->superAdmin();
        $csv = "name,email,account_type\r\nGuru Batch,guru-batch@example.test,teacher\r\nSiswa Batch,siswa-batch@example.test,student\r\n";

        $firstUpload = UploadedFile::fake()->createWithContent('accounts.csv', $csv);

        $this->actingAs($admin)
            ->post(route('admin.accounts.import.store'), [
                'file' => $firstUpload,
            ])
            ->assertOk()
            ->assertHeader('X-Import-Count', '2');

        $beforeRetry = User::query()
            ->whereIn('email', [
                'guru-batch@example.test',
                'siswa-batch@example.test',
            ])
            ->count();

        $retryUpload = UploadedFile::fake()->createWithContent('accounts-renamed.csv', $csv);

        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('admin.accounts.import.store'), [
                'file' => $retryUpload,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $afterRetry = User::query()
            ->whereIn('email', [
                'guru-batch@example.test',
                'siswa-batch@example.test',
            ])
            ->count();

        $this->assertSame(2, $beforeRetry);
        $this->assertSame($beforeRetry, $afterRetry);
    }

    public function test_import_blocks_a_previously_imported_identity_without_email(): void
    {
        $admin = $this->superAdmin();
        $existing = $this->pendingUser('Guru Tanpa Email');
        $existing->forceFill(['email' => null])->save();

        app(SchoolIdentityVerificationService::class)->submit(
            $existing,
            $admin,
            'teacher',
            'school_register'
        );

        $before = User::query()->count();
        $file = UploadedFile::fake()->createWithContent(
            'accounts.csv',
            "name,email,account_type\r\nGuru Tanpa Email,,teacher\r\n"
        );

        $this->withHeaders(['Accept' => 'application/json'])
            ->actingAs($admin)
            ->post(route('admin.accounts.import.store'), [
                'file' => $file,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame($before, User::query()->count());
    }

    public function test_super_admin_can_open_account_list_and_detail(): void
    {
        $admin = $this->superAdmin();
        $subject = $this->pendingUser('Pengguna Detail');

        $this->actingAs($admin)
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertSee('Manajemen Akun')
            ->assertSee('Pengguna Detail')
            ->assertSee('Hasil diperbarui otomatis saat mengetik.')
            ->assertSee('requestSubmit', false);

        $this->get(route('admin.accounts.show', $subject))
            ->assertOk()
            ->assertSee('Detail Akun')
            ->assertSee('Pengguna Detail')
            ->assertSee('Riwayat verifikasi identitas');
    }

    public function test_super_admin_provision_response_displays_token_without_session_storage(): void
    {
        $admin = $this->superAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.accounts.store'), [
                'name' => 'Guru Baru',
                'email' => 'guru-baru@example.test',
            ]);

        $response->assertOk()
            ->assertViewIs('admin.accounts.activation-token')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSessionMissing('token')
            ->assertSessionMissing('activation_token');

        $this->assertMatchesRegularExpression(
            '/<textarea[^>]*id="activation-token"[^>]*>\s*([a-f0-9]{64})\s*<\/textarea>/s',
            $response->getContent()
        );

        preg_match(
            '/<textarea[^>]*id="activation-token"[^>]*>\s*([a-f0-9]{64})\s*<\/textarea>/s',
            $response->getContent(),
            $matches
        );

        $this->assertNotEmpty($matches[1] ?? null);
        $plainToken = $matches[1];

        $user = User::query()->where('email', 'guru-baru@example.test')->firstOrFail();

        $this->assertSame('pending', $user->account_status);
        $this->assertNull($user->username);

        $this->assertDatabaseHas('account_activation_tokens', [
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainToken),
            'issued_by_user_id' => $admin->id,
        ]);

        $this->assertDatabaseMissing('account_activation_tokens', [
            'user_id' => $user->id,
            'token_hash' => $plainToken,
        ]);
    }

    public function test_reissuing_activation_token_invalidates_previous_token(): void
    {
        $admin = $this->superAdmin();
        $subject = $this->pendingUser('Pengguna Token');

        $activation = app(AccountActivationService::class);
        $oldToken = $activation->issue($subject, (int) $admin->id);

        $response = $this->actingAs($admin)
            ->post(route('admin.accounts.activation-token', $subject));

        $response->assertOk()
            ->assertViewIs('admin.accounts.activation-token')
            ->assertHeader('Cache-Control', 'no-store, private');

        preg_match(
            '/<textarea[^>]*id="activation-token"[^>]*>\s*([a-f0-9]{64})\s*<\/textarea>/s',
            $response->getContent(),
            $matches
        );

        $this->assertNotEmpty($matches[1] ?? null);
        $newToken = $matches[1];

        $this->assertNotSame($oldToken, $newToken);

        $this->assertDatabaseHas('account_activation_tokens', [
            'user_id' => $subject->id,
            'token_hash' => hash('sha256', $oldToken),
        ]);

        $oldRecord = DB::table('account_activation_tokens')
            ->where('token_hash', hash('sha256', $oldToken))
            ->first();

        $this->assertNotNull($oldRecord->invalidated_at);

        $this->assertDatabaseHas('account_activation_tokens', [
            'user_id' => $subject->id,
            'token_hash' => hash('sha256', $newToken),
            'invalidated_at' => null,
        ]);
    }

    public function test_authorized_reviewer_can_approve_identity_through_admin_route(): void
    {
        $admin = $this->superAdmin();
        $reviewer = $this->activeTeacher();
        $reviewer->givePermissionTo(
            PermissionNames::USERS_VERIFY_SCHOOL_IDENTITY
        );

        $subject = $this->pendingUser('Calon Guru');

        app(SchoolIdentityVerificationService::class)->submit(
            $subject,
            $admin,
            'teacher',
            'school_register'
        );

        $this->actingAs($reviewer)
            ->post(route('admin.accounts.identity.review', $subject), [
                'identity_type' => 'teacher',
                'decision' => 'verified',
                'verification_method' => 'school_register',
            ])
            ->assertRedirect(route('admin.accounts.show', $subject));

        $this->assertTrue($subject->fresh()->hasRole(RoleNames::TEACHER));

        $this->assertDatabaseHas('school_identity_verifications', [
            'user_id' => $subject->id,
            'identity_type' => 'teacher',
            'status' => 'verified',
            'reviewed_by_user_id' => $reviewer->id,
        ]);

        $this->assertDatabaseHas('user_role_assignment_events', [
            'user_id' => $subject->id,
            'event_type' => 'granted',
            'actor_user_id' => $reviewer->id,
            'reason_code' => 'school_identity_verified',
        ]);
    }

    public function test_reviewer_without_verification_permission_gets_forbidden(): void
    {
        $admin = $this->superAdmin();
        $reviewer = $this->activeTeacher();
        $subject = $this->pendingUser('Calon Siswa');

        app(SchoolIdentityVerificationService::class)->submit(
            $subject,
            $admin,
            'student',
            'school_register'
        );

        $this->actingAs($reviewer)
            ->post(route('admin.accounts.identity.review', $subject), [
                'identity_type' => 'student',
                'decision' => 'verified',
                'verification_method' => 'school_register',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('school_identity_verifications', [
            'user_id' => $subject->id,
            'identity_type' => 'student',
            'status' => 'verified',
        ]);

        $this->assertFalse($subject->fresh()->hasRole(RoleNames::STUDENT));
    }

    private function superAdmin(): User
    {
        $user = $this->pendingUser();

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
        $user = $this->pendingUser();

        $user->forceFill([
            'username' => 'teacher'.$user->id,
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $user->assignRole(RoleNames::TEACHER);

        return $user->fresh();
    }

    private function pendingUser(string $name = 'Pengguna Testing'): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'account_status' => 'pending',
            'activated_at' => null,
        ]);

        $user->forceFill([
            'username' => null,
            'account_status' => 'pending',
            'activated_at' => null,
        ])->save();

        return $user->fresh();
    }
}
