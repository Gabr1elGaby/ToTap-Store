<?php

namespace App\Jobs;

use App\Mail\BroadcastMail;
use App\Models\EmailBroadcast;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Mengirim satu batch kecil email broadcast (bawaan 50 alamat per job)
 * supaya tidak membebani hosting dan tidak menabrak batas kirim per jam.
 */
class SendBroadcastBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Satu kali percobaan saja: kalau job diulang, pelanggan yang sudah
     * menerima bisa menerima email yang sama dua kali.
     */
    public $tries = 1;

    public $timeout = 300;

    protected $broadcastId;
    protected $emails;

    public function __construct(int $broadcastId, array $emails)
    {
        $this->broadcastId = $broadcastId;
        $this->emails = $emails;
    }

    public function handle(): void
    {
        $broadcast = EmailBroadcast::find($this->broadcastId);
        if (!$broadcast) {
            return;
        }

        // Pengaman: broadcast yang masih terjadwal atau sudah dibatalkan
        // tidak boleh terkirim, apa pun isi antreannya.
        if (in_array($broadcast->status, ['terjadwal', 'dibatalkan'], true)) {
            return;
        }

        if ($broadcast->status === 'queued') {
            $broadcast->update(['status' => 'sending']);
        }

        foreach ($this->emails as $email) {
            try {
                Mail::to($email)->send(new BroadcastMail(
                    $broadcast->subject,
                    $broadcast->body,
                    $email,
                    !empty($broadcast->image_path) ? url($broadcast->image_path) : null,
                    $broadcast->image_link ?? null
                ));
                $broadcast->increment('sent_count');
            } catch (\Throwable $e) {
                $broadcast->increment('failed_count');
                Log::warning('Broadcast email gagal terkirim', [
                    'broadcast_id' => $broadcast->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }

            // Jeda kecil antar email agar server email hosting tidak kewalahan.
            usleep(200000);
        }

        $broadcast->refresh();
        if (($broadcast->sent_count + $broadcast->failed_count) >= $broadcast->recipients_count) {
            $broadcast->update([
                'status' => $broadcast->failed_count > 0 && $broadcast->sent_count === 0 ? 'failed' : 'completed',
            ]);
        }
    }
}
