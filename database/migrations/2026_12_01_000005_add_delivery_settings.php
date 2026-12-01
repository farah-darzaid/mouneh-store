<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->decimal('delivery_fee', 6, 2)->default(1.00);
            $table->decimal('free_delivery_over', 8, 2)->nullable();
            $table->decimal('min_order', 8, 2)->default(0);
            $table->boolean('accepting_orders')->default(true);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('delivery_fee', 6, 2)->default(0)->after('area');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('delivery_fee');
        });

        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['delivery_fee', 'free_delivery_over', 'min_order', 'accepting_orders']);
        });
    }
};
