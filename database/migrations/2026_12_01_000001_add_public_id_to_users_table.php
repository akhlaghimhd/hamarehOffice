<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('public_id', 16)->nullable()->unique()->after('id');
        });

        DB::table('users')->whereNull('public_id')->orderBy('id')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                do {
                    $publicId = Str::random(16);
                } while (DB::table('users')->where('public_id', $publicId)->exists());

                DB::table('users')->where('id', $user->id)->update(['public_id' => $publicId]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};
