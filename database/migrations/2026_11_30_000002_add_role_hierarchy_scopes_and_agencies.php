<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 160);
            $table->string('code', 40)->unique();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        $legacyAgencyIds = DB::table('users')->whereNotNull('agency_id')->distinct()->pluck('agency_id')
            ->merge(DB::table('roles')->whereNotNull('agency_id')->distinct()->pluck('agency_id'))->unique();
        foreach ($legacyAgencyIds as $agencyId) {
            DB::table('agencies')->insertOrIgnore(['id' => $agencyId, 'name' => 'نمایندگی منتقل‌شده '.substr((string) $agencyId, 0, 8), 'code' => 'AG-'.$agencyId, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique('roles_agency_id_slug_unique');
            $table->string('scope', 24)->default('company')->index();
            $table->string('scope_key', 45)->default('company')->index();
            $table->uuid('parent_id')->nullable()->index();
            $table->foreign('parent_id')->references('id')->on('roles')->nullOnDelete();
            $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
        });

        DB::table('roles')->whereNull('agency_id')->update(['scope' => 'company', 'scope_key' => 'company']);
        DB::table('roles')->whereNotNull('agency_id')->get(['id', 'agency_id'])->each(function ($role) {
            DB::table('roles')->where('id', $role->id)->update(['scope' => 'agency', 'scope_key' => 'agency:'.$role->agency_id]);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->unique(['scope_key', 'slug']);
        });

        $invalidAssignments = DB::table('role_user')->join('users', 'users.id', '=', 'role_user.user_id')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where(function ($query) {
                $query->where('roles.scope', 'agency_template')
                    ->orWhere(function ($company) { $company->whereNull('users.agency_id')->where('roles.scope', '!=', 'company'); })
                    ->orWhere(function ($agency) { $agency->whereNotNull('users.agency_id')->where(function ($scope) { $scope->where('roles.scope', '!=', 'agency')->orWhereColumn('roles.agency_id', '!=', 'users.agency_id'); }); });
            })->select('role_user.user_id', 'role_user.role_id')->get();
        foreach ($invalidAssignments as $assignment) {
            DB::table('role_user')->where('user_id', $assignment->user_id)->where('role_id', $assignment->role_id)->delete();
        }

        Schema::table('permissions', function (Blueprint $table) {
            $table->text('admin_description')->nullable()->after('description');
        });

        Schema::create('role_permission_denials', function (Blueprint $table) {
            $table->uuid('role_id');
            $table->uuid('permission_id');
            $table->timestamps();
            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission_denials');
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn('admin_description');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['agency_id']);
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['agency_id']);
            $table->dropForeign(['parent_id']);
            $table->dropUnique(['scope_key', 'slug']);
            $table->dropColumn(['scope', 'scope_key', 'parent_id']);
        });
        Schema::dropIfExists('agencies');
    }
};
