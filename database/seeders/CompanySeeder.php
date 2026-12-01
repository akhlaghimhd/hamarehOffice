<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        Company::query()->withTrashed()->updateOrCreate(
            ['code' => 'HAMAREH'],
            ['name' => 'هوشمند آرمان هماره', 'status' => 'active', 'deleted_at' => null]
        );
    }
}
