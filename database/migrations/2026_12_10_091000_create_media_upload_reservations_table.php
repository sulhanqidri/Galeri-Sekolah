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
            throw new RuntimeException(
                'Media upload reservations require PostgreSQL.'
            );
        }

        Schema::create('media_upload_reservations', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('uploaded_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('album_id')
                ->constrained('albums')
                ->restrictOnDelete();

            $table->foreignId('media_id')
                ->nullable()
                ->unique()
                ->constrained('media')
                ->restrictOnDelete();

            $table->string('idempotency_key', 64)->nullable();

            $table->string('status', 16)->default('reserved');

            $table->bigInteger('original_size_bytes');
            $table->bigInteger('reserved_bytes');

            $table->string('original_path', 512)->nullable()->unique();

            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('finalized_at')->nullable();

            $table->string('release_reason_code', 64)->nullable();

            $table->timestampsTz();

            $table->unique(
                ['uploaded_by_user_id', 'idempotency_key'],
                'media_upload_reservations_idempotency_unique'
            );

            $table->index(
                ['status', 'expires_at'],
                'media_upload_reservations_expiry_idx'
            );

            $table->index(
                ['uploaded_by_user_id', 'created_at'],
                'media_upload_reservations_uploader_idx'
            );
        });

        DB::statement("
            ALTER TABLE public.media_upload_reservations
            ADD CONSTRAINT media_upload_reservations_status_check
            CHECK (
                status IN (
                    'reserved',
                    'processing',
                    'committed',
                    'released',
                    'expired'
                )
            )
        ");

        DB::statement("
            ALTER TABLE public.media_upload_reservations
            ADD CONSTRAINT media_upload_reservations_size_check
            CHECK (
                original_size_bytes > 0
                AND reserved_bytes >= original_size_bytes
            )
        ");

        DB::statement("
            ALTER TABLE public.media_upload_reservations
            ADD CONSTRAINT media_upload_reservations_state_check
            CHECK (
                (
                    status = 'reserved'
                    AND media_id IS NULL
                    AND expires_at IS NOT NULL
                    AND finalized_at IS NULL
                )
                OR (
                    status = 'processing'
                    AND media_id IS NOT NULL
                    AND expires_at IS NULL
                    AND finalized_at IS NULL
                )
                OR (
                    status = 'committed'
                    AND media_id IS NOT NULL
                    AND finalized_at IS NOT NULL
                )
                OR (
                    status IN ('released', 'expired')
                    AND finalized_at IS NOT NULL
                )
            )
        ");

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app'
                ) THEN
                    REVOKE ALL PRIVILEGES
                        ON TABLE public.media_upload_reservations
                        FROM galeri_app;

                    GRANT SELECT, INSERT, UPDATE
                        ON TABLE public.media_upload_reservations
                        TO galeri_app;

                    REVOKE ALL PRIVILEGES
                        ON SEQUENCE public.media_upload_reservations_id_seq
                        FROM galeri_app;

                    GRANT USAGE, SELECT
                        ON SEQUENCE public.media_upload_reservations_id_seq
                        TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('media_upload_reservations');
    }
};
