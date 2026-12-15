<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 150)->change();
            $table->string('email', 191)->nullable()->change();
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->enum('user_type', ['admin', 'customer'])->default('customer')->after('password');
            $table->enum('status', ['active', 'inactive', 'banned'])->default('active')->after('user_type');
            $table->string('avatar_path', 255)->nullable()->after('status');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->timestamp('last_login_at')->nullable()->after('phone_verified_at');
            $table->softDeletes();

            $table->index('phone');
            $table->index('user_type');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropIndex(['user_type']);
            $table->dropIndex(['status']);
            $table->dropUnique(['phone']);
            $table->dropColumn([
                'phone',
                'user_type',
                'status',
                'avatar_path',
                'phone_verified_at',
                'last_login_at',
                'deleted_at',
            ]);
            $table->string('email')->nullable(false)->change();
            $table->string('name')->change();
        });
    }
};
