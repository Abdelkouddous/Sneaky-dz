<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stores how each order total is made up, and widens the amounts:
 * they are centimes, so decimal(10, 2) overflowed at 1,000,000 DA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('total_amount', 14, 2)->change();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('shipping_fee', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
        });

        // Earlier orders stored the items total only, without delivery or TVA.
        DB::table('orders')->update(['subtotal' => DB::raw('total_amount')]);
    }

    public function down(): void
    {
        // total_amount stays wide: narrowing it could fail on large orders.
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'shipping_fee', 'tax_amount']);
        });
    }
};
