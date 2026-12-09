<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_status_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->string('reason_code', 64);
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['user_id', 'id'],
                'account_status_user_history_idx'
            );
            $table->index(
                ['actor_user_id', 'id'],
                'account_status_actor_history_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_status_events');
    }
};
