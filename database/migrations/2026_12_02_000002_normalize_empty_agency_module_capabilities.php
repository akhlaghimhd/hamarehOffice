<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('agency_module_entitlements')->whereNotNull('capabilities')->get(['id', 'capabilities'])->each(function ($row) {
            $capabilities = is_array($row->capabilities) ? $row->capabilities : json_decode($row->capabilities, true);
            if ($capabilities === []) {
                DB::table('agency_module_entitlements')->where('id', $row->id)->update(['capabilities' => null]);
            }
        });
    }

    public function down(): void
    {
        // Null represents an unrestricted module entitlement; converting it back would change access semantics.
    }
};
