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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_code', 12)->nullable()->unique()->after('id');
        });

        // أي طلب قديم (تجريبي) بياخد كود
        foreach (DB::table('orders')->whereNull('tracking_code')->pluck('id') as $id) {
            DB::table('orders')->where('id', $id)->update([
                'tracking_code' => strtoupper(Str::random(8)),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tracking_code']);
            $table->dropColumn('tracking_code');
        });
    }
};
