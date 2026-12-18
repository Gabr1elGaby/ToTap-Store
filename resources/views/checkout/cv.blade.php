<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice & Pembayaran CV - ToTap Store</title>
    <link rel="icon" href="{{ asset('images/logo-totap-v2.png') }}" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen py-8 px-4 sm:px-6 lg:px-8 flex flex-col justify-between">
    
    <div class="max-w-4xl mx-auto w-full">
        <!-- Header Brand -->
        <div class="flex items-center justify-between mb-8 pb-4 border-b border-slate-200 dark:border-slate-800">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <img src="{{ asset('images/logo-totap-v2.png') }}" alt="ToTap Store Logo" class="h-11 w-auto object-contain drop-shadow-md group-hover:scale-105 transition-transform duration-200">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 dark:text-white leading-tight flex items-center gap-2">
                        ToTap Store
                    </h1>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Official Payment & Invoice Gateway</p>
                </div>
            </a>
            <div class="text-right">
                @if($cv->status === 'PAID')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-300 rounded-full text-xs font-bold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Pembayaran Berhasil / Diterima
                </span>
                @elseif($cv->status === 'FAILED')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-red-100 dark:bg-red-950/60 border border-red-200 dark:border-red-800/60 text-red-800 dark:text-red-300 rounded-full text-xs font-bold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    Dibatalkan / Ditolak
                </span>
                @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-100 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 rounded-full text-xs font-bold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    Menunggu Pembayaran
                </span>
                @endif
            </div>
        </div>

        @if(session('success'))
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:12px;padding:12px 16px;margin-bottom:20px;font-size:14px;font-weight:600;">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:12px;padding:12px 16px;margin-bottom:20px;font-size:14px;font-weight:600;">{{ session('error') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- LEFT COLUMN: Invoice Information -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Invoice Box -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-7 shadow-sm border border-slate-200 dark:border-slate-800">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <span class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Nomor Invoice</span>
                            <p class="text-lg font-mono font-bold text-slate-900 dark:text-white">{{ $cv->invoice_number ?? ('INV/CV/TTS/' . str_pad($cv->id, 3, '0', STR_PAD_LEFT) . '/' . \App\Helpers\InvoiceHelper::getRomanMonth(\Carbon\Carbon::parse($cv->created_at ?? now())->month) . '/' . \Carbon\Carbon::parse($cv->created_at ?? now())->year) }}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Waktu Pemesanan</span>
                            <p class="text-sm font-medium text-slate-700 dark:text-slate-300">{{ \Carbon\Carbon::parse($cv->created_at ?? now())->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                        </div>
                    </div>

                    <!-- Customer Info -->
                    <div class="mb-6 bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4 border border-slate-100 dark:border-slate-800">
                        <h4 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">Informasi Pemesan</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div>
                                <span class="text-xs text-slate-400 block">Nama Lengkap</span>
                                <span class="font-bold text-slate-900 dark:text-white">{{ $cv->name }}</span>
                            </div>
                            <div>
                                <span class="text-xs text-slate-400 block">Email Pengguna</span>
                                <span class="font-medium text-slate-800 dark:text-slate-200 break-all">{{ $cv->email }}</span>
                            </div>
                            @if(!empty($cv->phone))
                            <div>
                                <span class="text-xs text-slate-400 block">No. WhatsApp / HP</span>
                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $cv->phone }}</span>
                            </div>
                            @endif
                            @if(!empty($cv->job_title))
                            <div>
                                <span class="text-xs text-slate-400 block">Posisi / Job Title</span>
                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $cv->job_title }}</span>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Item Breakdown -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">Rincian Pembelian</h4>
                        <div class="flex items-center justify-between py-3 border-b border-slate-100 dark:border-slate-800">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white text-sm">Template CV: {{ $cv->template_name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Lisensi Unduh PDF Berkualitas Tinggi (Siap Kerja & ATS)</p>
                            </div>
                            <span class="font-bold text-slate-900 dark:text-white text-sm">Rp{{ number_format($cv->price, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between py-2.5 text-xs text-slate-500 dark:text-slate-400">
                            <span>{{ $feeLabel ?? 'Biaya QRIS' }}</span>
                            <span class="font-bold">Rp{{ number_format($qrisFee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between pt-4 mt-2 border-t border-slate-200 dark:border-slate-700">
                            <span class="text-base font-extrabold text-slate-900 dark:text-white">Total Tagihan</span>
                            <span class="text-2xl font-black text-blue-600 dark:text-blue-400">Rp{{ number_format($payTotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Back button -->
                <div class="flex items-center justify-between text-sm">
                    <a href="{{ route('cv.create') }}?template={{ $cv->template_slug ?? 'modern' }}" class="text-blue-600 dark:text-blue-400 hover:underline font-bold inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        Ubah Data CV
                    </a>
                    <span class="text-xs text-slate-400">🔒 Transaksi Aman & Terenkripsi</span>
                </div>
            </div>

            <!-- RIGHT COLUMN: Payment & Download Status -->
            <div class="lg:col-span-5">
                @if($cv->status === 'PAID')
                <!-- SUCCESS & DOWNLOAD READY CARD -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-8 shadow-xl border-2 border-emerald-500/40 text-center relative overflow-hidden">
                    <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-400"></div>

                    <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-950/80 text-emerald-600 dark:text-emerald-400 rounded-full flex items-center justify-center mx-auto mb-4 shadow-md">
                        <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    </div>

                    <h3 class="text-xl font-black text-slate-900 dark:text-white mb-2">Pembayaran Berhasil!</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-6 leading-relaxed">
                        Pembayaran Anda sudah terkonfirmasi otomatis. Dokumen CV PDF resolusi tinggi siap diunduh.
                    </p>

                    <!-- Active Download Button -->
                    <a href="{{ route('cv.download', $cv->access_token ?? $cv->id) }}" 
                       class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold py-4 px-6 rounded-xl shadow-lg shadow-emerald-600/40 transition-all transform hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center gap-3 text-base">
                        <svg class="w-6 h-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Download File PDF CV</span>
                    </a>

                    <!-- Rating & Feedback Box (Private for Super Admin) -->
                    <div id="cv-review-card" class="mt-6 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 rounded-2xl p-5 text-left shadow-sm">
                        <div class="text-center mb-3">
                            <span class="text-[10px] uppercase tracking-wider font-bold text-blue-600 dark:text-blue-400">Kepuasan Pelanggan</span>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">Beri Rating & Kritik / Saran</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Kritik & saran Anda hanya dibaca secara privat oleh Super Admin untuk evaluasi & peningkatan layanan.</p>
                        </div>

                        <form id="cvReviewForm" onsubmit="submitCvReview(event)" class="space-y-3">
                            <input type="hidden" name="order_id" value="{{ $cv->invoice_number ?? ('CV-' . $cv->id) }}">
                            <input type="hidden" name="order_type" value="cv">
                            <input type="hidden" name="customer_name" value="{{ $cv->name }}">
                            <input type="hidden" name="customer_contact" value="{{ $cv->email ?? $cv->phone }}">
                            <input type="hidden" name="product_name" value="CV Builder ({{ $cv->template_name }})">
                            <input type="hidden" id="cv-selected-rating" name="rating" value="5">

                            <!-- Star Picker -->
                            <div class="flex flex-col items-center justify-center gap-1">
                                <div class="flex items-center gap-2 text-2xl cursor-pointer" id="cv-star-container">
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setCvRating(1)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setCvRating(2)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setCvRating(3)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setCvRating(4)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setCvRating(5)">★</span>
                                </div>
                                <span id="cv-rating-label" class="text-[11px] font-bold text-amber-500">5/5 - Sangat Puas! ⭐</span>
                            </div>

                            <!-- Review / Kritik Textarea -->
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Kritik & Saran Khusus Super Admin:</label>
                                <textarea name="review_text" rows="2" placeholder="Tulis kritik, saran perbaikan fitur, atau kepuasan Anda..." class="w-full text-xs p-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:ring-blue-500 focus:border-blue-500 resize-none"></textarea>
                            </div>

                            <button type="submit" id="cv-submit-review-btn" class="w-full py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold rounded-xl text-xs shadow-md transition">
                                Kirim Rating & Saran ⭐
                            </button>
                        </form>

                        <div id="cv-review-success" class="hidden text-center py-3 space-y-1.5">
                            <div class="w-8 h-8 bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-base font-bold">
                                ✓
                            </div>
                            <h5 class="text-xs font-bold text-slate-900 dark:text-white">Terima Kasih Atas Masukan Anda!</h5>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Rating & saran Anda telah diteruskan ke Super Admin.</p>
                        </div>
                    </div>

                    <script>
                        const cvRatingLabels = {
                            1: '1/5 - Sangat Buruk',
                            2: '2/5 - Kurang Memuaskan',
                            3: '3/5 - Cukup',
                            4: '4/5 - Bagus & Cepat',
                            5: '5/5 - Sangat Puas! ⭐'
                        };

                        function setCvRating(num) {
                            document.getElementById('cv-selected-rating').value = num;
                            document.getElementById('cv-rating-label').innerText = cvRatingLabels[num] || `${num}/5`;
                            
                            const stars = document.querySelectorAll('#cv-star-container .star');
                            stars.forEach((star, idx) => {
                                if (idx < num) {
                                    star.classList.remove('text-gray-300', 'dark:text-gray-600');
                                    star.classList.add('text-amber-400');
                                } else {
                                    star.classList.remove('text-amber-400');
                                    star.classList.add('text-gray-300', 'dark:text-gray-600');
                                }
                            });
                        }

                        function submitCvReview(e) {
                            e.preventDefault();
                            const form = document.getElementById('cvReviewForm');
                            const formData = new FormData(form);
                            const btn = document.getElementById('cv-submit-review-btn');
                            btn.disabled = true;
                            btn.innerText = 'Mengirim...';

                            fetch('/api/reviews', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json'
                                },
                                body: formData
                            })
                            .then(res => res.json())
                            .then(data => {
                                form.classList.add('hidden');
                                document.getElementById('cv-review-success').classList.remove('hidden');
                            })
                            .catch(() => {
                                form.classList.add('hidden');
                                document.getElementById('cv-review-success').classList.remove('hidden');
                            });
                        }
                    </script>
                </div>
                @else
                <!-- PENDING PAYMENT CARD -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-7 shadow-lg border-2 border-blue-500/30 dark:border-blue-500/20 text-center relative overflow-hidden">
                    <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-500"></div>

                    @if(!empty($isExpired))
                    <!-- INVOICE KEDALUWARSA -->
                    <h3 class="text-lg font-black text-slate-900 dark:text-white mb-2">Invoice Kedaluwarsa</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-5 leading-relaxed">
                        Batas pembayaran 24 jam untuk invoice ini sudah lewat, jadi QRIS dan Virtual Account-nya tidak bisa dibayar lagi.
                        Data CV yang Anda isi tersimpan otomatis di browser ini, silakan buat CV baru dari halaman template untuk mendapatkan invoice baru.
                    </p>
                    <a href="{{ route('cv.index') }}"
                       class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold py-3.5 px-4 rounded-xl shadow-lg transition flex items-center justify-center gap-2 text-sm">
                        Buat CV Baru
                    </a>
                    @else
                    <!-- HITUNG MUNDUR -->
                    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:10px 14px;margin-bottom:16px;">
                        <span style="display:block;font-size:11px;font-weight:700;color:#1d4ed8;text-transform:uppercase;letter-spacing:.05em;">Sisa Waktu Pembayaran</span>
                        <span id="cv-countdown" style="display:block;font-size:22px;font-weight:800;color:#1e3a8a;font-variant-numeric:tabular-nums;">--:--:--</span>
                    </div>

                    <!-- PILIHAN METODE PEMBAYARAN -->
                    @php $invoiceBaseUrl = route('cv.checkout.show', $cv->access_token ?? $cv->id); @endphp
                    <div style="display:flex;gap:8px;margin-bottom:18px;">
                        <a href="{{ $invoiceBaseUrl }}?method=qris" style="flex:1;padding:10px 4px;border-radius:10px;font-size:13px;font-weight:800;text-decoration:none;{{ ($method ?? 'qris') === 'qris' ? 'background:#2563eb;color:#ffffff;' : 'background:#f1f5f9;color:#475569;' }}">QRIS</a>
                        <a href="{{ $invoiceBaseUrl }}?method=va&bank={{ $bankSlug ?? 'bri' }}" style="flex:1;padding:10px 4px;border-radius:10px;font-size:13px;font-weight:800;text-decoration:none;{{ ($method ?? 'qris') === 'va' ? 'background:#2563eb;color:#ffffff;' : 'background:#f1f5f9;color:#475569;' }}">Virtual Account</a>
                        <a href="{{ $invoiceBaseUrl }}?method=saldo" style="flex:1;padding:10px 4px;border-radius:10px;font-size:13px;font-weight:800;text-decoration:none;{{ ($method ?? 'qris') === 'saldo' ? 'background:#2563eb;color:#ffffff;' : 'background:#f1f5f9;color:#475569;' }}">Saldo Akun</a>
                    </div>

                    @if(!empty($paymentError))
                    <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:12px;padding:12px 14px;margin-bottom:16px;font-size:12px;font-weight:700;">{{ $paymentError }}</div>
                    @endif

                    @if(($method ?? 'qris') === 'va')
                    <!-- PANEL VIRTUAL ACCOUNT -->
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-4">Pilih bank, lalu transfer tepat sebesar total tagihan ke nomor Virtual Account di bawah ini.</p>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-bottom:16px;">
                        @foreach($vaBanks as $code => $bankName)
                        <a href="{{ $invoiceBaseUrl }}?method=va&bank={{ substr($code, 3) }}" style="padding:7px 12px;border-radius:999px;font-size:12px;font-weight:800;text-decoration:none;{{ ($bankCode ?? 'va_bri') === $code ? 'background:#2563eb;color:#ffffff;' : 'background:#f1f5f9;color:#475569;' }}">{{ $bankName }}</a>
                        @endforeach
                    </div>
                    @if(!empty($vaNumber))
                    <div style="background:#f8fafc;border:1px dashed #cbd5e1;border-radius:14px;padding:16px;margin-bottom:14px;">
                        <span style="display:block;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">Virtual Account {{ $vaBankName }}</span>
                        <span id="cv-va-number" style="display:block;font-size:24px;font-weight:800;color:#0f172a;letter-spacing:.04em;margin:6px 0;">{{ $vaNumber }}</span>
                        <button type="button" onclick="copyCvVa()" style="background:#2563eb;color:#ffffff;border:none;border-radius:8px;padding:8px 16px;font-size:12px;font-weight:800;cursor:pointer;">Salin Nomor VA</button>
                        <span id="cv-va-copied" style="display:none;font-size:12px;font-weight:700;color:#059669;margin-left:8px;">Tersalin!</span>
                    </div>
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold rounded-full text-xs border border-emerald-200 dark:border-emerald-800">
                            Total Transfer: Rp{{ number_format($payTotal, 0, ',', '.') }}
                        </span>
                    </p>
                    @endif

                    @elseif(($method ?? 'qris') === 'saldo')
                    <!-- PANEL SALDO AKUN -->
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-4">Bayar langsung memakai Saldo Akun ToTap Store Anda, tanpa biaya tambahan. PDF aktif seketika setelah pembayaran.</p>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:16px;margin-bottom:16px;text-align:left;">
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
                            <span style="color:#64748b;font-weight:600;">Saldo Akun Anda</span>
                            <strong style="color:#0f172a;">Rp{{ number_format($userBalance ?? 0, 0, ',', '.') }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;">
                            <span style="color:#64748b;font-weight:600;">Total Tagihan</span>
                            <strong style="color:#2563eb;">Rp{{ number_format($payTotal, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                    @if(($userBalance ?? 0) >= $payTotal)
                    <form method="POST" action="{{ route('cv.checkout.saldo', $cv->access_token ?? $cv->id) }}" onsubmit="return confirm('Bayar CV ini memakai Saldo Akun sebesar Rp{{ number_format($payTotal, 0, ',', '.') }}?');">
                        @csrf
                        <button type="submit" style="width:100%;background:linear-gradient(135deg,#2563eb,#4f46e5);color:#ffffff;border:none;border-radius:12px;padding:14px 16px;font-size:15px;font-weight:800;cursor:pointer;" class="shadow-lg">
                            Bayar Pakai Saldo Akun
                        </button>
                    </form>
                    @else
                    <div style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:12px;padding:12px 14px;font-size:12px;font-weight:700;">
                        Saldo Akun Anda belum mencukupi untuk pembayaran ini. Silakan isi saldo dulu, atau pilih QRIS / Virtual Account.
                    </div>
                    @endif

                    @else
                    <!-- PANEL QRIS -->
                    <div class="flex items-center justify-center gap-2 mb-3">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_QRIS.svg" alt="QRIS" class="h-7 object-contain">
                    </div>
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-5">
                        Scan menggunakan M-Banking / E-Wallet apa pun. <br>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold rounded-full mt-2 text-xs border border-emerald-200 dark:border-emerald-800">
                            ⚡ Nominal Terisi Otomatis: Rp{{ number_format($payTotal, 0, ',', '.') }}
                        </span>
                    </p>

                    <div class="inline-block p-4 bg-white rounded-2xl shadow-inner border border-slate-200 dark:border-slate-700 mb-4">
                        @php
                            // QRIS hanya dari Fintar.
                            $qrSrc = !empty($qrString ?? null)
                                ? 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode($qrString)
                                : null;
                        @endphp
                        @if($qrSrc)
                        <img src="{{ $qrSrc }}" alt="QRIS Dinamis ToTap Store" class="w-52 h-52 mx-auto rounded-lg">
                        @else
                        <div class="w-52 mx-auto p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
                            QRIS pembayaran sedang tidak tersedia. Silakan muat ulang halaman ini beberapa saat lagi, atau pilih metode pembayaran lain. Jangan membayar ke QRIS lain.
                        </div>
                        @endif
                        <div class="mt-3 text-center space-y-0.5">
                            <span class="text-xs font-black text-gray-900 block">TOTAP STORE</span>
                            <span class="text-[11px] font-mono text-gray-600 block">QRIS via Fintar</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-2 mb-6">
                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 rounded">GoPay</span>
                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 rounded">OVO</span>
                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 rounded">DANA</span>
                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 rounded">ShopeePay</span>
                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 rounded">BCA Mobile</span>
                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 rounded">Livin'</span>
                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 rounded">BRImo</span>
                    </div>
                    @endif

                    @php
                        $invNo = $cv->invoice_number ?? ('INV/CV/TTS/' . $cv->id);
                        $adminWa = '6285198503253';
                        $waMsg = "Halo Admin ToTap Store, saya butuh bantuan soal pembayaran CV & Resume:\n\n"
                               . "• No. Invoice: " . $invNo . "\n"
                               . "• Nama Pemesan: " . $cv->name . "\n"
                               . "• Template: " . ($cv->template_name ?? 'CV') . "\n\n"
                               . "Pembayaran saya belum terkonfirmasi otomatis. Mohon bantu dicek ya min. Terima kasih!";
                        $waUrl = "https://wa.me/{$adminWa}?text=" . urlencode($waMsg);
                    @endphp

                    <!-- Tombol cek pembayaran manual -->
                    <button type="button" id="cv-check-paid-btn" onclick="checkCvPaid(true)"
                       style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff !important; border: none; cursor: pointer;"
                       class="w-full font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-emerald-500/25 transition-all transform hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center gap-2 text-sm sm:text-base mb-2">
                        <span style="color: #ffffff !important; font-weight: 800;">Saya Sudah Membayar</span>
                    </button>
                    <p id="cv-check-paid-msg" style="display:none;font-size:12px;font-weight:700;color:#b45309;margin-bottom:8px;"></p>
                    <a href="{{ $waUrl }}" target="_blank" class="text-xs font-bold text-emerald-600 hover:underline inline-block mb-3">Pembayaran belum terkonfirmasi? Hubungi Admin via WhatsApp</a>

                    <!-- Locked Download Button -->
                    <div class="mt-2 p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700/60 text-center">
                        <button type="button" disabled class="w-full bg-slate-200 dark:bg-slate-800 text-slate-400 dark:text-slate-500 font-bold py-2.5 px-3 rounded-lg flex items-center justify-center gap-2 text-xs cursor-not-allowed">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            <span>Download PDF (Aktif Otomatis Setelah Bayar)</span>
                        </button>
                        <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-2 leading-relaxed">
                            ⚡ Halaman ini mengecek pembayaran otomatis tiap 5 detik. Begitu pembayaran terkonfirmasi, tombol download langsung aktif tanpa perlu menunggu admin.
                        </p>
                    </div>
                    @endif
                </div>

                <!-- Hitung mundur + cek status otomatis -->
                <script>
                    const cvToken = "{{ $cv->access_token ?? $cv->id }}";
                    const cvExpiresAt = {{ isset($expiresAt) ? $expiresAt->getTimestamp() * 1000 : 0 }};

                    function copyCvVa() {
                        const el = document.getElementById('cv-va-number');
                        if (!el) return;
                        const done = () => {
                            const note = document.getElementById('cv-va-copied');
                            if (note) { note.style.display = 'inline'; setTimeout(() => note.style.display = 'none', 2000); }
                        };
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(el.innerText.trim()).then(done).catch(done);
                        } else {
                            const ta = document.createElement('textarea');
                            ta.value = el.innerText.trim();
                            document.body.appendChild(ta);
                            ta.select();
                            try { document.execCommand('copy'); } catch (e) {}
                            document.body.removeChild(ta);
                            done();
                        }
                    }

                    function tickCvCountdown() {
                        const el = document.getElementById('cv-countdown');
                        if (!el || !cvExpiresAt) return;
                        let diff = Math.floor((cvExpiresAt - Date.now()) / 1000);
                        if (diff <= 0) {
                            el.innerText = '00:00:00';
                            window.location.reload();
                            return;
                        }
                        const jam = String(Math.floor(diff / 3600)).padStart(2, '0');
                        const menit = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                        const detik = String(diff % 60).padStart(2, '0');
                        el.innerText = jam + ':' + menit + ':' + detik;
                    }
                    tickCvCountdown();
                    setInterval(tickCvCountdown, 1000);

                    async function checkCvPaid(manual) {
                        const btn = document.getElementById('cv-check-paid-btn');
                        const msg = document.getElementById('cv-check-paid-msg');
                        if (manual && btn) { btn.disabled = true; btn.style.opacity = '0.6'; }
                        try {
                            const res = await fetch(`/api/cv/${cvToken}/status`);
                            if (res.ok) {
                                const data = await res.json();
                                if (data.is_paid) {
                                    window.location.reload();
                                    return;
                                }
                                if (manual && msg) {
                                    msg.innerText = 'Pembayaran belum terkonfirmasi. Tunggu sebentar lalu coba lagi, halaman ini juga mengecek otomatis tiap 5 detik.';
                                    msg.style.display = 'block';
                                }
                            }
                        } catch (err) {
                            if (manual && msg) {
                                msg.innerText = 'Gagal mengecek status pembayaran. Periksa koneksi Anda lalu coba lagi.';
                                msg.style.display = 'block';
                            }
                        } finally {
                            if (manual && btn) { btn.disabled = false; btn.style.opacity = '1'; }
                        }
                    }

                    @if(empty($isExpired))
                    setInterval(() => checkCvPaid(false), 5000);
                    @endif
                </script>
                @endif
            </div>

        </div>
    </div>

    <!-- Footer Note -->
    <div class="text-center mt-12 text-xs text-slate-400 dark:text-slate-500">
        &copy; {{ date('Y') }} ToTap Store. Seluruh Hak Cipta Dilindungi.
    </div>

</body>
</html>
