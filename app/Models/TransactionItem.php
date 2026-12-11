<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu barang di dalam transaksi keranjang belanja.
 *
 * Transaksi induk (transactions) tetap satu baris untuk satu pembayaran,
 * sedangkan tiap barang yang dibeli punya baris sendiri di sini lengkap
 * dengan data tujuan, harga setelah promo, dan status pengirimannya.
 */
class TransactionItem extends Model
{
    protected $guarded = [];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id', 'id');
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function gameProduct()
    {
        return $this->belongsTo(GameProduct::class, 'game_product_id');
    }

    /**
     * Buat tabel transaction_items secara lazy bila migrasi belum
     * dijalankan di hosting, mengikuti pola pengaman runtime yang sama
     * dengan fitur lain di codebase ini. Migrasi resmi tetap disediakan.
     */
    public static function ensureSchema(): void
    {
        try {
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
                    $table->string('status', 20)->default('pending')->index();
                    $table->string('provider_trx_id')->nullable();
                    $table->text('provider_sn')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Tabel mungkin baru saja dibuat proses lain; abaikan.
        }
    }
}
