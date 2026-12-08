<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('business_name');
            $table->text('need')->nullable();
            $table->string('social')->nullable();
            $table->string('domain')->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedSmallInteger('unique_code');
            $table->string('payment_method', 20)->default('transfer'); // transfer | qris
            // menunggu_bayar | verifikasi | konsultasi | pengerjaan | uji_coba | online | dibatalkan
            $table->string('status', 20)->default('menunggu_bayar')->index();
            $table->timestamp('pay_deadline')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('pic')->nullable();
            $table->date('eta')->nullable();
            $table->unsignedTinyInteger('revisions_left')->default(0);
            $table->json('materials')->nullable();
            $table->unsignedTinyInteger('maint_months')->default(0);
            $table->timestamp('maint_until')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('konsultasi_at')->nullable();
            $table->timestamp('pengerjaan_at')->nullable();
            $table->timestamp('uji_coba_at')->nullable();
            $table->timestamp('online_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // package | addon | upgrade
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('addon_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('target_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('qty')->default(1);
            $table->string('unit', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('order_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('actor', 20); // pelanggan | tim | sistem
            $table->text('message');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('category', 50);
            $table->string('title');
            $table->string('status', 20)->default('terbuka')->index(); // terbuka | diproses | selesai
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender', 20); // pelanggan | tim
            $table->text('body');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('order_logs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
