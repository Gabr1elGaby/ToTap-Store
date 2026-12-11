<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rincian barang untuk transaksi keranjang belanja (beberapa produk
     * berbeda dalam satu pembayaran). Transaksi induk tetap satu baris di
     * tabel transactions; tiap barang punya baris sendiri di sini dengan
     * data tujuan, harga, dan status pengiriman masing masing.
     *
     * transaction_id sengaja string longgar tanpa foreign key keras agar
     * aman mengikuti pola id transaksi yang berupa nomor invoice.
     */
    public function up(): void
    {
        if (!Schema::hasTable('transaction_items')) {
            Schema::create('transaction_items', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_id', 100)->index();
                $table->unsignedBigInteger('game_id')->nullable();
                $table->unsignedBigInteger('game_product_id')->nullable();
                $table->string('product_name');
                $table->string('target_field_1');
                $table->string('target_field_2')->nullable();
                $table->unsignedBigInteger('price_original')->default(0);
                $table->unsignedBigInteger('price_final')->default(0);
                $table->unsignedBigInteger('discount_amount')->default(0);
                $table->unsignedBigInteger('price_modal')->default(0);
                $table->string('status', 20)->default('pending')->index(); // pending | processing | success | refunded
                $table->string('provider_trx_id')->nullable();
                $table->text('provider_sn')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
