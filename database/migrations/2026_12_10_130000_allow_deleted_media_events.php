<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('
            ALTER TABLE public.media_events
            DROP CONSTRAINT IF EXISTS media_events_type_check
        ');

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
                    'metadata_updated',
                    'deleted'
                )
            )
        ");
    }

    public function down(): void
    {
        if (DB::table('media_events')->where('event_type', 'deleted')->exists()) {
            throw new RuntimeException(
                'Cannot revert media_events_type_check while deleted audit events exist.'
            );
        }

        DB::statement('
            ALTER TABLE public.media_events
            DROP CONSTRAINT IF EXISTS media_events_type_check
        ');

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
    }
};
