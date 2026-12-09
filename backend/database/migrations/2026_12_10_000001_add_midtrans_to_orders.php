<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // ID transaksi yang dikirim ke Midtrans. Berbeda dari kolom code karena
            // Midtrans menolak order_id yang sama dipakai dua kali.
            $table->string('midtrans_order_id', 40)->nullable()->unique()->after('payment_method');
            $table->string('midtrans_status', 30)->nullable()->after('midtrans_order_id');
            $table->string('midtrans_type', 30)->nullable()->after('midtrans_status');
            $table->unsignedTinyInteger('pay_attempt')->default(0)->after('midtrans_type');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['midtrans_order_id', 'midtrans_status', 'midtrans_type', 'pay_attempt']);
        });
    }
};
