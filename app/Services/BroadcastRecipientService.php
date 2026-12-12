<?php

namespace App\Services;

use App\Models\EmailUnsubscribe;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Mengumpulkan alamat email penerima broadcast dari dua sumber:
 * 1. Email akun terdaftar (tabel users).
 * 2. Email tujuan transaksi yang sukses (transactions.target_field_1).
 *    Banyak transaksi dibelikan admin, tetapi email tujuannya tetap
 *    email pelanggan asli, jadi tetap valid sebagai penerima.
 *
 * Hasil digabung, didedupe (tidak peka huruf besar/kecil), divalidasi
 * formatnya, dan alamat yang sudah berhenti berlangganan dikecualikan.
 */
class BroadcastRecipientService
{
    /**
     * @return array{emails: array<int, string>, from_users: int, from_transactions: int, unsubscribed: int, total: int}
     */
    public static function collect(): array
    {
        $fromUsers = [];
        if (Schema::hasTable('users')) {
            foreach (User::query()->whereNotNull('email')->pluck('email') as $value) {
                $email = self::extractEmail($value);
                if ($email !== null) {
                    $fromUsers[$email] = true;
                }
            }
        }

        $fromTransactions = [];
        if (Schema::hasTable('transactions')) {
            $query = Transaction::query()
                ->whereIn('status', ['success', 'paid', 'SUCCESS', 'PAID'])
                ->whereNotNull('target_field_1');

            foreach ($query->pluck('target_field_1') as $value) {
                $email = self::extractEmail($value);
                if ($email !== null) {
                    $fromTransactions[$email] = true;
                }
            }
        }

        $unsubscribed = [];
        if (Schema::hasTable('email_unsubscribes')) {
            foreach (EmailUnsubscribe::query()->pluck('email') as $value) {
                $email = self::extractEmail($value);
                if ($email !== null) {
                    $unsubscribed[$email] = true;
                }
            }
        }

        $merged = $fromUsers + $fromTransactions;
        $excluded = 0;
        foreach (array_keys($unsubscribed) as $email) {
            if (isset($merged[$email])) {
                unset($merged[$email]);
                $excluded++;
            }
        }

        $emails = array_keys($merged);
        sort($emails);

        return [
            'emails' => $emails,
            'from_users' => count($fromUsers),
            'from_transactions' => count($fromTransactions),
            'unsubscribed' => $excluded,
            'total' => count($emails),
        ];
    }

    /**
     * Ambil alamat email valid dari sebuah nilai. Nilai target_field_1
     * bisa berupa ID game, nomor HP, atau gabungan seperti
     * "081234567890 / pelanggan@email.com"; yang bukan email dibuang.
     */
    public static function extractEmail($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return strtolower($value);
        }

        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $value, $matches)) {
            $candidate = strtolower($matches[0]);
            if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                return $candidate;
            }
        }

        return null;
    }
}
