<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->string('legal_name', 190)->nullable();
            $table->string('contact_name', 160)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->text('address')->nullable();
            $table->string('region', 160)->nullable()->index();
            $table->json('territory')->nullable();
            $table->json('activity_domains')->nullable();
            $table->uuid('manager_user_id')->nullable()->index();
            $table->foreign('manager_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('agency_contracts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('agency_id')->index();
            $table->string('contract_number', 80);
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('cooperation_model', 32)->default('commission_percent');
            $table->string('status', 24)->default('draft')->index();
            $table->date('starts_at')->nullable()->index();
            $table->date('ends_at')->nullable()->index();
            $table->date('signed_at')->nullable();
            $table->decimal('commission_rate', 8, 4)->nullable();
            $table->decimal('fixed_fee', 15, 2)->nullable();
            $table->decimal('reseller_margin_rate', 8, 4)->nullable();
            $table->unsignedSmallInteger('settlement_period_days')->default(30);
            $table->boolean('credit_unlimited')->default(false);
            $table->decimal('credit_limit', 15, 2)->nullable();
            $table->boolean('order_limit_unlimited')->default(false);
            $table->decimal('order_limit_amount', 15, 2)->nullable();
            $table->unsignedInteger('order_limit_quantity')->nullable();
            $table->decimal('discount_limit_percent', 8, 4)->nullable();
            $table->boolean('territory_exclusive')->default(false);
            $table->json('territory')->nullable();
            $table->json('activity_domains')->nullable();
            $table->string('contract_file_path', 500)->nullable();
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['agency_id', 'contract_number', 'version']);
        });

        Schema::create('agency_module_entitlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('agency_id')->index();
            $table->uuid('module_id')->index();
            $table->uuid('contract_id')->nullable()->index();
            $table->boolean('is_entitled')->default(true);
            $table->json('capabilities')->nullable();
            $table->json('limits')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
            $table->foreign('module_id')->references('id')->on('platform_modules')->restrictOnDelete();
            $table->foreign('contract_id')->references('id')->on('agency_contracts')->nullOnDelete();
            $table->unique(['agency_id', 'module_id']);
        });

        DB::table('agency_modules')->where('is_enabled', true)->get(['agency_id', 'module_id'])->each(function ($row) {
            DB::table('agency_module_entitlements')->insertOrIgnore([
                'id' => (string) Str::uuid(), 'agency_id' => $row->agency_id, 'module_id' => $row->module_id,
                'is_entitled' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        Schema::create('agency_financial_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('agency_id')->index();
            $table->uuid('contract_id')->nullable()->index();
            $table->uuid('recorded_by')->nullable()->index();
            $table->string('entry_type', 32)->index();
            $table->string('direction', 8);
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('IRR');
            $table->date('occurred_at')->index();
            $table->string('reference', 120)->nullable()->index();
            $table->string('description', 500);
            $table->string('status', 20)->default('posted')->index();
            $table->string('related_type', 100)->nullable();
            $table->string('related_id', 100)->nullable();
            $table->uuid('reversal_of_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
            $table->foreign('contract_id')->references('id')->on('agency_contracts')->nullOnDelete();
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reversal_of_id')->references('id')->on('agency_financial_entries')->nullOnDelete();
        });

        Schema::create('agency_activity_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('agency_id')->index();
            $table->uuid('recorded_by')->nullable()->index();
            $table->string('activity_type', 32)->index();
            $table->string('title', 190);
            $table->text('description')->nullable();
            $table->dateTime('occurred_at')->index();
            $table->string('status', 20)->default('completed')->index();
            $table->string('reference', 120)->nullable()->index();
            $table->string('related_type', 100)->nullable();
            $table->string('related_id', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('agency_referrals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('agency_id')->index();
            $table->string('direction', 24)->default('agency_to_company')->index();
            $table->uuid('submitted_by')->nullable()->index();
            $table->uuid('assigned_to')->nullable()->index();
            $table->string('referral_type', 40)->default('general')->index();
            $table->string('title', 190);
            $table->text('description');
            $table->string('status', 24)->default('submitted')->index();
            $table->string('priority', 16)->default('normal')->index();
            $table->dateTime('due_at')->nullable()->index();
            $table->text('company_response')->nullable();
            $table->text('agency_response')->nullable();
            $table->uuid('responded_by')->nullable()->index();
            $table->dateTime('responded_at')->nullable();
            $table->json('shared_data')->nullable();
            $table->json('attachments')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
            $table->foreign('submitted_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('assigned_to')->references('id')->on('users')->nullOnDelete();
            $table->foreign('responded_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_referrals');
        Schema::dropIfExists('agency_activity_records');
        Schema::dropIfExists('agency_financial_entries');
        Schema::dropIfExists('agency_module_entitlements');
        Schema::dropIfExists('agency_contracts');
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropForeign(['manager_user_id']);
            $table->dropColumn(['legal_name', 'contact_name', 'phone', 'email', 'address', 'region', 'territory', 'activity_domains', 'manager_user_id']);
        });
    }
};
