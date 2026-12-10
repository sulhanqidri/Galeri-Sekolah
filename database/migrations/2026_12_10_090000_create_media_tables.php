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
            throw new RuntimeException('Media storage requires PostgreSQL.');
        }

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            $table->foreignId('album_id')
                ->constrained('albums')
                ->restrictOnDelete();

            $table->foreignId('uploaded_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('media_type', 12);

            $table->string('original_disk', 32)->default('local');
            $table->string('original_path', 512)->unique();
            $table->string('original_filename', 255);
            $table->string('original_mime_type', 127);
            $table->bigInteger('original_size_bytes');

            $table->string('processing_status', 16)->default('pending');
            $table->string('moderation_status', 16)->default('pending');
            $table->string('publication_status', 16)->default('unpublished');

            $table->string('title', 180)->nullable();
            $table->text('caption')->nullable();

            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->bigInteger('duration_milliseconds')->nullable();

            $table->string('thumbnail_disk', 32)->nullable();
            $table->string('thumbnail_path', 512)->nullable();

            $table->string('web_disk', 32)->nullable();
            $table->string('web_path', 512)->nullable();
            $table->string('web_mime_type', 127)->nullable();

            $table->string('poster_disk', 32)->nullable();
            $table->string('poster_path', 512)->nullable();

            $table->bigInteger('derived_size_bytes')->default(0);
            $table->smallInteger('processing_attempts')->default(0);
            $table->string('processing_error_code', 64)->nullable();
            $table->timestampTz('processed_at')->nullable();

            $table->foreignId('reviewed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('reviewed_at')->nullable();

            $table->foreignId('published_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('published_at')->nullable();

            $table->timestampsTz();

            $table->index(
                ['album_id', 'created_at'],
                'media_album_created_idx'
            );

            $table->index(
                ['uploaded_by_user_id', 'created_at'],
                'media_uploader_created_idx'
            );

            $table->index(
                ['processing_status', 'created_at'],
                'media_processing_status_idx'
            );

            $table->index(
                ['moderation_status', 'publication_status', 'created_at'],
                'media_moderation_publication_idx'
            );
        });

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_type_check
            CHECK (media_type IN ('image', 'video'))
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_processing_status_check
            CHECK (processing_status IN ('pending', 'processing', 'ready', 'failed'))
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_moderation_status_check
            CHECK (moderation_status IN ('pending', 'approved', 'rejected'))
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_publication_status_check
            CHECK (publication_status IN ('unpublished', 'published'))
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_original_size_check
            CHECK (original_size_bytes > 0)
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_derived_size_check
            CHECK (derived_size_bytes >= 0)
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_dimensions_check
            CHECK (
                (width IS NULL OR width > 0)
                AND (height IS NULL OR height > 0)
                AND (duration_milliseconds IS NULL OR duration_milliseconds >= 0)
            )
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_publication_requires_approval_check
            CHECK (
                publication_status <> 'published'
                OR (
                    processing_status = 'ready'
                    AND moderation_status = 'approved'
                )
            )
        ");

        DB::statement("
            ALTER TABLE public.media
            ADD CONSTRAINT media_rejected_unpublished_check
            CHECK (
                moderation_status <> 'rejected'
                OR publication_status = 'unpublished'
            )
        ");

        Schema::create('media_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('media_id')
                ->constrained('media')
                ->restrictOnDelete();

            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('event_type', 32);

            $table->string('from_processing_status', 16)->nullable();
            $table->string('to_processing_status', 16)->nullable();

            $table->string('from_moderation_status', 16)->nullable();
            $table->string('to_moderation_status', 16)->nullable();

            $table->string('from_publication_status', 16)->nullable();
            $table->string('to_publication_status', 16)->nullable();

            $table->string('reason_code', 64)->nullable();
            $table->jsonb('details')->nullable();

            $table->timestampTz('created_at')->useCurrent();

            $table->index(
                ['media_id', 'id'],
                'media_events_media_history_idx'
            );

            $table->index(
                ['actor_user_id', 'id'],
                'media_events_actor_history_idx'
            );
        });

        DB::statement("
            ALTER TABLE public.media_events
            ADD CONSTRAINT media_events_type_check
            CHECK (
                event_type IN (
                    'uploaded',
                    'processing_started',
                    'processing_completed',
                    'processing_failed',
                    'approved',
                    'rejected',
                    'published',
                    'unpublished',
                    'metadata_updated'
                )
            )
        ");

        Schema::create('media_storage_quotas', function (Blueprint $table) {
            $table->string('scope_key', 32)->primary();

            $table->bigInteger('quota_bytes');
            $table->bigInteger('used_bytes')->default(0);
            $table->bigInteger('reserved_bytes')->default(0);

            $table->timestampsTz();
        });

        DB::statement("
            ALTER TABLE public.media_storage_quotas
            ADD CONSTRAINT media_storage_quotas_bytes_check
            CHECK (
                quota_bytes > 0
                AND used_bytes >= 0
                AND reserved_bytes >= 0
                AND used_bytes + reserved_bytes <= quota_bytes
            )
        ");

        DB::table('media_storage_quotas')->insert([
            'scope_key' => 'application',
            'quota_bytes' => 8589934592,
            'used_bytes' => 0,
            'reserved_bytes' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER media_events_reject_update_delete
            BEFORE UPDATE OR DELETE ON public.media_events
            FOR EACH ROW
            EXECUTE FUNCTION public.reject_account_history_mutation()
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER media_events_reject_truncate
            BEFORE TRUNCATE ON public.media_events
            FOR EACH STATEMENT
            EXECUTE FUNCTION public.reject_account_history_mutation()
        SQL);

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app'
                ) THEN
                    REVOKE ALL PRIVILEGES ON TABLE
                        public.media,
                        public.media_events,
                        public.media_storage_quotas
                    FROM galeri_app;

                    GRANT SELECT, INSERT, UPDATE
                        ON TABLE public.media TO galeri_app;

                    GRANT SELECT, INSERT
                        ON TABLE public.media_events TO galeri_app;

                    GRANT SELECT, UPDATE
                        ON TABLE public.media_storage_quotas TO galeri_app;

                    REVOKE ALL PRIVILEGES ON SEQUENCE
                        public.media_id_seq,
                        public.media_events_id_seq
                    FROM galeri_app;

                    GRANT USAGE, SELECT ON SEQUENCE
                        public.media_id_seq,
                        public.media_events_id_seq
                    TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('media_events');
        Schema::dropIfExists('media_storage_quotas');
        Schema::dropIfExists('media');
    }
};
