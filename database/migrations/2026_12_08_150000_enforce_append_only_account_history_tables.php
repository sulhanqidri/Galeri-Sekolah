<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = [
        'school_identity_verifications',
        'account_status_events',
        'user_role_assignment_events',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'Append-only account history triggers require PostgreSQL.'
            );
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.reject_account_history_mutation()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $function$
            BEGIN
                RAISE EXCEPTION
                    'Table % is append-only; operation % is forbidden',
                    TG_TABLE_NAME,
                    TG_OP
                    USING ERRCODE = '55000';

                RETURN NULL;
            END;
            $function$;
        SQL);

        foreach (self::TABLES as $table) {
            DB::unprepared("
                CREATE TRIGGER {$table}_reject_update_delete
                BEFORE UPDATE OR DELETE ON public.{$table}
                FOR EACH ROW
                EXECUTE FUNCTION public.reject_account_history_mutation()
            ");

            DB::unprepared("
                CREATE TRIGGER {$table}_reject_truncate
                BEFORE TRUNCATE ON public.{$table}
                FOR EACH STATEMENT
                EXECUTE FUNCTION public.reject_account_history_mutation()
            ");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::unprepared("
                DROP TRIGGER IF EXISTS {$table}_reject_update_delete
                ON public.{$table}
            ");

            DB::unprepared("
                DROP TRIGGER IF EXISTS {$table}_reject_truncate
                ON public.{$table}
            ");
        }

        DB::unprepared(
            'DROP FUNCTION IF EXISTS public.reject_account_history_mutation()'
        );
    }
};
