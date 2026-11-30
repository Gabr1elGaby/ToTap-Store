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

    public function products()
    {
        return $this->hasMany(GameProduct::class);
    }
}
