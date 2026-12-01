<?php

namespace Database\Seeders;

use App\Models\PlatformModule;
use Illuminate\Database\Seeder;

class PlatformModuleSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            ['slug' => 'users', 'name' => 'مدیریت کاربران', 'description' => 'حساب‌ها، عضویت و ساختار سازمانی', 'is_core' => true, 'sort_order' => 10, 'dependencies' => []],
            ['slug' => 'tasks', 'name' => 'تسک و گردش‌کار', 'description' => 'تسک‌ها و فرایندهای کاری', 'is_core' => false, 'sort_order' => 20, 'dependencies' => []],
            ['slug' => 'products', 'name' => 'محصولات', 'description' => 'کاتالوگ محصولات و مشخصات', 'is_core' => false, 'sort_order' => 30, 'dependencies' => []],
            ['slug' => 'marketing', 'name' => 'بازاریابی', 'description' => 'فرصت‌ها و فعالیت‌های بازاریابی', 'is_core' => false, 'sort_order' => 40, 'dependencies' => []],
            ['slug' => 'sales', 'name' => 'فروش', 'description' => 'مشتریان، پیش‌فاکتورها و سفارش‌ها', 'is_core' => false, 'sort_order' => 50, 'dependencies' => ['products']],
            ['slug' => 'production', 'name' => 'تولید', 'description' => 'دستورها و برنامه‌ریزی تولید', 'is_core' => false, 'sort_order' => 60, 'dependencies' => ['products', 'inventory']],
            ['slug' => 'inventory', 'name' => 'انبار و موجودی', 'description' => 'انبارها و گردش موجودی', 'is_core' => false, 'sort_order' => 70, 'dependencies' => ['products']],
            ['slug' => 'procurement', 'name' => 'خرید', 'description' => 'درخواست خرید و دریافت کالا', 'is_core' => false, 'sort_order' => 80, 'dependencies' => ['products', 'inventory']],
            ['slug' => 'quality', 'name' => 'کنترل کیفیت', 'description' => 'بازرسی و قرنطینه', 'is_core' => false, 'sort_order' => 90, 'dependencies' => ['production']],
            ['slug' => 'finance', 'name' => 'مالی', 'description' => 'حساب‌ها، دریافت‌ها، پرداخت‌ها و فاکتورها', 'is_core' => false, 'sort_order' => 100, 'dependencies' => []],
            ['slug' => 'documents', 'name' => 'مدیریت اسناد', 'description' => 'اسناد و نسخه‌های آن‌ها', 'is_core' => false, 'sort_order' => 110, 'dependencies' => []],
        ];

        foreach ($modules as $module) {
            PlatformModule::query()->updateOrCreate(
                ['slug' => $module['slug']],
                $module + ['is_active' => true]
            );
        }
    }
}
