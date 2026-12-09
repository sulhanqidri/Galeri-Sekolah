<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountHistorySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_history_tables_have_append_only_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('school_identity_verifications', [
            'id',
            'user_id',
            'identity_type',
            'status',
            'verification_method',
            'submitted_by_user_id',
            'reviewed_by_user_id',
            'reviewed_at',
            'created_at',
        ]));

        $this->assertTrue(Schema::hasColumns('account_status_events', [
            'id',
            'user_id',
            'old_status',
            'new_status',
            'reason_code',
            'actor_user_id',
            'created_at',
        ]));

        $this->assertTrue(Schema::hasColumns('user_role_assignment_events', [
            'id',
            'user_id',
            'role_id',
            'event_type',
            'actor_user_id',
            'reason_code',
            'created_at',
        ]));

        $this->assertFalse(
            Schema::hasColumn('school_identity_verifications', 'updated_at')
        );
        $this->assertFalse(
            Schema::hasColumn('account_status_events', 'updated_at')
        );
        $this->assertFalse(
            Schema::hasColumn('user_role_assignment_events', 'updated_at')
        );
    }
}
