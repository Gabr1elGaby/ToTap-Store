<?php

namespace App\Services;

use App\Jobs\SendBroadcastBatch;
use App\Models\EmailBroadcast;
use Illuminate\Support\Facades\Schema;

/**
 * Memulai pengiriman broadcast email, baik yang dikirim langsung dari
 * halaman admin maupun yang dijadwalkan dan baru jatuh tempo.
 *
 * Daftar penerima selalu dikumpulkan saat pengiriman dimulai, bukan saat
 * broadcast dibuat, supaya pelanggan baru ikut menerima dan yang baru
 * berhenti berlangganan tetap dikecualikan.
 */
class BroadcastDispatchService
{
    /** Jumlah alamat per job antrean. */
    const BATCH_SIZE = 50;

    /**
     * Masukkan broadcast ke antrean pengiriman.
     *
     * Mengembalikan jumlah penerima. Bila tidak ada penerima yang valid,
     * broadcast ditandai gagal dan tidak ada job yang dibuat.
     */
    public static function startSending(EmailBroadcast $broadcast, ?array $emails = null): int
    {
        if ($emails === null) {
            $emails = BroadcastRecipientService::collect()['emails'];
        }

        if (count($emails) === 0) {
            $broadcast->update([
                'recipients_count' => 0,
                'status' => 'failed',
            ]);

            return 0;
        }

        $broadcast->update([
            'recipients_count' => count($emails),
            'status' => 'queued',
        ]);

        foreach (array_chunk($emails, self::BATCH_SIZE) as $chunk) {
            SendBroadcastBatch::dispatch($broadcast->id, $chunk);
        }

        return count($emails);
    }

    /**
     * Mulai pengiriman semua broadcast terjadwal yang waktunya sudah tiba.
     *
     * Dipanggil scheduler tiap menit, sebelum antrean diproses, supaya
     * batch pertamanya bisa langsung terkirim pada menit yang sama.
     * Mengembalikan jumlah broadcast yang mulai dikirim.
     */
    public static function dispatchDue(): int
    {
        // Hosting yang belum migrate tidak boleh membuat scheduler error.
        if (!Schema::hasTable('email_broadcasts') || !Schema::hasColumn('email_broadcasts', 'scheduled_at')) {
            return 0;
        }

        $due = EmailBroadcast::query()
            ->where('status', 'terjadwal')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->get();

        $started = 0;
        foreach ($due as $broadcast) {
            // Klaim broadcast secara atomik: hanya proses yang berhasil
            // mengubah status dari terjadwal yang boleh mengirimnya,
            // supaya tidak terkirim dua kali bila scheduler tumpang tindih
            // atau jadwalnya dibatalkan pada saat yang bersamaan.
            $claimed = EmailBroadcast::query()
                ->where('id', $broadcast->id)
                ->where('status', 'terjadwal')
                ->update(['status' => 'queued']);

            if ($claimed === 1) {
                self::startSending($broadcast->refresh());
                $started++;
            }
        }

        return $started;
    }
}
