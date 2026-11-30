<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->uuid('agency_id')->nullable()->index()->after('actor_id');
        });

        $legacy = DB::table('audit_logs')->join('users', 'users.id', '=', 'audit_logs.actor_id')
            ->whereNotNull('users.agency_id')->select('audit_logs.id', 'users.agency_id')->get();
        foreach ($legacy as $entry) DB::table('audit_logs')->where('id', $entry->id)->update(['agency_id' => $entry->agency_id]);
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['agency_id']);
            $table->dropColumn('agency_id');
        });
    }
};
