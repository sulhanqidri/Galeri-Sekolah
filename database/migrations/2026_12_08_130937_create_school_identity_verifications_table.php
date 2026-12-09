<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_identity_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('identity_type', 20);
            $table->string('status', 20);
            $table->string('verification_method', 40);
            $table->foreignId('submitted_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['user_id', 'identity_type', 'id'],
                'school_identity_history_idx'
            );
            $table->index(
                ['reviewed_by_user_id', 'status'],
                'school_identity_review_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_identity_verifications');
    }
};
