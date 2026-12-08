<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerReview extends Model
{
    use HasFactory;

    protected $table = 'customer_reviews';

    protected $fillable = [
        'order_id',
        'order_type',
        'user_id',
        'customer_name',
        'customer_contact',
        'product_name',
        'rating',
        'review_text',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get partially masked email or contact for public credibility (e.g. nat***8@gmail.com)
     */
    public function getMaskedContactAttribute(): string
    {
        $contact = null;

        // 1. If this review has an order_id, find the real transaction target email
        if (!empty($this->order_id)) {
            // Formulir ulasan menyimpan order_id dalam beberapa bentuk: nomor
            // invoice langsung, atau berawalan TRX- dari formulir checkout.
            // Samakan dengan cara admin mencocokkan ulasan ke transaksi.
            $orderKey = (string) $this->order_id;
            if (str_starts_with($orderKey, 'TRX-')) {
                $orderKey = substr($orderKey, 4);
            }

            // Priority: Transaction table (which stores target_field_1 with buyer email).
            // Jangan memakai kolom order_id pada tabel transactions: kolom itu
            // tidak ada, dan menyebutnya membuat seluruh pencarian ini gagal
            // sehingga email tujuan transaksi tidak pernah ditemukan.
            try {
                $trxQuery = \App\Models\Transaction::where('id', $orderKey);
                if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'invoice_number')) {
                    $trxQuery->orWhere('invoice_number', $orderKey);
                }
                $trx = $trxQuery->first();
                if ($trx && !empty($trx->target_field_1) && filter_var($trx->target_field_1, FILTER_VALIDATE_EMAIL)) {
                    $contact = $trx->target_field_1;
                }
            } catch (\Throwable $e) {}

            // Secondary: TopupTransaction table
            if (empty($contact)) {
                try {
                    $topupTrx = \App\Models\TopupTransaction::where('order_id', $orderKey)
                        ->orWhere('id', $orderKey)
                        ->first();
                    if ($topupTrx && !empty($topupTrx->target_id) && filter_var($topupTrx->target_id, FILTER_VALIDATE_EMAIL)) {
                        $contact = $topupTrx->target_id;
                    }
                } catch (\Throwable $e) {}
            }
        }

        // 2. Kontak yang tersimpan pada ulasan itu sendiri
        if (empty($contact) && !empty($this->customer_contact)) {
            $contact = $this->customer_contact;
        }

        // 3. Email akun penulis ulasan
        if (empty($contact) && $this->user && !empty($this->user->email)) {
            $contact = $this->user->email;
        }

        // 5. Mask valid Email cleanly (e.g. nathanagler48@gmail.com -> nat***8@gmail.com)
        if ($contact && filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            $parts = explode('@', $contact);
            $name = $parts[0];
            $domain = $parts[1] ?? 'gmail.com';
            $len = strlen($name);

            if ($len <= 2) {
                $masked = substr($name, 0, 1) . '***';
            } elseif ($len <= 4) {
                $masked = substr($name, 0, 2) . '***';
            } else {
                $masked = substr($name, 0, 3) . '***' . substr($name, -1);
            }

            return $masked . '@' . $domain;
        }

        // 6. Mask Phone number (e.g. 08123456789 -> 0812****789)
        if ($contact && preg_match('/^[0-9+]+$/', $contact)) {
            $digits = preg_replace('/[^0-9]/', '', $contact);
            $len = strlen($digits);
            if ($len >= 9) {
                return substr($digits, 0, 4) . '****' . substr($digits, -3);
            }
            return substr($digits, 0, 2) . '***' . substr($digits, -1);
        }

        // 7. Tidak ada kontak yang terkait ulasan ini: tampilkan label netral,
        // jangan mengarang email dan jangan memakai email pelanggan lain.
        return 'Pembeli Terverifikasi';
    }
}
