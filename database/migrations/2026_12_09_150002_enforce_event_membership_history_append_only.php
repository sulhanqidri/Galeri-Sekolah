<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'Event membership append-only enforcement requires PostgreSQL.'
            );
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER event_membership_events_reject_update_delete
            BEFORE UPDATE OR DELETE ON public.event_membership_events
            FOR EACH ROW
            EXECUTE FUNCTION public.reject_account_history_mutation()
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER event_membership_events_reject_truncate
            BEFORE TRUNCATE ON public.event_membership_events
            FOR EACH STATEMENT
            EXECUTE FUNCTION public.reject_account_history_mutation()
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(
            'DROP TRIGGER IF EXISTS event_membership_events_reject_update_delete
             ON public.event_membership_events'
        );

        DB::unprepared(
            'DROP TRIGGER IF EXISTS event_membership_events_reject_truncate
             ON public.event_membership_events'
        );
    }
};
