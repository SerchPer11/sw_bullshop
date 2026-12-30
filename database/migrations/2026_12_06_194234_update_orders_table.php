<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('references')->after('postal_code')->nullable();
            $table->string('shipping_carrier')->after('references')->nullable();
            $table->string('tracking_number')->after('shipping_carrier')->nullable();
            $table->text('tracking_url')->after('tracking_number')->nullable();
            $table->timestamp('shipped_at')->after('tracking_number')->nullable();
            $table->timestamp('delivered_at')->after('shipped_at')->nullable();
        });
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->string('references')->after('phone')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('references');
            $table->dropColumn('shipping_carrier');
            $table->dropColumn('tracking_number');
            $table->dropColumn('tracking_url');
            $table->dropColumn('shipped_at');
            $table->dropColumn('delivered_at');
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropColumn('references');
        });
    }
};
