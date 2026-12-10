<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('xendit_payment_request_id')->nullable()->after('midtrans_order_id');
            $table->text('xendit_qr_string')->nullable()->after('xendit_payment_request_id');
            $table->timestamp('xendit_expires_at')->nullable()->after('xendit_qr_string');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['xendit_payment_request_id', 'xendit_qr_string', 'xendit_expires_at']);
        });
    }
};
