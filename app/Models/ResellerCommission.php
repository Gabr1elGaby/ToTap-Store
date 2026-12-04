<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerCommission extends Model
{
    protected $table = 'reseller_commissions';

    protected $fillable = [
        'reseller_user_id',
        'buyer_user_id',
        'transaction_id',
        'product_name',
        'category_code',
        'base_amount',
        'percent',
        'commission_amount',
    ];

    protected $casts = [
        'percent' => 'decimal:2',
    ];

    public function reseller()
    {
        return $this->belongsTo(User::class, 'reseller_user_id');
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }
}
