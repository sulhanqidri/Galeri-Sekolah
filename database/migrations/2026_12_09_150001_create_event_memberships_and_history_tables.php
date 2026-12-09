<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Event memberships require PostgreSQL.');
        }

        Schema::create('event_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')
                ->constrained('events')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('membership_role', 20);
            $table->string('status', 16)->default('active');
            $table->foreignId('assigned_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampTz('assigned_at')->useCurrent();
            $table->timestampTz('revoked_at')->nullable();
            $table->foreignId('revoked_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['event_id', 'user_id'], 'event_memberships_event_user_unique');
            $table->index(
                ['event_id', 'status', 'membership_role'],
                'event_memberships_event_status_role_idx'
            );
            $table->index(
                ['user_id', 'status'],
                'event_memberships_user_status_idx'
            );
        });

        Schema::create('event_membership_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')
                ->constrained('events')
                ->restrictOnDelete();
            $table->foreignId('event_membership_id')
                ->constrained('event_memberships')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('old_role', 20)->nullable();
            $table->string('new_role', 20)->nullable();
            $table->string('old_status', 16)->nullable();
            $table->string('new_status', 16);
            $table->string('reason_code', 64);
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(
                ['event_id', 'id'],
                'event_membership_events_event_history_idx'
            );
            $table->index(
                ['user_id', 'id'],
                'event_membership_events_user_history_idx'
            );
            $table->index(
                ['actor_user_id', 'id'],
                'event_membership_events_actor_history_idx'
            );
        });

        DB::statement("
            ALTER TABLE public.event_memberships
            ADD CONSTRAINT event_memberships_role_check
            CHECK (membership_role IN ('manager', 'contributor'))
        ");

        DB::statement("
            ALTER TABLE public.event_memberships
            ADD CONSTRAINT event_memberships_status_check
            CHECK (status IN ('active', 'revoked'))
        ");

        DB::statement("
            ALTER TABLE public.event_memberships
            ADD CONSTRAINT event_memberships_revocation_state_check
            CHECK (
                (status = 'active' AND revoked_at IS NULL AND revoked_by_user_id IS NULL)
                OR
                (status = 'revoked' AND revoked_at IS NOT NULL)
            )
        ");

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app') THEN
                    GRANT SELECT, INSERT, UPDATE ON TABLE public.event_memberships TO galeri_app;
                    GRANT SELECT, INSERT ON TABLE public.event_membership_events TO galeri_app;
                    GRANT USAGE, SELECT ON SEQUENCE public.event_memberships_id_seq TO galeri_app;
                    GRANT USAGE, SELECT ON SEQUENCE public.event_membership_events_id_seq TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('event_membership_events');
        Schema::dropIfExists('event_memberships');
    }
};
