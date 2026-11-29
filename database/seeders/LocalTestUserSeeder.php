<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class LocalTestUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('حساب آزمایشی فقط در محیط local یا testing ساخته می‌شود.');
            return;
        }

        $user = User::withTrashed()->firstOrNew(['email' => 'test@example.com']);

        if ($user->exists && $user->trashed()) {
            $user->restore();
        }

        $user->forceFill([
            'name' => 'کاربر',
            'last_name' => 'آزمایشی',
            'employee_code' => 'TEST-00001',
            'email' => 'test@example.com',
            'email_verified_at' => now(),
            'password' => 'Test1234!',
            'user_type' => 'admin',
            'status' => 'active',
        ])->save();

        $this->command?->info('حساب آزمایشی test@example.com با رمز Test1234! آماده است.');
    }
}
