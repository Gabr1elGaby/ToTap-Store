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
        $validated = $this->validateBroadcast($request);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->storeBroadcastImage($request->file('image'));
            if ($imagePath === null) {
                return back()->withInput()->with('error', 'Gambar tidak bisa diproses di server ini. Unggah ulang dalam format JPG atau PNG.');
            }
        }

        $adminEmail = $request->user()->email;

        try {
            Mail::to($adminEmail)->send(new BroadcastMail(
                '[TES] ' . $validated['subject'],
                $validated['body'],
                $adminEmail,
                $imagePath ? url($imagePath) : null,
                $validated['image_link'] ?? null
            ));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Email tes gagal terkirim: ' . $e->getMessage());
        }

        return back()->withInput()->with('success', 'Email tes terkirim ke ' . $adminEmail . '. Cek kotak masuk (dan folder spam) sebelum mengirim broadcast.');
    }

    public function send(Request $request)
    {
        $validated = $this->validateBroadcast($request);

        $recipients = BroadcastRecipientService::collect();
        $emails = $recipients['emails'];

        if (count($emails) === 0) {
            return back()->withInput()->with('error', 'Tidak ada penerima yang valid, broadcast tidak dikirim.');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->storeBroadcastImage($request->file('image'));
            if ($imagePath === null) {
                return back()->withInput()->with('error', 'Gambar tidak bisa diproses di server ini. Unggah ulang dalam format JPG atau PNG.');
            }
        }

        $data = [
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'recipients_count' => count($emails),
            'status' => 'queued',
            'created_by' => $request->user()->id,
        ];
        // Kolom gambar hanya diisi bila migration-nya sudah jalan, supaya
        // broadcast tetap bisa dikirim walau hosting belum migrate.
        if (Schema::hasColumn('email_broadcasts', 'image_path')) {
            $data['image_path'] = $imagePath;
            $data['image_link'] = $validated['image_link'] ?? null;
        }

        $broadcast = EmailBroadcast::create($data);

        foreach (array_chunk($emails, self::BATCH_SIZE) as $chunk) {
            SendBroadcastBatch::dispatch($broadcast->id, $chunk);
        }

        return redirect()->route('admin.broadcast.index')
            ->with('success', 'Broadcast "' . $broadcast->subject . '" masuk antrean untuk ' . number_format(count($emails), 0, ',', '.') . ' penerima. Pengiriman berjalan bertahap lewat antrean; pantau statusnya di riwayat bawah.');
    }

    private function validateBroadcast(Request $request): array
    {
        return $request->validate([
            'subject' => 'required|string|max:150',
            'body' => 'required|string|max:20000',
            // WebP diterima untuk diunggah tetapi selalu diubah ke JPG,
            // karena dukungan WebP di klien email masih buruk.
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'image_link' => 'nullable|url|max:500',
        ], [
            'image.mimes' => 'Gambar poster harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar poster maksimal 2 MB.',
            'image_link.url' => 'Link tujuan gambar harus berupa alamat lengkap, contoh: https://totapstore.com',
        ]);
    }

    /**
     * Simpan poster broadcast dan kembalikan path relatifnya
     * (images/nama-file), atau null bila gambar tidak bisa diproses.
     *
     * Mengikuti pola PromoSettingController: berkas disimpan ke
     * public_path('images') lalu disalin ke <root>/images, karena
     * hosting mengangkat public ke public_html dan /images/... dibaca
     * dari folder images di root proyek.
     *
     * Bila GD tersedia, gambar selalu ditulis ulang sebagai JPG
     * (lebar maksimal 1200 piksel, kualitas 82) supaya email ringan
     * dan formatnya didukung semua klien email, termasuk unggahan
     * WebP/PNG. Tanpa GD, JPG/PNG disimpan apa adanya dan WebP
     * ditolak (null) karena tidak bisa diubah ke JPG.
     */
    private function storeBroadcastImage($file): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $filename = 'broadcast-' . now()->format('YmdHis') . '-' . substr(md5(uniqid('', true)), 0, 8);

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            try {
                $raw = file_get_contents($file->getRealPath());
                $img = $raw === false ? false : imagecreatefromstring($raw);
                if ($img === false) {
                    return null;
                }

                $w = imagesx($img);
                $h = imagesy($img);
                $maxWidth = 1200;
                if ($w > $maxWidth) {
                    $nw = $maxWidth;
                    $nh = max(1, (int) round($h * $maxWidth / $w));
                    $resized = imagecreatetruecolor($nw, $nh);
                    // Latar putih supaya bagian transparan PNG/WebP tidak
                    // menjadi hitam saat diubah ke JPG.
                    $white = imagecolorallocate($resized, 255, 255, 255);
                    imagefill($resized, 0, 0, $white);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($img);
                    $img = $resized;
                } else {
                    $canvas = imagecreatetruecolor($w, $h);
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefill($canvas, 0, 0, $white);
                    imagecopy($canvas, $img, 0, 0, 0, 0, $w, $h);
                    imagedestroy($img);
                    $img = $canvas;
                }

                $filename .= '.jpg';
                if (!is_dir(public_path('images'))) {
                    mkdir(public_path('images'), 0755, true);
                }
                $saved = imagejpeg($img, public_path('images/' . $filename), 82);
                imagedestroy($img);
                if (!$saved) {
                    return null;
                }
            } catch (\Throwable $e) {
                return null;
            }
        } elseif ($ext === 'webp') {
            return null;
        } else {
            $filename .= '.' . $ext;
            $file->move(public_path('images'), $filename);
        }

        try {
            $rootImages = base_path('images');
            if (is_dir($rootImages) && realpath($rootImages) !== realpath(public_path('images'))) {
                copy(public_path('images/' . $filename), $rootImages . '/' . $filename);
            }
        } catch (\Throwable $e) {
            // Salinan tambahan gagal tidak boleh menggagalkan broadcast;
            // berkas utama sudah tersimpan di folder public.
        }

        return 'images/' . $filename;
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
