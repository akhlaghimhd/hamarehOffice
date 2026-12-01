<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 160);
            $table->string('code', 40)->unique();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        $companyId = (string) Str::uuid();
        DB::table('companies')->insert([
            'id' => $companyId,
            'name' => 'هوشمند آرمان هماره',
            'code' => 'HAMAREH',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('agencies', function (Blueprint $table) {
            $table->uuid('company_id')->nullable()->after('id')->index();
            $table->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
        });
        DB::table('agencies')->whereNull('company_id')->update(['company_id' => $companyId]);
        Schema::table('agencies', function (Blueprint $table) {
            $table->uuid('company_id')->nullable(false)->change();
        });

        Schema::create('platform_modules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->boolean('is_core')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('dependencies')->nullable();
            $table->timestamps();
        });

        Schema::create('agency_modules', function (Blueprint $table) {
            $table->uuid('agency_id');
            $table->uuid('module_id');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
            $table->primary(['agency_id', 'module_id']);
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
            $table->foreign('module_id')->references('id')->on('platform_modules')->restrictOnDelete();
        });

        Schema::create('organizational_units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id')->index();
            $table->uuid('agency_id')->nullable()->index();
            $table->uuid('parent_id')->nullable()->index();
            $table->string('name', 160);
            $table->string('code', 40);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
            $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
            $table->foreign('parent_id')->references('id')->on('organizational_units')->nullOnDelete();
            $table->unique(['company_id', 'agency_id', 'code']);
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('company_id')->index();
            $table->uuid('agency_id')->nullable()->index();
            $table->uuid('organizational_unit_id')->nullable()->index();
            $table->boolean('is_primary')->default(true);
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
            $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units')->nullOnDelete();
        });

        Schema::table('permission_role', function (Blueprint $table) {
            $table->string('scope', 24)->default('agency')->after('permission_id')->index();
        });
        DB::statement("UPDATE permission_role pr INNER JOIN roles r ON r.id = pr.role_id SET pr.scope = CASE WHEN r.scope = 'company' THEN 'company' WHEN r.scope = 'agency' THEN 'agency' WHEN r.scope = 'agency_template' THEN 'agency' ELSE 'self' END");
    }

    public function down(): void
    {
        Schema::table('permission_role', function (Blueprint $table) {
            $table->dropColumn('scope');
        });
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('organizational_units');
        Schema::dropIfExists('agency_modules');
        Schema::dropIfExists('platform_modules');
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
        Schema::dropIfExists('companies');
    }
};
