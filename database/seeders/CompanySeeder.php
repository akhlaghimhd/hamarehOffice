<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::withTrashed()->firstOrNew(['code' => 'HAMAREH']);
        if ($company->exists && $company->trashed()) $company->restore();

        $company->fill(['name' => 'هوشمند آرمان هماره', 'status' => 'active'])->save();
    }
}
