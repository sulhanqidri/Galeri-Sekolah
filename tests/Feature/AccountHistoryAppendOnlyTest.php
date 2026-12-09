<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountHistoryAppendOnlyTest extends TestCase
{
    use RefreshDatabase;

    private array $historyRows = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $subject = User::factory()->create();
        $actor = User::factory()->create();

        $role = Role::findByName(RoleNames::TEACHER, 'web');

        $this->historyRows = [
            'school_identity_verifications' => DB::table(
                'school_identity_verifications'
            )->insertGetId([
                'user_id' => $subject->id,
                'identity_type' => 'teacher',
                'status' => 'pending',
                'verification_method' => 'school_register',
                'submitted_by_user_id' => $actor->id,
                'reviewed_by_user_id' => null,
                'reviewed_at' => null,
                'created_at' => now(),
            ]),

            'account_status_events' => DB::table(
                'account_status_events'
            )->insertGetId([
                'user_id' => $subject->id,
                'old_status' => null,
                'new_status' => 'pending',
                'reason_code' => 'test_provisioned',
                'actor_user_id' => $actor->id,
                'created_at' => now(),
            ]),

            'user_role_assignment_events' => DB::table(
                'user_role_assignment_events'
            )->insertGetId([
                'user_id' => $subject->id,
                'role_id' => $role->id,
                'event_type' => 'granted',
                'actor_user_id' => $actor->id,
                'reason_code' => 'test_verified',
                'created_at' => now(),
            ]),
        ];
    }

    public function test_all_history_tables_reject_update_and_delete(): void
    {
        foreach ($this->historyRows as $table => $id) {
            $this->assertMutationRejected(function () use ($table, $id): void {
                DB::table($table)
                    ->where('id', $id)
                    ->update(['created_at' => now()->addSecond()]);
            }, "{$table} UPDATE");

            $this->assertMutationRejected(function () use ($table, $id): void {
                DB::table($table)
                    ->where('id', $id)
                    ->delete();
            }, "{$table} DELETE");
        }
    }

    public function test_all_history_tables_reject_truncate(): void
    {
        foreach (array_keys($this->historyRows) as $table) {
            $this->assertMutationRejected(function () use ($table): void {
                DB::statement("TRUNCATE TABLE public.{$table}");
            }, "{$table} TRUNCATE");
        }
    }

    public function test_all_history_tables_accept_new_insertions(): void
    {
        foreach ($this->historyRows as $table => $id) {
            $this->assertGreaterThan(0, $id);
            $this->assertDatabaseHas($table, ['id' => $id]);
        }
    }

    private function assertMutationRejected(
        callable $mutation,
        string $description
    ): void {
        try {
            DB::transaction(fn () => $mutation());

            $this->fail(
                "{$description} seharusnya ditolak oleh trigger PostgreSQL."
            );
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? null;

            $this->assertSame(
                '55000',
                $sqlState,
                "{$description} ditolak, tetapi bukan oleh proteksi append-only yang diharapkan."
            );
        }
    }
}
