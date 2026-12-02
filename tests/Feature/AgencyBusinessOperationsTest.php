<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AgencyFinancialEntry;
use App\Models\AgencyModuleEntitlement;
use App\Models\Company;
use App\Models\PlatformModule;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgencyBusinessOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['name' => 'شرکت هماره', 'code' => 'HAMAREH', 'status' => 'active']);
        $this->admin = User::create([
            'name' => 'System', 'last_name' => 'Owner', 'employee_code' => 'SYS-00001',
            'email' => 'agency-admin@example.test', 'password' => 'Password123!',
            'user_type' => 'admin', 'status' => 'active',
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_agency_creation_records_profile_contract_and_module_entitlements(): void
    {
        $products = PlatformModule::create(['slug' => 'products', 'name' => 'محصولات', 'is_active' => true, 'dependencies' => []]);
        $sales = PlatformModule::create(['slug' => 'sales', 'name' => 'فروش', 'is_active' => true, 'dependencies' => ['products']]);

        $response = $this->actingAs($this->admin)->post(route('agencies.store'), [
            'name' => 'نمایندگی شمال', 'code' => 'NORTH-01', 'legal_name' => 'شرکت پخش شمال',
            'contact_name' => 'مسئول فروش', 'phone' => '021000000', 'email' => 'north@example.test',
            'address' => 'تهران', 'region' => 'شمال',
            'territory' => ['مازندران', 'گلستان'], 'activity_domains' => ['فروش', 'بازاریابی'],
            'module_ids' => [$products->id, $sales->id],
            'contract' => [
                'contract_number' => 'CTR-001', 'cooperation_model' => 'commission_percent', 'status' => 'active',
                'starts_at' => today()->toDateString(), 'signed_at' => today()->toDateString(),
                'commission_rate' => 5, 'settlement_period_days' => 30,
                'credit_unlimited' => true, 'order_limit_unlimited' => true,
                'territory_exclusive' => false, 'territory' => ['مازندران', 'گلستان'],
                'activity_domains' => ['فروش', 'بازاریابی'], 'terms' => 'شرایط قرارداد آزمایشی',
            ],
        ]);

        $response->assertRedirect();
        $agency = Agency::query()->where('code', 'NORTH-01')->firstOrFail();
        $this->assertSame('draft', $agency->status);
        $this->assertSame(['مازندران', 'گلستان'], $agency->territory);
        $this->assertSame(['فروش', 'بازاریابی'], $agency->activity_domains);
        $this->assertDatabaseHas('agency_contracts', ['agency_id' => $agency->id, 'contract_number' => 'CTR-001', 'status' => 'active']);
        $this->assertDatabaseHas('agency_modules', ['agency_id' => $agency->id, 'module_id' => $sales->id, 'is_enabled' => true]);
        $this->assertDatabaseHas('agency_module_entitlements', ['agency_id' => $agency->id, 'module_id' => $sales->id, 'is_entitled' => true]);
    }

    public function test_module_dependencies_are_required_before_entitlement_is_granted(): void
    {
        $sales = PlatformModule::create(['slug' => 'sales', 'name' => 'فروش', 'is_active' => true, 'dependencies' => ['products']]);

        $response = $this->actingAs($this->admin)->from(route('agencies.index'))->post(route('agencies.store'), [
            'name' => 'نمایندگی تست', 'code' => 'TEST-DEPENDENCY', 'module_ids' => [$sales->id],
            'contract' => [
                'contract_number' => 'CTR-DEPENDENCY', 'cooperation_model' => 'commission_percent', 'status' => 'active',
                'starts_at' => today()->toDateString(), 'signed_at' => today()->toDateString(),
                'commission_rate' => 5, 'settlement_period_days' => 30, 'credit_unlimited' => true,
                'order_limit_unlimited' => true, 'terms' => 'شرایط قرارداد',
            ],
        ]);

        $response->assertSessionHasErrors('module_ids');
        $this->assertDatabaseMissing('agencies', ['code' => 'TEST-DEPENDENCY']);
    }

    public function test_agency_manager_cannot_view_or_edit_another_agency(): void
    {
        $ownAgency = Agency::create(['company_id' => $this->company->id, 'name' => 'نمایندگی خود', 'code' => 'OWN-01', 'status' => 'active']);
        $otherAgency = Agency::create(['company_id' => $this->company->id, 'name' => 'نمایندگی دیگر', 'code' => 'OTHER-01', 'status' => 'active']);
        $permission = Permission::create(['name' => 'مشاهده نمایندگی', 'slug' => 'agencies.view', 'module' => 'agencies', 'description' => 'مشاهده محدوده نمایندگی']);
        $role = Role::create([
            'agency_id' => $ownAgency->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$ownAgency->id,
            'name' => 'مدیر محدود', 'slug' => 'agency.manager.isolation.test', 'is_system' => false,
        ]);
        $role->permissions()->attach($permission->id, ['scope' => 'agency']);
        $manager = User::create([
            'agency_id' => $ownAgency->id, 'name' => 'Agency', 'last_name' => 'Manager',
            'employee_code' => 'OWN-00001', 'email' => 'agency-isolation@example.test',
            'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active',
        ]);
        $manager->forceFill(['email_verified_at' => now()])->save();
        $manager->roles()->attach($role->id);

        $this->actingAs($manager)->get(route('agencies.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Agencies/Index')
            ->where('agencies.0.id', $ownAgency->id)
            ->has('agencies', 1));

        $this->actingAs($manager)->put(route('agencies.update', $otherAgency), [
            'name' => 'تغییر غیرمجاز', 'code' => 'OTHER-01', 'status' => 'active',
            'module_ids' => [], 'territory' => [], 'activity_domains' => [],
        ])->assertForbidden();
        $this->assertDatabaseHas('agencies', ['id' => $otherAgency->id, 'name' => 'نمایندگی دیگر']);
    }

    public function test_agency_ledger_reversal_keeps_auditable_balanced_entries(): void
    {
        $agency = Agency::create(['company_id' => $this->company->id, 'name' => 'نمایندگی مالی', 'code' => 'FIN-01', 'status' => 'active']);
        $contract = $agency->contracts()->create([
            'contract_number' => 'FIN-CONTRACT', 'version' => 1, 'cooperation_model' => 'commission_percent', 'status' => 'active',
            'starts_at' => today(), 'signed_at' => today(), 'commission_rate' => 5, 'settlement_period_days' => 30,
            'credit_unlimited' => true, 'order_limit_unlimited' => true, 'terms' => 'قرارداد تست', 'created_by' => $this->admin->id,
        ]);
        $this->actingAs($this->admin)->post(route('agencies.financial-entries.store', $agency), [
            'entry_type' => 'customer_receipt', 'direction' => 'credit', 'amount' => 125000,
            'currency' => 'IRR', 'occurred_at' => today()->toDateString(), 'reference' => 'RCPT-100',
            'description' => 'وصول ثبت‌شده تست', 'status' => 'posted', 'contract_id' => $contract->id,
        ])->assertRedirect();

        $entry = AgencyFinancialEntry::query()->where('agency_id', $agency->id)->where('entry_type', 'customer_receipt')->firstOrFail();
        $commission = AgencyFinancialEntry::query()->where('agency_id', $agency->id)->where('entry_type', 'commission_due')->firstOrFail();
        $this->assertSame('6250.00', $commission->amount);
        $this->actingAs($this->admin)->post(route('agencies.financial-entries.reverse', [$agency, $entry]), [
            'reason' => 'ابطال سند آزمایشی',
        ])->assertRedirect();

        $this->assertDatabaseHas('agency_financial_entries', ['id' => $entry->id, 'status' => 'reversed']);
        $this->assertDatabaseHas('agency_financial_entries', ['reversal_of_id' => $entry->id, 'direction' => 'debit', 'amount' => 125000]);
        $this->assertDatabaseHas('agency_financial_entries', ['id' => $commission->id, 'status' => 'reversed']);
        $this->assertDatabaseHas('agency_financial_entries', ['reversal_of_id' => $commission->id, 'entry_type' => 'commission_due', 'direction' => 'debit', 'amount' => 6250]);
        $this->assertSame(4, AgencyFinancialEntry::query()->where('agency_id', $agency->id)->count());
    }

    public function test_agency_permission_requires_enabled_module_and_entitled_capability(): void
    {
        $agency = Agency::create(['company_id' => $this->company->id, 'name' => 'نمایندگی دسترسی', 'code' => 'ACL-01', 'status' => 'active']);
        $module = PlatformModule::create(['slug' => 'marketing', 'name' => 'بازاریابی', 'is_active' => true, 'dependencies' => []]);
        $agency->modules()->attach($module->id, ['is_enabled' => true]);
        AgencyModuleEntitlement::create([
            'agency_id' => $agency->id, 'module_id' => $module->id, 'is_entitled' => true,
            'capabilities' => ['opportunities.view'], 'starts_at' => today()->toDateString(),
        ]);

        $viewPermission = Permission::create(['name' => 'مشاهده فرصت', 'slug' => 'opportunities.view', 'module' => 'opportunities', 'description' => 'مشاهده فرصت']);
        $activityPermission = Permission::create(['name' => 'ثبت فعالیت', 'slug' => 'activities.create', 'module' => 'activities', 'description' => 'ثبت فعالیت']);
        $role = Role::create([
            'agency_id' => $agency->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agency->id,
            'name' => 'نقش بازاریابی', 'slug' => 'agency.marketing.test', 'is_system' => false,
        ]);
        $role->permissions()->attach($viewPermission->id, ['scope' => 'agency']);
        $role->permissions()->attach($activityPermission->id, ['scope' => 'agency']);
        $user = User::create([
            'agency_id' => $agency->id, 'name' => 'Agency', 'last_name' => 'Capability',
            'employee_code' => 'ACL-00001', 'email' => 'agency-capability@example.test',
            'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active',
        ]);
        $user->roles()->attach($role->id);

        $this->assertSame('agency', $user->permissionScope('opportunities.view'));
        $this->assertNull($user->permissionScope('activities.create'), 'Capability not granted by the agency entitlement must be denied.');
        $agency->modules()->updateExistingPivot($module->id, ['is_enabled' => false]);
        $this->assertNull($user->permissionScope('opportunities.view'), 'Disabled agency module must deny its permission.');
    }

    public function test_agency_can_acknowledge_and_respond_to_company_referral(): void
    {
        $agency = Agency::create(['company_id' => $this->company->id, 'name' => 'نمایندگی پاسخ', 'code' => 'REF-01', 'status' => 'active']);
        $referral = $this->actingAs($this->admin)->post(route('agencies.referrals.store', $agency), [
            'referral_type' => 'sales', 'title' => 'درخواست شرکت', 'description' => 'پیگیری این سفارش را انجام دهید.',
            'priority' => 'normal',
        ])->assertRedirect();
        $referralRecord = $agency->referrals()->firstOrFail();
        $this->assertSame('company_to_agency', $referralRecord->direction);

        $permission = Permission::create(['name' => 'ارسال ارجاع', 'slug' => 'agencies.referrals.create', 'module' => 'agencies', 'description' => 'پاسخ به ارجاع شرکت']);
        $role = Role::create([
            'agency_id' => $agency->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agency->id,
            'name' => 'مدیر ارجاع', 'slug' => 'agency.referral.test', 'is_system' => false,
        ]);
        $role->permissions()->attach($permission->id, ['scope' => 'agency']);
        $manager = User::create([
            'agency_id' => $agency->id, 'name' => 'Agency', 'last_name' => 'Responder',
            'employee_code' => 'REF-00001', 'email' => 'agency-responder@example.test',
            'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active',
        ]);
        $manager->forceFill(['email_verified_at' => now()])->save();
        $manager->forceFill(['email_verified_at' => now()])->save();
        $manager->roles()->attach($role->id);

        $this->actingAs($manager)->put(route('agencies.referrals.update', [$agency, $referralRecord]), [
            'status' => 'received', 'agency_response' => 'دریافت شد؛ در حال پیگیری هستیم.',
        ])->assertRedirect();

        $this->assertDatabaseHas('agency_referrals', [
            'id' => $referralRecord->id, 'direction' => 'company_to_agency',
            'status' => 'received', 'agency_response' => 'دریافت شد؛ در حال پیگیری هستیم.',
        ]);
    }

    public function test_agency_activity_and_parent_referral_are_persisted(): void
    {
        $agency = Agency::create(['company_id' => $this->company->id, 'name' => 'نمایندگی پیگیری', 'code' => 'ACT-01', 'status' => 'active']);

        $this->actingAs($this->admin)->post(route('agencies.activities.store', $agency), [
            'activity_type' => 'visit', 'title' => 'بازدید مشتری', 'description' => 'مذاکره اولیه',
            'occurred_at' => now()->toDateTimeString(), 'status' => 'completed', 'reference' => 'VIS-01',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('agencies.referrals.store', $agency), [
            'referral_type' => 'sales', 'title' => 'درخواست تأیید تخفیف',
            'description' => 'برای سفارش مشتری درخواست بررسی تخفیف داریم.',
            'priority' => 'high', 'shared_data' => ['reference' => 'Q-22'],
        ])->assertRedirect();

        $this->assertDatabaseHas('agency_activity_records', ['agency_id' => $agency->id, 'activity_type' => 'visit', 'status' => 'completed']);
        $this->assertDatabaseHas('agency_referrals', ['agency_id' => $agency->id, 'referral_type' => 'sales', 'status' => 'submitted']);
    }
}
