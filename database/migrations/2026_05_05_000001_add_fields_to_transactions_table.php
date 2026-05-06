<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['pending', 'cancel', 'success'])->default('pending')->after('payment_method');
            $table->enum('delivery_method', ['diambil', 'diantar'])->nullable()->after('status');
            $table->decimal('shipping_cost', 12, 2)->default(0)->after('delivery_method');
            $table->string('customer_name')->nullable()->after('shipping_cost');
            $table->string('customer_phone')->nullable()->after('customer_name');
            $table->text('customer_address')->nullable()->after('customer_phone');
            $table->text('customer_note')->nullable()->after('customer_address');
            $table->decimal('latitude', 10, 8)->nullable()->after('customer_note');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            $table->string('snap_token')->nullable()->after('longitude');
            $table->string('midtrans_order_id')->nullable()->after('snap_token');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'delivery_method',
                'shipping_cost',
                'customer_name',
                'customer_phone',
                'customer_address',
                'customer_note',
                'latitude',
                'longitude',
                'snap_token',
                'midtrans_order_id',
            ]);
        });
    }
};