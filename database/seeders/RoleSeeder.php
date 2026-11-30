<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $permissionIds = Permission::query()->pluck('id', 'slug');

        $companyEmployee = $this->seedRole('company', 'company', 'company.employee', 'کارمند شرکت', 'نقش پایه کارکنان شرکت', null, [
            'dashboard.view', 'profile.edit', 'profile.change_password', 'notifications.view', 'tasks.view',
        ], $permissionIds);

        $unitManager = $this->seedRole('company', 'company', 'company.unit_manager', 'مدیر واحد', 'مدیریت کاربران و فعالیت‌های واحد در محدوده مجاز', $companyEmployee, [
            'users.view', 'users.create', 'users.edit', 'users.manage_roles', 'roles.view', 'roles.create', 'roles.edit',
            'permissions.manage', 'units.view', 'tasks.view_team', 'tasks.assign',
        ], $permissionIds);

        $this->seedRole('company', 'company', 'company.sales_manager', 'مدیر فروش', 'مدیریت فرایند فروش، مشتریان و سفارشات شرکت', $unitManager, [
            'customers.view', 'customers.create', 'customers.edit', 'quotations.view', 'quotations.create', 'quotations.edit',
            'quotations.convert', 'orders.view', 'orders.create', 'orders.edit', 'opportunities.view', 'opportunities.create',
            'opportunities.edit', 'opportunities.assign', 'opportunities.change_stage', 'activities.view', 'activities.create',
        ], $permissionIds);

        $this->seedRole('company', 'company', 'company.marketing_manager', 'مدیر بازاریابی', 'مدیریت فعالیت‌ها و فرصت‌های بازاریابی شرکت', $unitManager, [
            'marketing.reports', 'opportunities.view', 'opportunities.create', 'opportunities.edit', 'opportunities.assign',
            'opportunities.change_stage', 'activities.view', 'activities.create',
        ], $permissionIds);

        $this->seedRole('company', 'company', 'company.accountant', 'حسابدار', 'مشاهده و انجام عملیات مالی مجاز', $companyEmployee, [
            'finance.accounts.view', 'finance.receipts.view', 'finance.receipts.create', 'finance.payments.view', 'finance.payments.create', 'finance.reports.view', 'invoices.view', 'invoices.create', 'invoices.create_official',
            'invoices.create_unofficial', 'orders.view',
        ], $permissionIds);

        $this->seedRole('company', 'company', 'company.production_manager', 'مدیر تولید', 'مدیریت عملیات تولید در محدوده مجاز', $companyEmployee, [
            'products.view', 'products.create', 'products.edit', 'products.manage_configuration', 'tasks.view_team',
            'tasks.create', 'tasks.edit', 'tasks.assign', 'tasks.manage_workflow',
        ], $permissionIds);

        $this->seedRole('company', 'company', 'company.warehouse_manager', 'مدیر انبار', 'مدیریت انبار و گردش موجودی', $companyEmployee, [
            'inventory.view', 'inventory.adjust', 'inventory.transfer', 'inventory.charge', 'inventory.discharge',
            'warehouses.manage', 'products.view', 'orders.view',
        ], $permissionIds);

        $agencyEmployee = $this->seedRole('agency_template', 'agency-template', 'agency.employee', 'کارمند نمایندگی', 'نقش پایه کارکنان نمایندگی؛ پس از ایجاد نمایندگی از این الگو کپی شود', null, [
            'dashboard.view', 'profile.edit', 'profile.change_password', 'notifications.view', 'tasks.view',
            'customers.view', 'opportunities.view', 'activities.view',
        ], $permissionIds);

        $this->seedRole('agency_template', 'agency-template', 'agency.manager', 'مدیر نمایندگی', 'مدیریت کاربران، مشتریان و عملیات همان نمایندگی؛ بدون دسترسی به شرکت یا نمایندگی‌های دیگر', $agencyEmployee, [
            'users.view', 'users.create', 'users.edit', 'users.manage_roles', 'roles.view', 'roles.create', 'roles.edit',
            'permissions.manage', 'customers.create', 'customers.edit', 'opportunities.create', 'opportunities.edit',
            'opportunities.assign', 'opportunities.change_stage', 'activities.create', 'quotations.view', 'quotations.create',
            'orders.view', 'orders.create', 'marketing.reports',
        ], $permissionIds);

        $this->seedRole('agency_template', 'agency-template', 'agency.sales_manager', 'مدیر فروش نمایندگی', 'مدیریت فروش در محدوده همان نمایندگی', $agencyEmployee, [
            'customers.create', 'customers.edit', 'quotations.view', 'quotations.create', 'quotations.edit',
            'quotations.convert', 'orders.view', 'orders.create', 'opportunities.create', 'opportunities.edit',
            'opportunities.assign', 'opportunities.change_stage', 'activities.create',
        ], $permissionIds);

        $this->seedRole('agency_template', 'agency-template', 'agency.marketing_manager', 'مدیر بازاریابی نمایندگی', 'مدیریت بازاریابی و فرصت‌های همان نمایندگی', $agencyEmployee, [
            'marketing.reports', 'opportunities.create', 'opportunities.edit', 'opportunities.assign',
            'opportunities.change_stage', 'activities.create',
        ], $permissionIds);
    }

    private function seedRole(string $scope, string $scopeKey, string $slug, string $name, string $description, ?Role $parent, array $slugs, $permissionIds): Role
    {
        $role = Role::firstOrCreate(
            ['scope_key' => $scopeKey, 'slug' => $slug],
            ['scope' => $scope, 'agency_id' => null, 'name' => $name, 'description' => $description, 'parent_id' => $parent?->id, 'is_system' => true],
        );

        if ($role->wasRecentlyCreated) {
            $ids = collect($slugs)->map(fn ($permission) => $permissionIds[$permission] ?? null)->filter()->values()->all();
            $role->permissions()->sync($ids);
        }

        return $role;
    }
}
