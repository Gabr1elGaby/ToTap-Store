<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBroadcastBatch;
use App\Mail\BroadcastMail;
use App\Models\EmailBroadcast;
use App\Services\BroadcastRecipientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class BroadcastEmailController extends Controller
{
    /** Jumlah alamat per job antrean. */
    const BATCH_SIZE = 50;

    public function index()
    {
        $recipients = BroadcastRecipientService::collect();

        $history = Schema::hasTable('email_broadcasts')
            ? EmailBroadcast::query()->latest()->limit(20)->get()
            : collect();

        $pendingJobs = Schema::hasTable('jobs')
            ? DB::table('jobs')->count()
            : 0;

        return view('admin.broadcast.index', compact('recipients', 'history', 'pendingJobs'));
    }

    public function sendTest(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:150',
            'body' => 'required|string|max:20000',
        ]);

        $adminEmail = $request->user()->email;

        try {
            Mail::to($adminEmail)->send(new BroadcastMail(
                '[TES] ' . $validated['subject'],
                $validated['body'],
                $adminEmail
            ));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Email tes gagal terkirim: ' . $e->getMessage());
        }

        return back()->withInput()->with('success', 'Email tes terkirim ke ' . $adminEmail . '. Cek kotak masuk (dan folder spam) sebelum mengirim broadcast.');
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:150',
            'body' => 'required|string|max:20000',
        ]);

        $recipients = BroadcastRecipientService::collect();
        $emails = $recipients['emails'];

        if (count($emails) === 0) {
            return back()->withInput()->with('error', 'Tidak ada penerima yang valid, broadcast tidak dikirim.');
        }

        $broadcast = EmailBroadcast::create([
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'recipients_count' => count($emails),
            'status' => 'queued',
            'created_by' => $request->user()->id,
        ]);

        foreach (array_chunk($emails, self::BATCH_SIZE) as $chunk) {
            SendBroadcastBatch::dispatch($broadcast->id, $chunk);
        }

        return redirect()->route('admin.broadcast.index')
            ->with('success', 'Broadcast "' . $broadcast->subject . '" masuk antrean untuk ' . number_format(count($emails), 0, ',', '.') . ' penerima. Pengiriman berjalan bertahap lewat antrean; pantau statusnya di riwayat bawah.');
    }

    /**
     * Fallback bila queue worker tidak berjalan di hosting: proses antrean
     * langsung dari halaman admin, dibatasi waktu agar tidak timeout.
     */
    public function processQueue()
    {
        try {
            Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--max-time' => 45,
                '--tries' => 1,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses antrean: ' . $e->getMessage());
        }

        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;

        return back()->with('success', $pendingJobs > 0
            ? 'Antrean diproses sebagian, masih tersisa ' . $pendingJobs . ' batch. Klik lagi untuk melanjutkan.'
            : 'Antrean selesai diproses.');
    }
}
