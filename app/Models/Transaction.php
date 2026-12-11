<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;
    
    // We are using UUIDs
    public $incrementing = false;
    protected $keyType = 'string';

    protected $guarded = [];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
    
    public function gameProduct()
    {
        return $this->belongsTo(GameProduct::class, 'game_product_id');
    }

    public function product()
    {
        return $this->belongsTo(GameProduct::class, 'game_product_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Rincian barang bila transaksi ini adalah pembayaran keranjang
     * belanja (beberapa produk berbeda, satu pembayaran). Transaksi
     * biasa satu produk tidak punya baris di sini.
     */
    public function items()
    {
        return $this->hasMany(TransactionItem::class, 'transaction_id', 'id');
    }

    /**
     * Apakah transaksi ini pembayaran keranjang belanja. Penanda utama
     * ada di snap_token (cart: true) agar pemeriksaan ini murah dan
     * tidak bergantung pada tabel transaction_items sudah ada atau belum.
     */
    public function isCart(): bool
    {
        if (!empty($this->snap_token)) {
            $decoded = json_decode((string) $this->snap_token, true);
            if (is_array($decoded) && !empty($decoded['cart'])) {
                return true;
            }
        }

        return false;
    }
}
