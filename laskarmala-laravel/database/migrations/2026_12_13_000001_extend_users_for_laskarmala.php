<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 120)->change();
            $table->string('email', 191)->change();
            $table->char('legacy_uuid', 36)->nullable()->unique();
            $table->string('username', 60)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('role', 20)->default('admin')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->dateTime('locked_until')->nullable()->index();
            $table->dateTime('last_login_at')->nullable();
        });

        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 191)->change();
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 255)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['legacy_uuid']);
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['locked_until']);
            $table->dropColumn([
                'legacy_uuid',
                'username',
                'phone',
                'role',
                'is_active',
                'failed_attempts',
                'locked_until',
                'last_login_at',
            ]);
            $table->string('name', 255)->change();
            $table->string('email', 255)->change();
        });
    }
};
