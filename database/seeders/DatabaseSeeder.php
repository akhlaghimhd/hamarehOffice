<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed baseline system data.
     *
     * Development test users are intentionally not created here; use the
     * environment-guarded LocalTestUserSeeder explicitly when needed.
     */
    public function run(): void
    {
        $this->call(CompanySeeder::class);
        $this->call(PlatformModuleSeeder::class);
        $this->call(MembershipSeeder::class);
        $this->call(PermissionCatalogSeeder::class);
        $this->call(RoleSeeder::class);
    }
}
