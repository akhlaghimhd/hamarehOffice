<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use RuntimeException;

class RoleSeeder extends Seeder
{
    /**
     * Seed company roles and standard roles directly within each agency.
     * Re-running reconciles system role metadata, hierarchy, and direct permissions.
     */
    public function run(): void
    {
        // Templates are no longer persisted; retire legacy template records without deleting data.
        Role::query()->where('scope', 'agency_template')->delete();

        $permissionIds = Permission::query()->pluck('id', 'slug');

        $definitions = [
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.employee', 'name' => 'کارمند شرکت', 'description' => 'دسترسی پایه برای کارمند شرکت', 'parent' => null, 'permissions' => [
                'dashboard.view', 'profile.edit', 'profile.change_password', 'notifications.view', 'tasks.view',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.unit_manager', 'name' => 'سرپرست واحد', 'description' => 'پیگیری کارهای تیم و مدیریت محدود کاربران واحد', 'parent' => 'company.employee', 'permissions' => [
                'users.view', 'users.edit', 'users.create', 'users.manage_roles', 'users.activate', 'units.view', 'units.manage',
                'tasks.view_team', 'tasks.assign', 'tasks.create', 'tasks.edit', 'tasks.change_status',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.sales_staff', 'name' => 'کارشناس فروش', 'description' => 'ثبت و پیگیری مشتری، پیش‌فاکتور و سفارش', 'parent' => 'company.employee', 'permissions' => [
                'customers.view', 'customers.create', 'customers.edit', 'quotations.view', 'quotations.create',
                'quotations.edit', 'quotations.convert', 'orders.view', 'orders.create', 'orders.edit',
                'opportunities.view', 'activities.view', 'activities.create', 'activities.edit',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.sales_manager', 'name' => 'مدیر فروش', 'description' => 'مدیریت تیم فروش و فرایند فروش شرکت', 'parent' => 'company.sales_staff', 'permissions' => [
                'opportunities.create', 'opportunities.edit', 'opportunities.assign', 'opportunities.change_stage',
                'opportunities.convert', 'orders.cancel', 'invoices.view', 'marketing.reports',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.marketing_staff', 'name' => 'کارشناس بازاریابی', 'description' => 'ثبت و پیگیری فرصت‌ها و فعالیت‌های بازاریابی', 'parent' => 'company.employee', 'permissions' => [
                'opportunities.view', 'opportunities.create', 'opportunities.edit', 'activities.view', 'activities.create', 'activities.edit',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.marketing_manager', 'name' => 'مدیر بازاریابی', 'description' => 'مدیریت فرصت‌ها، فعالیت‌ها و گزارش‌های بازاریابی', 'parent' => 'company.marketing_staff', 'permissions' => [
                'opportunities.assign', 'opportunities.change_stage', 'opportunities.convert', 'marketing.reports',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.accountant', 'name' => 'حسابدار', 'description' => 'ثبت دریافت و پرداخت و مشاهده اسناد مالی مجاز', 'parent' => 'company.employee', 'permissions' => [
                'finance.accounts.view', 'finance.receipts.view', 'finance.receipts.create', 'finance.payments.view',
                'finance.payments.create', 'finance.reports.view', 'finance.agency_ledger.manage', 'agencies.view', 'invoices.view', 'invoices.create',
                'invoices.create_official', 'invoices.create_unofficial', 'orders.view',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.finance_manager', 'name' => 'مدیر مالی', 'description' => 'مدیریت حساب‌ها و نظارت بر عملیات مالی', 'parent' => 'company.accountant', 'permissions' => [
                'finance.accounts.manage', 'invoices.view',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.production_manager', 'name' => 'مدیر تولید', 'description' => 'مدیریت برنامه و وضعیت دستورات تولید', 'parent' => 'company.employee', 'permissions' => [
                'products.view', 'products.create', 'products.edit', 'products.manage_configuration',
                'production.view', 'production.create', 'production.edit', 'production.change_status', 'production.complete',
                'tasks.view_team', 'tasks.create', 'tasks.edit', 'tasks.assign',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.warehouse_manager', 'name' => 'مدیر انبار', 'description' => 'مدیریت انبار و گردش موجودی', 'parent' => 'company.employee', 'permissions' => [
                'inventory.view', 'inventory.adjust', 'inventory.transfer', 'inventory.charge', 'inventory.discharge',
                'warehouses.manage', 'products.view', 'orders.view',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.procurement_officer', 'name' => 'کارشناس خرید', 'description' => 'ثبت درخواست خرید و رسید کالا', 'parent' => 'company.employee', 'permissions' => [
                'procurement.request', 'procurement.receive', 'products.view', 'inventory.view',
            ]],
            ['scope' => 'company', 'key' => 'company', 'slug' => 'company.quality_inspector', 'name' => 'کارشناس کنترل کیفیت', 'description' => 'ثبت نتایج کنترل کیفیت و مدیریت قرنطینه', 'parent' => 'company.employee', 'permissions' => [
                'quality.inspect', 'quality.manage_quarantine', 'production.view', 'products.view',
            ]],
            ['scope' => 'agency_definition', 'key' => 'agency-definition', 'slug' => 'agency.employee', 'name' => 'کارمند نمایندگی', 'description' => 'دسترسی پایه کارکنان نمایندگی؛ برای هر نمایندگی مستقیماً ایجاد می‌شود', 'parent' => null, 'permissions' => [
                'dashboard.view', 'profile.edit', 'profile.change_password', 'notifications.view', 'tasks.view',
                'customers.view', 'opportunities.view', 'activities.view',
            ]],
            ['scope' => 'agency_definition', 'key' => 'agency-definition', 'slug' => 'agency.manager', 'name' => 'مدیر نمایندگی', 'description' => 'مدیریت کاربران و عملیات همان نمایندگی، بدون دسترسی به سایر نمایندگی‌ها', 'parent' => 'agency.employee', 'permissions' => [
                'agencies.view', 'agencies.referrals.create', 'agencies.manage_own_users', 'users.view', 'users.create', 'users.edit', 'users.manage_roles', 'users.activate', 'customers.create',
                'opportunities.edit', 'opportunities.assign', 'opportunities.change_stage', 'activities.create', 'activities.edit',
                'quotations.view', 'quotations.create', 'quotations.edit', 'quotations.convert',
                'orders.view', 'orders.create', 'orders.edit', 'marketing.reports',
            ]],
            ['scope' => 'agency_definition', 'key' => 'agency-definition', 'slug' => 'agency.sales_manager', 'name' => 'مدیر فروش نمایندگی', 'description' => 'مدیریت فروش در محدوده همان نمایندگی', 'parent' => 'agency.employee', 'permissions' => [
                'customers.create', 'customers.edit', 'quotations.view', 'quotations.create', 'quotations.edit',
                'quotations.convert', 'orders.view', 'orders.create', 'orders.edit', 'opportunities.create',
                'opportunities.edit', 'opportunities.assign', 'opportunities.change_stage', 'activities.create', 'activities.edit',
            ]],
            ['scope' => 'agency_definition', 'key' => 'agency-definition', 'slug' => 'agency.marketing_manager', 'name' => 'مدیر بازاریابی نمایندگی', 'description' => 'مدیریت بازاریابی و فرصت‌های همان نمایندگی', 'parent' => 'agency.employee', 'permissions' => [
                'marketing.reports', 'opportunities.create', 'opportunities.edit', 'opportunities.assign',
                'opportunities.change_stage', 'opportunities.convert', 'activities.create', 'activities.edit',
            ]],
        ];

        array_unshift($definitions, [
            'scope' => 'company', 'key' => 'company', 'slug' => 'company.manager',
            'name' => 'مدیر شرکت', 'description' => 'مدیریت تمام ماژول‌ها و نمایندگی‌های متعلق به شرکت در محدوده شرکت',
            'parent' => null,
            'permissions' => Permission::query()->whereNotIn('slug', ['users.manage_permissions'])->pluck('slug')->all(),
        ]);

        $roles = [];
        foreach ($definitions as $definition) {
            if ($definition['scope'] === 'agency_definition') continue;
            $roles[$definition['slug']] = $this->syncSystemRole($definition, $roles, $permissionIds);
        }

        // Agency role definitions are materialized only inside each real agency; no template role is stored.
        $agencyRoleDefinitions = array_values(array_filter(
            $definitions,
            fn (array $definition) => $definition['scope'] === 'agency_definition'
        ));

        foreach (Agency::query()->orderBy('id')->get() as $agency) {
            $agencyRoles = [];
            foreach ($agencyRoleDefinitions as $agencyDefinition) {
                $definition = $agencyDefinition;
                $definition['scope'] = 'agency';
                $definition['key'] = Role::scopeKey('agency', $agency->id);
                $definition['agency_id'] = $agency->id;
                $agencyRoles[$definition['slug']] = $this->syncSystemRole($definition, $agencyRoles, $permissionIds);
            }
        }
    }

    private function syncSystemRole(array $definition, array $roles, $permissionIds): Role
    {
        $parent = $definition['parent'] ? ($roles[$definition['parent']] ?? null) : null;

        $role = Role::withTrashed()->firstOrNew([
            'scope_key' => $definition['key'],
            'slug' => $definition['slug'],
        ]);

        if ($role->trashed()) {
            $role->restore();
        }

        $role->fill([
            'scope' => $definition['scope'],
            'scope_key' => $definition['key'],
            'agency_id' => $definition['agency_id'] ?? null,
            'name' => $definition['name'],
            'description' => $definition['description'],
            'parent_id' => $parent?->id,
            'is_system' => true,
        ])->save();

        $missingSlugs = collect($definition['permissions'])
            ->reject(fn (string $slug) => isset($permissionIds[$slug]))
            ->unique()->values()->all();
        if ($missingSlugs) {
            throw new RuntimeException('RoleSeeder references missing permission slugs: '.implode(', ', $missingSlugs));
        }

        $ids = collect($definition['permissions'])
            ->map(fn (string $slug) => $permissionIds[$slug])
            ->unique()
            ->values()
            ->all();

        // Reconcile permissions and their default organization scope; custom roles are untouched.
        $permissionSync = collect($ids)->mapWithKeys(fn (string $id) => [$id => ['scope' => $definition['scope'] === 'company' ? 'company' : 'agency']])->all();
        $role->permissions()->sync($permissionSync);
        $role->deniedPermissions()->sync([]);

        return $role;
    }
}
