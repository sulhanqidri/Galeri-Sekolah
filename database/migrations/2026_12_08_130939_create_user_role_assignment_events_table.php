<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_role_assignment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete();
            $table->string('event_type', 20);
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('reason_code', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['user_id', 'id'],
                'user_role_user_history_idx'
            );
            $table->index(
                ['role_id', 'id'],
                'user_role_role_history_idx'
            );
            $table->index(
                ['actor_user_id', 'id'],
                'user_role_actor_history_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_role_assignment_events');
    }
};
