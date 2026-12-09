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
            throw new RuntimeException('The events catalogue requires PostgreSQL.');
        }

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->string('status', 16)->default('draft');
            $table->string('visibility', 16)->default('internal');
            $table->foreignId('created_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'starts_at'], 'events_status_starts_at_idx');
            $table->index(['visibility', 'status'], 'events_visibility_status_idx');
        });

        DB::statement("
            ALTER TABLE public.events
            ADD CONSTRAINT events_status_check
            CHECK (status IN ('draft', 'open', 'closed', 'archived'))
        ");

        DB::statement("
            ALTER TABLE public.events
            ADD CONSTRAINT events_visibility_check
            CHECK (visibility IN ('internal', 'public'))
        ");

        DB::statement("
            ALTER TABLE public.events
            ADD CONSTRAINT events_date_order_check
            CHECK (starts_at IS NULL OR ends_at IS NULL OR ends_at >= starts_at)
        ");

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app') THEN
                    GRANT SELECT, INSERT, UPDATE ON TABLE public.events TO galeri_app;
                    GRANT USAGE, SELECT ON SEQUENCE public.events_id_seq TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
