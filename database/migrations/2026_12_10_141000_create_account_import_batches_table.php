<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_import_batches', function (Blueprint $table) {
            $table->foreignId('actor_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->char('content_hash', 64);
            $table->unsignedSmallInteger('row_count');
            $table->timestampTz('created_at')->useCurrent();

            $table->primary('content_hash', 'account_import_batches_pk');
            $table->index('actor_user_id', 'account_import_batches_actor_idx');
        });

        DB::statement("
            ALTER TABLE public.account_import_batches
            ADD CONSTRAINT account_import_batches_row_count_check
            CHECK (row_count BETWEEN 1 AND 100)
        ");

        DB::unprepared(<<<'SQL'
            DO $grant$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM pg_roles WHERE rolname = 'galeri_app'
                ) THEN
                    GRANT SELECT, INSERT
                        ON TABLE public.account_import_batches
                    TO galeri_app;
                END IF;
            END
            $grant$;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('account_import_batches');
    }
};
