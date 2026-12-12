<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-xl text-gray-800 dark:text-gray-200 leading-tight flex items-center gap-2">
                <span class="text-2xl">📣</span> {{ __('Broadcast Email') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 px-5 py-3.5 text-sm font-semibold">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="rounded-2xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 px-5 py-3.5 text-sm font-semibold">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="rounded-2xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 px-5 py-3.5 text-sm font-semibold">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Ringkasan penerima --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                    <div class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-1">Total Penerima</div>
                    <div class="text-3xl font-black text-gray-800 dark:text-white">{{ number_format($recipients['total'], 0, ',', '.') }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">Setelah digabung &amp; didedupe</div>
                </div>
                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                    <div class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-1">Dari Akun Terdaftar</div>
                    <div class="text-3xl font-black text-gray-800 dark:text-white">{{ number_format($recipients['from_users'], 0, ',', '.') }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">Email unik di tabel users</div>
                </div>
                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                    <div class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-1">Dari Transaksi Sukses</div>
                    <div class="text-3xl font-black text-gray-800 dark:text-white">{{ number_format($recipients['from_transactions'], 0, ',', '.') }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">Email tujuan transaksi sukses</div>
                </div>
                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                    <div class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-1">Berhenti Berlangganan</div>
                    <div class="text-3xl font-black text-gray-800 dark:text-white">{{ number_format($recipients['unsubscribed'], 0, ',', '.') }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">Dikecualikan dari pengiriman</div>
                </div>
            </div>

            {{-- Form broadcast --}}
            <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                <h3 class="font-black text-gray-800 dark:text-white mb-1">Kirim Broadcast</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">
                    Penerima adalah gabungan email akun terdaftar dan email tujuan transaksi yang sukses
                    (termasuk yang dibelikan admin, karena emailnya tetap email pelanggan asli).
                    Pengiriman berjalan bertahap lewat antrean, 50 email per batch.
                    Setiap email otomatis dilengkapi footer ToTap Store dan link berhenti berlangganan.
                </p>

                <form method="POST" action="{{ route('admin.broadcast.send') }}" enctype="multipart/form-data" class="space-y-4" id="broadcast-form">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5">Subjek Email</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" maxlength="150" required
                            placeholder="Contoh: Promo Natal & Tahun Baru di ToTap Store, Diskon Hingga 27%!"
                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5">Isi Email</label>
                        <textarea name="body" rows="10" required
                            placeholder="Halo!&#10;&#10;Tulis isi pengumuman di sini. Baris baru akan tampil apa adanya di email. Link ditulis lengkap, contoh: https://totapstore.com"
                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('body') }}</textarea>
                        <p class="text-[11px] text-gray-400 mt-1">Teks biasa saja, tidak perlu HTML. Footer dan link berhenti berlangganan ditambahkan otomatis.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5">Gambar Poster (opsional)</label>
                        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"
                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold">
                        <p class="text-[11px] text-gray-400 mt-1">Poster tampil besar di bagian atas email. Format JPG, PNG, atau WebP, maksimal 2 MB; gambar otomatis dikecilkan dan diubah ke JPG supaya ringan dan terbaca semua aplikasi email. Catatan: Gmail kadang menyembunyikan gambar sampai penerima menekan tombol tampilkan gambar, jadi isi teks tetap harus lengkap.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5">Link Tujuan Gambar (opsional)</label>
                        <input type="url" name="image_link" value="{{ old('image_link') }}" maxlength="500"
                            placeholder="https://totapstore.com"
                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <p class="text-[11px] text-gray-400 mt-1">Alamat yang dibuka saat poster diklik. Kosongkan untuk menuju halaman utama ToTap Store.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5">Jadwal Kirim (opsional, WIB)</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" id="broadcast-scheduled-at"
                            class="w-full sm:w-auto rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <p class="text-[11px] text-gray-400 mt-1">Kosongkan untuk mengirim sekarang. Bila diisi, broadcast tersimpan sebagai terjadwal dan baru terkirim otomatis pada tanggal dan jam tersebut (WIB). Daftar penerima dikumpulkan saat jadwalnya tiba, dan jadwal bisa dibatalkan dari riwayat di bawah sebelum terkirim. Kirim tes tetap terkirim langsung dan tidak mengikuti jadwal.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" formaction="{{ route('admin.broadcast.test') }}"
                            class="px-4 py-2.5 rounded-xl bg-white dark:bg-gray-700 border border-indigo-300 dark:border-indigo-500 text-indigo-600 dark:text-indigo-300 text-sm font-bold hover:bg-indigo-50 dark:hover:bg-gray-600 transition">
                            Kirim Tes ke Email Saya
                        </button>
                        <button type="submit" id="broadcast-send-btn"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-700 transition">
                            Kirim Broadcast ke {{ number_format($recipients['total'], 0, ',', '.') }} Penerima
                        </button>
                    </div>
                </form>

                <script>
                    document.getElementById('broadcast-form').addEventListener('submit', function (e) {
                        if (e.submitter && e.submitter.id === 'broadcast-send-btn') {
                            var total = {{ (int) $recipients['total'] }};
                            var scheduledAt = document.getElementById('broadcast-scheduled-at').value;
                            var message = scheduledAt
                                ? 'Jadwalkan broadcast ini terkirim pada ' + scheduledAt.replace('T', ' pukul ') + ' WIB? Jadwal masih bisa dibatalkan dari riwayat sebelum terkirim.'
                                : 'Kirim broadcast ini ke ' + total.toLocaleString('id-ID') + ' penerima? Email yang sudah terkirim tidak bisa ditarik kembali.';
                            if (!confirm(message)) {
                                e.preventDefault();
                            }
                        }
                    });
                </script>
            </div>

            {{-- Antrean --}}
            <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-gray-800 dark:text-white mb-1">Antrean Pengiriman</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Batch menunggu diproses: <strong>{{ number_format($pendingJobs, 0, ',', '.') }}</strong>.
                            Antrean diproses otomatis tiap menit oleh scheduler. Kalau status broadcast tidak bergerak,
                            klik tombol ini untuk memprosesnya langsung dari sini.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.broadcast.process-queue') }}">
                        @csrf
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-white dark:bg-gray-700 border border-indigo-300 dark:border-indigo-500 text-indigo-600 dark:text-indigo-300 text-sm font-bold hover:bg-indigo-50 dark:hover:bg-gray-600 transition">
                            Proses Antrean Sekarang
                        </button>
                    </form>
                </div>
            </div>

            {{-- Riwayat --}}
            <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                <h3 class="font-black text-gray-800 dark:text-white mb-4">Riwayat Broadcast</h3>
                @if($history->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada broadcast yang dikirim.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                                    <th class="py-2 pr-3">Waktu</th>
                                    <th class="py-2 pr-3">Subjek</th>
                                    <th class="py-2 pr-3">Gambar</th>
                                    <th class="py-2 pr-3">Penerima</th>
                                    <th class="py-2 pr-3">Terkirim</th>
                                    <th class="py-2 pr-3">Gagal</th>
                                    <th class="py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($history as $item)
                                    <tr class="border-b border-gray-50 dark:border-gray-700/50 text-gray-700 dark:text-gray-200">
                                        <td class="py-2.5 pr-3 whitespace-nowrap">{{ $item->created_at->format('d M Y H:i') }}</td>
                                        <td class="py-2.5 pr-3 font-semibold">{{ $item->subject }}</td>
                                        <td class="py-2.5 pr-3">
                                            @if(!empty($item->image_path))
                                                <a href="{{ asset($item->image_path) }}" target="_blank" rel="noopener">
                                                    <img src="{{ asset($item->image_path) }}" alt="Poster broadcast" class="w-14 h-14 object-cover rounded-lg border border-gray-200 dark:border-gray-600">
                                                </a>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 pr-3">{{ number_format($item->recipients_count, 0, ',', '.') }}</td>
                                        <td class="py-2.5 pr-3">{{ number_format($item->sent_count, 0, ',', '.') }}</td>
                                        <td class="py-2.5 pr-3">{{ number_format($item->failed_count, 0, ',', '.') }}</td>
                                        <td class="py-2.5">
                                            @if($item->status === 'completed')
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-xs font-bold">Selesai</span>
                                            @elseif($item->status === 'sending')
                                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 text-xs font-bold">Mengirim</span>
                                            @elseif($item->status === 'failed')
                                                <span class="px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 text-xs font-bold">Gagal</span>
                                            @elseif($item->status === 'terjadwal')
                                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 text-xs font-bold">Terjadwal</span>
                                                @if(!empty($item->scheduled_at))
                                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 whitespace-nowrap">{{ $item->scheduled_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
                                                @endif
                                                <form method="POST" action="{{ route('admin.broadcast.cancel-schedule', $item->id) }}" class="mt-1.5" onsubmit="return confirm('Batalkan jadwal broadcast ini? Broadcast tidak akan terkirim.');">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-white dark:bg-gray-700 border border-red-300 dark:border-red-500 text-red-600 dark:text-red-300 text-xs font-bold hover:bg-red-50 dark:hover:bg-gray-600 transition">
                                                        Batalkan Jadwal
                                                    </button>
                                                </form>
                                            @elseif($item->status === 'dibatalkan')
                                                <span class="px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 text-xs font-bold">Dibatalkan</span>
                                                @if(!empty($item->scheduled_at))
                                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 whitespace-nowrap">Jadwal {{ $item->scheduled_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
                                                @endif
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs font-bold">Antre</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
