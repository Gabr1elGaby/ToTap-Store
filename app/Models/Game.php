<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'developer',
        'description',
        'category',
        'thumbnail',
        'cover_image',
        'guide_text',
        'is_active',
        'requires_zone_id',
        'target_field_1',
        'target_field_2',
        'target_field_1_help',
        'target_field_1_placeholder',
        'target_field_2_placeholder',
        'transfer_min_amount',
        'transfer_max_amount',
        'transfer_fee_type',
        'transfer_fee_value',
    ];

    /**
     * Apakah game ini termasuk kategori top up game (bukan aplikasi
     * premium/streaming). Mengikuti pengelompokan yang dipakai daftar
     * game admin: kategori kosong, Mobile Game, PC Game, dan Voucher
     * dianggap game, sedangkan yang mengandung kata aplikasi, streaming,
     * atau entertainment dianggap bukan game.
     */
    public function isGameCategory(): bool
    {
        $category = trim((string) ($this->category ?? ''));
        if ($category === '') {
            return true;
        }
        $lower = strtolower($category);
        if (in_array($lower, ['mobile game', 'pc game', 'voucher'], true)) {
            return true;
        }
        foreach (['aplikasi', 'streaming', 'entertainment'] as $needle) {
            if (str_contains($lower, $needle)) {
                return false;
            }
        }
        return true;
    }

    public function products()
    {
        return $this->hasMany(GameProduct::class);
    }
}
