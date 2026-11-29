<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // This migration is intentionally resumable: MySQL may leave earlier
        // ALTER TABLE statements applied when a later statement fails.
        $idColumn = DB::selectOne("SHOW COLUMNS FROM users LIKE 'id'");

        if ($idColumn && ! str_starts_with(strtolower($idColumn->Type), 'char(36)')) {
            DB::statement('ALTER TABLE users MODIFY id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE users DROP PRIMARY KEY, DROP COLUMN id');
            Schema::table('users', function (Blueprint $table) {
                $table->uuid('id')->first();
            });
        }

        $columns = [
            'agency_id' => fn (Blueprint $table) => $table->uuid('agency_id')->nullable(),
            'manager_id' => fn (Blueprint $table) => $table->uuid('manager_id')->nullable(),
            'last_name' => fn (Blueprint $table) => $table->string('last_name')->nullable(),
            'employee_code' => fn (Blueprint $table) => $table->string('employee_code')->nullable()->unique(),
            'phone' => fn (Blueprint $table) => $table->string('phone', 30)->nullable(),
            'avatar_path' => fn (Blueprint $table) => $table->string('avatar_path')->nullable(),
            'user_type' => fn (Blueprint $table) => $table->string('user_type', 40)->default('employee'),
            'status' => fn (Blueprint $table) => $table->string('status', 30)->default('active'),
            'deleted_at' => fn (Blueprint $table) => $table->softDeletes(),
        ];

        foreach ($columns as $column => $definition) {
            if (! Schema::hasColumn('users', $column)) {
                Schema::table('users', $definition);
            }
        }

        $userIndexes = collect(DB::select('SHOW INDEX FROM users'))->pluck('Key_name')->all();

        if (! in_array('PRIMARY', $userIndexes, true)) {
            DB::statement('ALTER TABLE users ADD PRIMARY KEY (id)');
        }

        if (! in_array('users_manager_id_index', $userIndexes, true)) {
            DB::statement('ALTER TABLE users ADD INDEX users_manager_id_index (manager_id)');
        }

        $managerForeignKey = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
             AND COLUMN_NAME = 'manager_id' AND REFERENCED_TABLE_NAME = 'users' LIMIT 1"
        );

        if (! $managerForeignKey) {
            DB::statement(
                'ALTER TABLE users ADD CONSTRAINT users_manager_id_foreign
                 FOREIGN KEY (manager_id) REFERENCES users (id) ON DELETE SET NULL'
            );
        }

        $sessionColumn = DB::selectOne("SHOW COLUMNS FROM sessions LIKE 'user_id'");
        if ($sessionColumn && ! str_starts_with(strtolower($sessionColumn->Type), 'char(36)')) {
            $sessionIndexes = collect(DB::select('SHOW INDEX FROM sessions'))->pluck('Key_name')->all();

            if (in_array('sessions_user_id_index', $sessionIndexes, true)) {
                DB::statement('ALTER TABLE sessions DROP INDEX sessions_user_id_index');
            }

            DB::statement('ALTER TABLE sessions MODIFY user_id CHAR(36) NULL');
        }

        $sessionIndexes = collect(DB::select('SHOW INDEX FROM sessions'))->pluck('Key_name')->all();
        if (! in_array('sessions_user_id_index', $sessionIndexes, true)) {
            DB::statement('ALTER TABLE sessions ADD INDEX sessions_user_id_index (user_id)');
        }
    }

    public function down(): void
    {
        // UUID/profile migration rollback is intentionally conservative.
        // Reverting user identifiers after UUIDs have been issued is unsafe.
        throw new RuntimeException('This migration cannot be rolled back automatically because user IDs are UUIDs.');
    }
};
