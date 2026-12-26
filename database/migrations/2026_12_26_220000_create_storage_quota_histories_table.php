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
                'Storage quota history requires PostgreSQL.'
            );
        }

        Schema::create('storage_quota_histories', function (Blueprint $table) {
            $table->id();
            // Historical identifier only: an FK SET NULL would mutate this append-only row.
            $table->unsignedBigInteger('actor_user_id')->nullable();

            // Keep a snapshot so the audit record remains readable if the account is deleted.
            $table->string('actor_name', 255);
            $table->bigInteger('previous_quota_bytes');
            $table->bigInteger('new_quota_bytes');
            $table->string('reason', 500);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['created_at', 'id'], 'storage_quota_histories_created_idx');
            $table->index('actor_user_id', 'storage_quota_histories_actor_idx');
        });

        DB::statement('
            ALTER TABLE public.storage_quota_histories
            ADD CONSTRAINT storage_quota_history_positive_values_check
            CHECK (
                previous_quota_bytes > 0
                AND new_quota_bytes > 0
                AND previous_quota_bytes <> new_quota_bytes
            )
        ');

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER storage_quota_histories_reject_update_delete
            BEFORE UPDATE OR DELETE ON public.storage_quota_histories
            FOR EACH ROW
            EXECUTE FUNCTION public.reject_account_history_mutation()
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER storage_quota_histories_reject_truncate
            BEFORE TRUNCATE ON public.storage_quota_histories
            FOR EACH STATEMENT
            EXECUTE FUNCTION public.reject_account_history_mutation()
        SQL);

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app'
                ) THEN
                    REVOKE ALL PRIVILEGES
                        ON TABLE public.storage_quota_histories
                        FROM galeri_app;

                    GRANT SELECT, INSERT
                        ON TABLE public.storage_quota_histories
                        TO galeri_app;

                    REVOKE ALL PRIVILEGES
                        ON SEQUENCE public.storage_quota_histories_id_seq
                        FROM galeri_app;

                    GRANT USAGE, SELECT
                        ON SEQUENCE public.storage_quota_histories_id_seq
                        TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('
            DROP TRIGGER IF EXISTS storage_quota_histories_reject_update_delete
            ON public.storage_quota_histories
        ');

        DB::unprepared('
            DROP TRIGGER IF EXISTS storage_quota_histories_reject_truncate
            ON public.storage_quota_histories
        ');

        Schema::dropIfExists('storage_quota_histories');
    }
};
