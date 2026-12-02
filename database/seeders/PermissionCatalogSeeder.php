<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionCatalogSeeder extends Seeder
{
    /**
     * Seed permissions from Documents/03-Permissions-Catalog.md.
     * This seeder is idempotent and does not delete catalog entries.
     */
    public function run(): void
    {
        $permissions = [
            ['slug' => "users.view", 'name' => "مشاهده لیست کاربران (محدوده خود)", 'module' => "users", 'description' => "مشاهده لیست کاربران (محدوده خود)"],
            ['slug' => "users.view_all", 'name' => "مشاهده همه کاربران در محدوده مجاز", 'module' => "users", 'description' => "مشاهده همه کاربران در محدوده مجاز"],
            ['slug' => "users.create", 'name' => "ایجاد کاربر جدید", 'module' => "users", 'description' => "ایجاد کاربر جدید"],
            ['slug' => "users.edit", 'name' => "ویرایش اطلاعات کاربران", 'module' => "users", 'description' => "ویرایش اطلاعات کاربران"],
            ['slug' => "users.delete", 'name' => "حذف نرم کاربر", 'module' => "users", 'description' => "حذف نرم کاربر"],
            ['slug' => "users.activate", 'name' => "فعال/غیرفعال کردن کاربر", 'module' => "users", 'description' => "فعال/غیرفعال کردن کاربر"],
            ['slug' => "users.reset_password", 'name' => "ریست کردن رمز عبور کاربران", 'module' => "users", 'description' => "ریست کردن رمز عبور کاربران"],
            ['slug' => "users.manage_roles", 'name' => "تخصیص و تغییر نقش کاربران", 'module' => "users", 'description' => "تخصیص و تغییر نقش کاربران"],
            ['slug' => "users.manage_permissions", 'name' => "تخصیص مجوز مستقیم به کاربر", 'module' => "users", 'description' => "تخصیص مجوز مستقیم به کاربر"],
            ['slug' => "roles.view", 'name' => "مشاهده نقش‌ها", 'module' => "roles", 'description' => "مشاهده نقش‌ها"],
            ['slug' => "roles.create", 'name' => "ایجاد نقش جدید", 'module' => "roles", 'description' => "ایجاد نقش جدید"],
            ['slug' => "roles.edit", 'name' => "ویرایش نقش", 'module' => "roles", 'description' => "ویرایش نقش"],
            ['slug' => "roles.delete", 'name' => "حذف نقش", 'module' => "roles", 'description' => "حذف نقش"],
            ['slug' => "permissions.view", 'name' => "مشاهده لیست مجوزها", 'module' => "permissions", 'description' => "مشاهده لیست مجوزها"],
            ['slug' => "permissions.manage", 'name' => "مدیریت مجوزها", 'module' => "permissions", 'description' => "مدیریت مجوزها"],
            ['slug' => "audit.view", 'name' => "مشاهده لاگ‌های سیستم", 'module' => "audit", 'description' => "مشاهده لاگ‌های سیستم"],
            ['slug' => "login_history.view", 'name' => "مشاهده تاریخچه ورود", 'module' => "login_history", 'description' => "مشاهده تاریخچه ورود"],
            ['slug' => "agencies.view", 'name' => "مشاهده نمایندگی‌ها", 'module' => "agencies", 'description' => "مشاهده نمایندگی‌ها"],
            ['slug' => "agencies.create", 'name' => "ایجاد نمایندگی", 'module' => "agencies", 'description' => "ایجاد نمایندگی"],
            ['slug' => "agencies.edit", 'name' => "ویرایش نمایندگی", 'module' => "agencies", 'description' => "ویرایش نمایندگی"],
            ['slug' => "agencies.delete", 'name' => "حذف نمایندگی", 'module' => "agencies", 'description' => "حذف نمایندگی"],
            ['slug' => "units.view", 'name' => "مشاهده واحدهای سازمانی", 'module' => "units", 'description' => "مشاهده واحدهای سازمانی"],
            ['slug' => "units.manage", 'name' => "مدیریت واحدهای سازمانی", 'module' => "units", 'description' => "مدیریت واحدهای سازمانی"],
            ['slug' => "hierarchy.manage", 'name' => "مدیریت روابط سلسله‌مراتبی", 'module' => "hierarchy", 'description' => "مدیریت روابط سلسله‌مراتبی"],
            ['slug' => "tasks.view", 'name' => "مشاهده تسک‌های خود", 'module' => "tasks", 'description' => "مشاهده تسک‌های خود"],
            ['slug' => "tasks.view_team", 'name' => "مشاهده تسک‌های زیرمجموعه / تیم", 'module' => "tasks", 'description' => "مشاهده تسک‌های زیرمجموعه / تیم"],
            ['slug' => "tasks.view_all", 'name' => "مشاهده تمام تسک‌های سیستم", 'module' => "tasks", 'description' => "مشاهده تمام تسک‌های سیستم"],
            ['slug' => "tasks.create", 'name' => "ایجاد تسک دستی", 'module' => "tasks", 'description' => "ایجاد تسک دستی"],
            ['slug' => "tasks.edit", 'name' => "ویرایش تسک", 'module' => "tasks", 'description' => "ویرایش تسک"],
            ['slug' => "tasks.assign", 'name' => "ارجاع و تخصیص تسک", 'module' => "tasks", 'description' => "ارجاع و تخصیص تسک"],
            ['slug' => "tasks.change_status", 'name' => "تغییر وضعیت تسک", 'module' => "tasks", 'description' => "تغییر وضعیت تسک"],
            ['slug' => "tasks.delete", 'name' => "حذف تسک", 'module' => "tasks", 'description' => "حذف تسک"],
            ['slug' => "tasks.comment", 'name' => "افزودن کامنت به تسک", 'module' => "tasks", 'description' => "افزودن کامنت به تسک"],
            ['slug' => "tasks.manage_workflow", 'name' => "مدیریت وضعیت‌ها و قوانین گردش‌کار", 'module' => "tasks", 'description' => "مدیریت وضعیت‌ها و قوانین گردش‌کار"],
            ['slug' => "products.view", 'name' => "مشاهده محصولات", 'module' => "products", 'description' => "مشاهده محصولات"],
            ['slug' => "products.create", 'name' => "ایجاد محصول", 'module' => "products", 'description' => "ایجاد محصول"],
            ['slug' => "products.edit", 'name' => "ویرایش محصول", 'module' => "products", 'description' => "ویرایش محصول"],
            ['slug' => "products.delete", 'name' => "حذف محصول", 'module' => "products", 'description' => "حذف محصول"],
            ['slug' => "products.manage_configuration", 'name' => "مدیریت پیکربندی و قواعد", 'module' => "products", 'description' => "مدیریت پیکربندی و قواعد"],
            ['slug' => "customers.view", 'name' => "مشاهده مشتریان", 'module' => "customers", 'description' => "مشاهده مشتریان"],
            ['slug' => "customers.create", 'name' => "ایجاد مشتری", 'module' => "customers", 'description' => "ایجاد مشتری"],
            ['slug' => "customers.edit", 'name' => "ویرایش مشتری", 'module' => "customers", 'description' => "ویرایش مشتری"],
            ['slug' => "customers.delete", 'name' => "حذف مشتری", 'module' => "customers", 'description' => "حذف مشتری"],
            ['slug' => "quotations.view", 'name' => "مشاهده پیش‌فاکتورها", 'module' => "quotations", 'description' => "مشاهده پیش‌فاکتورها"],
            ['slug' => "quotations.create", 'name' => "ایجاد پیش‌فاکتور", 'module' => "quotations", 'description' => "ایجاد پیش‌فاکتور"],
            ['slug' => "quotations.edit", 'name' => "ویرایش پیش‌فاکتور", 'module' => "quotations", 'description' => "ویرایش پیش‌فاکتور"],
            ['slug' => "quotations.convert", 'name' => "تبدیل پیش‌فاکتور به سفارش", 'module' => "quotations", 'description' => "تبدیل پیش‌فاکتور به سفارش"],
            ['slug' => "orders.view", 'name' => "مشاهده سفارشات", 'module' => "orders", 'description' => "مشاهده سفارشات"],
            ['slug' => "orders.create", 'name' => "ثبت سفارش", 'module' => "orders", 'description' => "ثبت سفارش"],
            ['slug' => "orders.edit", 'name' => "ویرایش سفارش", 'module' => "orders", 'description' => "ویرایش سفارش"],
            ['slug' => "orders.cancel", 'name' => "لغو سفارش", 'module' => "orders", 'description' => "لغو سفارش"],
            ['slug' => "invoices.view", 'name' => "مشاهده فاکتورها", 'module' => "invoices", 'description' => "مشاهده فاکتورها"],
            ['slug' => "invoices.create", 'name' => "صدور فاکتور", 'module' => "invoices", 'description' => "صدور فاکتور"],
            ['slug' => "invoices.create_official", 'name' => "صدور فاکتور رسمی", 'module' => "invoices", 'description' => "صدور فاکتور رسمی"],
            ['slug' => "invoices.create_unofficial", 'name' => "صدور فاکتور غیررسمی", 'module' => "invoices", 'description' => "صدور فاکتور غیررسمی"],
            ['slug' => "inventory.view", 'name' => "مشاهده موجودی", 'module' => "inventory", 'description' => "مشاهده موجودی"],
            ['slug' => "inventory.adjust", 'name' => "اصلاح موجودی", 'module' => "inventory", 'description' => "اصلاح موجودی"],
            ['slug' => "inventory.transfer", 'name' => "انتقال بین انبارها", 'module' => "inventory", 'description' => "انتقال بین انبارها"],
            ['slug' => "inventory.charge", 'name' => "شارژ موجودی", 'module' => "inventory", 'description' => "شارژ موجودی"],
            ['slug' => "inventory.discharge", 'name' => "دشارژ موجودی", 'module' => "inventory", 'description' => "دشارژ موجودی"],
            ['slug' => "warehouses.manage", 'name' => "مدیریت انبارها", 'module' => "warehouses", 'description' => "مدیریت انبارها"],
            ['slug' => "production.view", 'name' => "مشاهده دستورات تولید", 'module' => "production", 'description' => "مشاهده دستورات تولید"],
            ['slug' => "production.create", 'name' => "ایجاد دستور تولید", 'module' => "production", 'description' => "ایجاد دستور تولید"],
            ['slug' => "production.edit", 'name' => "ویرایش دستور تولید", 'module' => "production", 'description' => "ویرایش دستور تولید"],
            ['slug' => "production.change_status", 'name' => "تغییر وضعیت تولید", 'module' => "production", 'description' => "تغییر وضعیت تولید"],
            ['slug' => "production.complete", 'name' => "تکمیل و اعلام اتمام تولید", 'module' => "production", 'description' => "تکمیل و اعلام اتمام تولید"],
            ['slug' => "procurement.request", 'name' => "ثبت درخواست خرید", 'module' => "procurement", 'description' => "ثبت درخواست خرید"],
            ['slug' => "procurement.receive", 'name' => "ثبت رسید کالا", 'module' => "procurement", 'description' => "ثبت رسید کالا"],
            ['slug' => "quality.inspect", 'name' => "ثبت نتیجه کنترل کیفیت", 'module' => "quality", 'description' => "ثبت نتیجه کنترل کیفیت"],
            ['slug' => "quality.manage_quarantine", 'name' => "مدیریت انبار قرنطینه", 'module' => "quality", 'description' => "مدیریت انبار قرنطینه"],
            ['slug' => "finance.accounts.view", 'name' => "مشاهده حساب‌های بانکی/صندوق", 'module' => "finance", 'description' => "مشاهده حساب‌های بانکی/صندوق"],
            ['slug' => "finance.accounts.manage", 'name' => "مدیریت حساب‌ها", 'module' => "finance", 'description' => "مدیریت حساب‌ها"],
            ['slug' => "finance.receipts.view", 'name' => "مشاهده دریافت‌ها", 'module' => "finance", 'description' => "مشاهده دریافت‌ها"],
            ['slug' => "finance.receipts.create", 'name' => "ثبت دریافت", 'module' => "finance", 'description' => "ثبت دریافت"],
            ['slug' => "finance.payments.view", 'name' => "مشاهده پرداخت‌ها", 'module' => "finance", 'description' => "مشاهده پرداخت‌ها"],
            ['slug' => "finance.payments.create", 'name' => "ثبت پرداخت", 'module' => "finance", 'description' => "ثبت پرداخت"],
            ['slug' => "finance.reports.view", 'name' => "مشاهده گزارش‌های مالی", 'module' => "finance", 'description' => "مشاهده گزارش‌های مالی"],
            ['slug' => "finance.agency_ledger.manage", 'name' => "مدیریت دفتر مالی نمایندگی‌ها", 'module' => "finance", 'description' => "ثبت و اصلاح گردش مالی در دفتر معین نمایندگی‌های شرکت"],
            ['slug' => "agencies.manage", 'name' => "مدیریت کامل نمایندگی‌ها", 'module' => "agencies", 'description' => "مدیریت کامل نمایندگی‌ها"],
            ['slug' => "agencies.settings", 'name' => "تنظیم سقف سفارش و نوع همکاری", 'module' => "agencies", 'description' => "تنظیم سقف سفارش و نوع همکاری"],
            ['slug' => "agencies.reports", 'name' => "مشاهده گزارش نمایندگی‌ها", 'module' => "agencies", 'description' => "مشاهده گزارش نمایندگی‌ها"],
            ['slug' => "agencies.manage_own_users", 'name' => "مدیریت کاربران نمایندگی خود", 'module' => "agencies", 'description' => "مدیریت کاربران نمایندگی خود"],
            ['slug' => "agencies.referrals.create", 'name' => "ارسال ارجاع به شرکت مادر", 'module' => "agencies", 'description' => "ثبت و ارسال درخواست یا اطلاعات به شرکت مادر در محدوده نمایندگی"],
            ['slug' => "opportunities.view", 'name' => "مشاهده فرصت‌ها", 'module' => "opportunities", 'description' => "مشاهده فرصت‌ها"],
            ['slug' => "opportunities.create", 'name' => "ایجاد فرصت", 'module' => "opportunities", 'description' => "ایجاد فرصت"],
            ['slug' => "opportunities.edit", 'name' => "ویرایش فرصت", 'module' => "opportunities", 'description' => "ویرایش فرصت"],
            ['slug' => "opportunities.assign", 'name' => "ارجاع فرصت", 'module' => "opportunities", 'description' => "ارجاع فرصت"],
            ['slug' => "opportunities.change_stage", 'name' => "تغییر وضعیت فرصت", 'module' => "opportunities", 'description' => "تغییر وضعیت فرصت"],
            ['slug' => "opportunities.convert", 'name' => "تبدیل فرصت به مشتری/سفارش", 'module' => "opportunities", 'description' => "تبدیل فرصت به مشتری/سفارش"],
            ['slug' => "activities.view", 'name' => "مشاهده فعالیت‌ها", 'module' => "activities", 'description' => "مشاهده فعالیت‌ها"],
            ['slug' => "activities.create", 'name' => "ثبت فعالیت", 'module' => "activities", 'description' => "ثبت فعالیت"],
            ['slug' => "activities.edit", 'name' => "ویرایش و به‌روزرسانی فعالیت", 'module' => "activities", 'description' => "ویرایش و تغییر وضعیت فعالیت‌های محدوده مجاز"],
            ['slug' => "marketing.reports", 'name' => "گزارش عملکرد بازاریابی", 'module' => "marketing", 'description' => "گزارش عملکرد بازاریابی"],
            ['slug' => "documents.view", 'name' => "مشاهده اسناد", 'module' => "documents", 'description' => "مشاهده اسناد"],
            ['slug' => "documents.upload", 'name' => "آپلود سند", 'module' => "documents", 'description' => "آپلود سند"],
            ['slug' => "documents.edit", 'name' => "ویرایش متادیتای سند", 'module' => "documents", 'description' => "ویرایش متادیتای سند"],
            ['slug' => "documents.delete", 'name' => "حذف سند", 'module' => "documents", 'description' => "حذف سند"],
            ['slug' => "documents.version", 'name' => "مدیریت نسخه‌ها", 'module' => "documents", 'description' => "مدیریت نسخه‌ها"],
            ['slug' => "documents.share", 'name' => "اشتراک‌گذاری سند", 'module' => "documents", 'description' => "اشتراک‌گذاری سند"],
            ['slug' => "documents.approve", 'name' => "تأیید یا رد سند", 'module' => "documents", 'description' => "تأیید یا رد سند"],
            ['slug' => "documents.manage_categories", 'name' => "مدیریت دسته‌بندی اسناد", 'module' => "documents", 'description' => "مدیریت دسته‌بندی اسناد"],
            ['slug' => "dashboard.view", 'name' => "مشاهده داشبورد", 'module' => "dashboard", 'description' => "مشاهده داشبورد"],
            ['slug' => "profile.edit", 'name' => "ویرایش پروفایل خود", 'module' => "profile", 'description' => "ویرایش پروفایل خود"],
            ['slug' => "profile.change_password", 'name' => "تغییر رمز عبور خود", 'module' => "profile", 'description' => "تغییر رمز عبور خود"],
            ['slug' => "notifications.view", 'name' => "مشاهده اعلان‌ها", 'module' => "notifications", 'description' => "مشاهده اعلان‌ها"],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                [
                    'name' => $permission['name'],
                    'module' => $permission['module'],
                    'description' => $permission['description'],
                ],
            );
        }

        $this->command?->info(count($permissions) . ' مجوز از کاتالوگ پروژه ثبت/به‌روزرسانی شد.');
    }
}
