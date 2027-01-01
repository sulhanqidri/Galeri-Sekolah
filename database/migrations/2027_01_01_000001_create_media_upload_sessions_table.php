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
            throw new RuntimeException('Media upload sessions require PostgreSQL.');
        }

        Schema::create('media_upload_sessions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('uploaded_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('event_id')
                ->constrained('events')
                ->restrictOnDelete();

            $table->foreignId('album_id')
                ->constrained('albums')
                ->restrictOnDelete();

            $table->foreignId('reservation_id')
                ->unique()
                ->constrained('media_upload_reservations')
                ->restrictOnDelete();

            $table->foreignId('media_id')
                ->nullable()
                ->constrained('media')
                ->restrictOnDelete();

            $table->string('idempotency_key', 64);
            $table->string('original_filename', 255);
            $table->string('client_mime_type', 127);
            $table->bigInteger('expected_size_bytes');
            $table->integer('chunk_size_bytes');
            $table->integer('total_chunks');
            $table->jsonb('received_chunks')->default('[]');
            $table->string('status', 16)->default('uploading');
            $table->timestampTz('expires_at');
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->unique(
                ['uploaded_by_user_id', 'idempotency_key'],
                'media_upload_sessions_uploader_idempotency_unique'
            );
            $table->index(
                ['status', 'expires_at'],
                'media_upload_sessions_expiry_idx'
            );
            $table->index(
                ['album_id', 'created_at'],
                'media_upload_sessions_album_created_idx'
            );
        });

        DB::statement("
            ALTER TABLE public.media_upload_sessions
            ADD CONSTRAINT media_upload_sessions_size_check
            CHECK (
                expected_size_bytes > 0
                AND chunk_size_bytes > 0
                AND total_chunks > 0
            )
        ");

        DB::statement("
            ALTER TABLE public.media_upload_sessions
            ADD CONSTRAINT media_upload_sessions_status_check
            CHECK (status IN ('uploading', 'finalizing', 'completed', 'failed', 'expired'))
        ");

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app'
                ) THEN
                    REVOKE ALL PRIVILEGES
                        ON TABLE public.media_upload_sessions
                        FROM galeri_app;

                    GRANT SELECT, INSERT, UPDATE, DELETE
                        ON TABLE public.media_upload_sessions
                        TO galeri_app;

                    REVOKE ALL PRIVILEGES
                        ON SEQUENCE public.media_upload_sessions_id_seq
                        FROM galeri_app;

                    GRANT USAGE, SELECT
                        ON SEQUENCE public.media_upload_sessions_id_seq
                        TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('media_upload_sessions');
    }
};
