<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable()->after('email');
            $table->string('role', 20)->default('student')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('avatar_path', 255)->nullable()->after('is_active');
            $table->softDeletes();

            $table->index('name', 'idx_users_name');
            $table->index(['role', 'is_active'], 'idx_users_role_active');
            $table->index('deleted_at', 'idx_users_deleted_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_name');
            $table->dropIndex('idx_users_role_active');
            $table->dropIndex('idx_users_deleted_at');

            $table->dropColumn(['phone', 'role', 'is_active', 'avatar_path', 'deleted_at']);
        });
    }
};
