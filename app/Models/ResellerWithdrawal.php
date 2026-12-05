<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResellerWithdrawal extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'proof_sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function destinationLabel(): string
    {
        return $this->destination_type === 'ewallet'
            ? 'E-Wallet ' . $this->destination_name
            : 'Bank ' . $this->destination_name;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => 'Menunggu',
        };
    }
}
