<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\Company;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Database\Seeder;

class MembershipSeeder extends Seeder
{
    public function run(): void
    {
        $defaultCompany = Company::query()->where('code', 'HAMAREH')->first();
        if (! $defaultCompany) return;

        User::query()->chunkById(200, function ($users) use ($defaultCompany) {
            foreach ($users as $user) {
                if (Membership::query()->where('user_id', $user->id)->where('status', 'active')->exists()) continue;

                $agency = $user->agency_id ? Agency::query()->find($user->agency_id) : null;
                Membership::query()->create([
                    'user_id' => $user->id,
                    'company_id' => $agency?->company_id ?? $defaultCompany->id,
                    'agency_id' => $agency?->id,
                    'is_primary' => true,
                    'status' => 'active',
                    'started_at' => $user->created_at ?? now(),
                ]);
            }
        });
    }
}
