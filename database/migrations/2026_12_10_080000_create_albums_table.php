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
            throw new RuntimeException('The album catalogue requires PostgreSQL.');
        }

        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('event_id')
                ->constrained('events')
                ->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('status', 16)->default('draft');
            $table->foreignId('created_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(
                ['event_id', 'status', 'created_at'],
                'albums_event_status_created_idx'
            );
        });

        DB::statement("
            ALTER TABLE public.albums
            ADD CONSTRAINT albums_status_check
            CHECK (status IN ('draft', 'open', 'closed', 'archived'))
        ");

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app') THEN
                    GRANT SELECT, INSERT, UPDATE ON TABLE public.albums TO galeri_app;
                    GRANT USAGE, SELECT ON SEQUENCE public.albums_id_seq TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('albums');
    }
};
