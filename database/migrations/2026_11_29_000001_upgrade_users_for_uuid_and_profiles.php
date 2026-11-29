<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users MODIFY id BIGINT UNSIGNED NOT NULL');

        Schema::table('users', function (Blueprint $table) {
            $table->dropPrimary();
            $table->dropColumn('id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->uuid('id')->primary()->first();
            $table->uuid('agency_id')->nullable()->index();
            $table->uuid('manager_id')->nullable()->index();
            $table->string('last_name')->nullable()->after('name');
            $table->string('employee_code')->nullable()->unique();
            $table->string('phone', 30)->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('user_type', 40)->default('employee')->index();
            $table->string('status', 30)->default('active')->index();
            $table->softDeletes();
            $table->foreign('manager_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->uuid('user_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['manager_id']);
            $table->dropPrimary();
            $table->dropColumn([
                'id', 'agency_id', 'manager_id', 'last_name', 'employee_code',
                'phone', 'avatar_path', 'user_type', 'status', 'deleted_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->id()->first();
        });
    }
};
