<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 32)->nullable()->unique();
            $table->string('account_status', 20)->default('pending')->index();
            $table->timestamp('activated_at')->nullable();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException(
                'Rollback refused: users with NULL email exist.'
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_username_unique');
            $table->dropIndex('users_account_status_index');
            $table->dropColumn([
                'username',
                'account_status',
                'activated_at',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
