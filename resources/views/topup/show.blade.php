<style>
    .::-webkit-scrollbar {
        width: 4px;
    }
    .::-webkit-scrollbar-track {
        background: transparent;
    }
    .::-webkit-scrollbar-thumb {
        background: #4b5563;
        border-radius: 4px;
    }
</style>
<x-app-layout>
    <x-slot name="pageTitle">Top Up {{ $game->name }} Murah & Cepat 24 Jam - ToTap Store</x-slot>
    <x-slot name="metaDescription">Beli paket top up {{ $game->name }} termurah, proses otomatis 24 jam instan via QRIS dan Saldo Akun di ToTap Store. 100% legal, aman, dan bergaransi.</x-slot>
    <x-slot name="metaKeywords">top up {{ strtolower($game->name) }} murah, diamond {{ strtolower($game->name) }}, beli {{ strtolower($game->name) }}, voucher {{ strtolower($game->name) }}, totap store</x-slot>
    <x-slot name="header">
        @php
            $catLowerHeader = strtolower($game->category ?? '');
            $isAppHeader = str_contains($catLowerHeader, 'app') || str_contains($catLowerHeader, 'aplikasi') || str_contains($catLowerHeader, 'streaming') || str_contains($catLowerHeader, 'entertainment');
            $isTransferHeader = str_contains($catLowerHeader, 'transfer');
            $backUrl = $isTransferHeader ? route('transfer-saldo.index') : ($isAppHeader ? url('/aplikasi-premium') : url('/topup'));
            $titlePrefix = $isTransferHeader ? 'Transfer Saldo' : ($isAppHeader ? 'Langganan' : 'Top Up');
        @endphp
        <div class="flex items-center gap-4">
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white rounded-xl border border-gray-300 dark:border-gray-700 transition-all shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali
            </a>
            <h2 class="font-semibold text-xl text-gray-900 dark:text-white leading-tight border-l-2 border-indigo-600 dark:border-indigo-400 pl-4">
                {{ $titlePrefix }} {{ $game->name }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12 bg-slate-50 dark:bg-gray-900 min-h-screen transition-colors duration-200">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            @if(session('error'))
                <div class="bg-red-500/10 border border-red-500 text-red-600 dark:text-red-300 p-4 rounded-xl mb-6 shadow-md flex items-center gap-3">
                    <svg class="w-6 h-6 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <div>
                        <strong class="font-bold">Gagal: </strong> {{ session('error') }}
                    </div>
                </div>
            @endif
            @if(session('success'))
                <div class="bg-green-500/10 border border-green-500 text-green-600 dark:text-green-300 p-4 rounded-xl mb-6 shadow-md flex items-center gap-3">
                    <svg class="w-6 h-6 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif
            @php
                $gameName = strtolower($game->name);
                $gameSlug = strtolower($game->slug);
                $catLower = strtolower($game->category ?? '');
                $isNetflix = str_contains($gameName, 'netflix') || str_contains($gameSlug, 'netflix');
                $isClaude = str_contains($gameSlug, 'claude') || str_contains($gameName, 'claude');
                $isApp = str_contains($catLower, 'app') || str_contains($catLower, 'aplikasi') || str_contains($catLower, 'streaming') || str_contains($catLower, 'entertainment');
                $isTransfer = str_contains($catLower, 'transfer');
                $transferFirstProduct = null;
                if ($isTransfer) {
                    foreach (($categories ?? []) as $catProducts) {
                        $transferFirstProduct = collect($catProducts)->first();
                        if ($transferFirstProduct) break;
                    }
                }
                $isRequiresZone = $game->requires_zone_id || str_contains($gameName, 'magic chess') || str_contains($gameName, 'mobile legend') || $isNetflix;
                $field1Label = $game->target_field_1 ?: ($isNetflix ? 'Nama / Model Perangkat' : ($isApp ? 'Alamat Email Aktif' : 'User ID'));
    $transferMaxAmount = ((int) ($game->transfer_max_amount ?? 0)) > 0 ? (int) $game->transfer_max_amount : 1000000;
    $transferMinAmount = ((int) ($game->transfer_min_amount ?? 0)) > 0 ? (int) $game->transfer_min_amount : 10000;
                $field2Label = $game->target_field_2 ?: ($isNetflix ? 'Tipe Perangkat Login' : ($isApp ? 'Request Profil / Server' : 'Zone ID'));
            @endphp

            @if($isClaude)
                <!-- Pop Up Pemberitahuan Khusus Claude AI (PowerShell) -->
                <div id="claudeNoticeModal" 
                     onclick="if(event.target === this) closeClaudeModal()"
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm transition-all duration-300">
                    <div class="relative w-full max-w-lg bg-white dark:bg-gray-900 border-2 border-amber-500/50 dark:border-amber-500/60 rounded-3xl shadow-2xl p-6 sm:p-7 overflow-hidden transform transition-all animate-in fade-in zoom-in-95 duration-200">
                        <!-- Glow background decor -->
                        <div class="absolute -top-16 -right-16 w-36 h-36 bg-amber-500/15 rounded-full blur-2xl pointer-events-none"></div>
                        <div class="absolute -bottom-16 -left-16 w-36 h-36 bg-blue-500/15 rounded-full blur-2xl pointer-events-none"></div>
                        
                        <!-- Close button (X) -->
                        <button type="button" 
                                onclick="closeClaudeModal()" 
                                class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 transition"
                                title="Tutup">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>

                        <!-- Header Icon & Title -->
                        <div class="flex items-center gap-3.5 mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center text-white shadow-lg shadow-orange-500/25 shrink-0 text-xl">
                                <i class="fas fa-terminal"></i>
                            </div>
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-extrabold uppercase tracking-wider rounded-full mb-1.5"
                                      style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1.5px solid #f59e0b;">
                                    <span style="font-size: 13px;">⚠️</span>
                                    <span style="letter-spacing: 0.5px; font-weight: 800; color: #fbbf24;">Perhatian Sebelum Membeli</span>
                                </span>
                                <h3 class="text-lg sm:text-xl font-extrabold text-gray-900 dark:text-white leading-tight">
                                    Pemberitahuan Khusus Claude AI
                                </h3>
                            </div>
                        </div>

                        <!-- Body Message -->
                        <div class="space-y-3.5 text-sm mb-6">
                            <div class="p-4 rounded-2xl text-xs sm:text-sm leading-relaxed"
                                 style="background: rgba(245, 158, 11, 0.12); border: 1.5px solid rgba(245, 158, 11, 0.45);">
                                <strong class="font-bold flex items-center gap-2 mb-1.5" style="color: #fbbf24; font-size: 14px;">
                                    <i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i> Hanya Bisa Menggunakan PowerShell (CLI)
                                </strong>
                                <p style="color: #e2e8f0; line-height: 1.6;">
                                    Layanan saldo API Claude ini <strong style="color: #ffffff; text-decoration: underline;">KHUSUS</strong> dijalankan melalui <span style="color: #93c5fd; font-weight: bold;">Windows PowerShell / Terminal</span> (Claude Code CLI, Cursor, atau VS Code).
                                </p>
                            </div>

                            <ul class="space-y-2.5 text-xs sm:text-sm">
                                <li class="flex items-start gap-2.5 p-2.5 rounded-xl border" style="background: rgba(255, 255, 255, 0.04); border-color: rgba(255, 255, 255, 0.1);">
                                    <span style="color: #ef4444; font-weight: 900; font-size: 15px; line-height: 1;" class="shrink-0">✕</span>
                                    <span style="color: #e2e8f0;"><strong style="color: #f87171;">Bukan akun login website:</strong> Tidak bisa digunakan untuk login di website browser <code style="font-family: monospace; font-size: 11px; padding: 2px 6px; border-radius: 6px; background: rgba(0,0,0,0.5); color: #ffffff;">claude.ai</code>.</span>
                                </li>
                                <li class="flex items-start gap-2.5 p-2.5 rounded-xl border" style="background: rgba(255, 255, 255, 0.04); border-color: rgba(255, 255, 255, 0.1);">
                                    <span style="color: #10b981; font-weight: 900; font-size: 15px; line-height: 1;" class="shrink-0">✓</span>
                                    <span style="color: #e2e8f0;"><strong style="color: #34d399;">Otomatis Langsung Jadi:</strong> Setelah pembayaran sukses, Anda akan langsung diberikan <strong style="color: #ffffff;">3 baris script pengaktifan</strong> di invoice untuk di-paste ke PowerShell.</span>
                                </li>
                                <li class="flex items-start gap-2.5 p-2.5 rounded-xl border" style="background: rgba(255, 255, 255, 0.04); border-color: rgba(255, 255, 255, 0.1);">
                                    <span style="color: #3b82f6; font-weight: 900; font-size: 15px; line-height: 1;" class="shrink-0">ℹ</span>
                                    <span style="color: #e2e8f0;"><strong style="color: #60a5fa;">Belum Paham Cara Pakainya?</strong> Silakan klik tombol <strong style="color: #22c55e;">Hubungi Admin</strong> di bawah untuk bertanya tutorialnya sebelum membeli.</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-col sm:flex-row gap-3 pt-3" style="border-top: 1px solid rgba(255, 255, 255, 0.1);">
                            <a href="https://wa.me/6285198503253?text=Halo%20Admin%20ToTap%20Store%2C%20saya%20ingin%20bertanya%20seputar%20Claude%20AI%20API%20(PowerShell%20/%20Claude%20Code%20CLI)%20sebelum%20membeli." 
                               target="_blank" 
                               class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 text-sm font-bold text-white rounded-xl transition hover:opacity-95 shadow-lg"
                               style="background-color: #16a34a;">
                                <i class="fab fa-whatsapp text-lg"></i>
                                <span>Hubungi Admin</span>
                            </a>
                            <button type="button" 
                                    onclick="closeClaudeModal()" 
                                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 text-sm font-bold text-white rounded-xl transition hover:opacity-95 shadow-lg"
                                    style="background-color: #4f46e5;">
                                <span>Saya Paham</span>
                                <i class="fas fa-check text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <script>
                    function closeClaudeModal() {
                        const m = document.getElementById('claudeNoticeModal');
                        if (m) {
                            m.style.opacity = '0';
                            setTimeout(() => m.remove(), 200);
                        }
                    }
                    document.addEventListener('keydown', function(e) {
                        if (e.key === 'Escape') closeClaudeModal();
                    });
                </script>
            @endif

            <!-- Panduan Top Up -->
            <div class="bg-blue-50/80 dark:bg-gray-800 border-l-4 border-blue-600 dark:border-blue-500 rounded-2xl p-5 mb-8 shadow-sm dark:shadow-md border border-blue-100 dark:border-gray-700" data-aos="fade-down">
                <h3 class="font-bold text-lg mb-3 text-gray-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Panduan & Cara Pemesanan {{ $game->name }}
                </h3>
                <ul class="space-y-2 text-sm md:text-base text-gray-700 dark:text-gray-300">
                    <li class="flex items-start gap-2">
                        <span class="font-bold text-blue-600 dark:text-blue-400">1.</span>
                        <div>
                            <span>Masukkan data <strong>{{ $field1Label }}</strong> @if($isRequiresZone) dan <strong>{{ $field2Label }}</strong> @endif yang valid.</span>
                            
                            @if(!empty($game->guide_text))
                                <div class="text-xs text-indigo-700 dark:text-indigo-300 font-semibold mt-1 bg-indigo-50 dark:bg-indigo-950/60 p-2.5 rounded-lg border border-indigo-100 dark:border-indigo-800/40">
                                    <i class="fas fa-info-circle mr-1"></i> {{ $game->guide_text }}
                                </div>
                            @elseif($isNetflix)
                                <div class="text-xs text-indigo-700 dark:text-indigo-300 font-semibold mt-1 bg-indigo-50 dark:bg-indigo-950/60 p-2.5 rounded-lg border border-indigo-100 dark:border-indigo-800/40">
                                    <i class="fas fa-tv mr-1"></i> Pilih tipe perangkat (Android / iPhone / iPad) & ketikkan nama/model HP/Tablet Anda. Detail akun & link login akan langsung muncul di invoice pesanan Anda.
                                </div>
                            @elseif($isApp)
                                <div class="text-xs text-indigo-700 dark:text-indigo-300 font-semibold mt-1 bg-indigo-50 dark:bg-indigo-950/60 p-2.5 rounded-lg border border-indigo-100 dark:border-indigo-800/40">
                                    <i class="fas fa-envelope mr-1"></i> Masukkan alamat email aktif Anda. Akun atau link invite/undangan akan dikirim melalui riwayat pesanan (invoice) atau email Anda.
                                </div>
                            @elseif(str_contains($gameName, 'mobile legend'))
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Contoh: <strong>12345678</strong> untuk User ID dan <strong>1234</strong> untuk Zone ID. (Klik avatar profil di pojok kiri atas).</div>
                            @elseif(str_contains($gameName, 'magic chess'))
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Contoh: <strong>12345678</strong> untuk User ID dan <strong>1234</strong> untuk Zone ID. (Buka game Magic Chess: Go Go &gt; klik Avatar Profil di pojok kiri atas untuk melihat User ID dan Zone ID).</div>
                            @elseif(str_contains($gameName, 'valorant'))
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Contoh: <strong>Jett#1234</strong> atau <strong>Username#TAG</strong> (Lengkap dengan tanda pagar #).</div>
                            @elseif(str_contains($gameName, 'free fire'))
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Contoh: 1234567890 (Player ID di profil game).</div>
                            @elseif(str_contains($gameName, 'roblox'))
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Contoh: Username Akun Roblox Anda.</div>
                            @elseif(str_contains($gameName, 'genshin'))
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Contoh: 800123456 (Server Asia).</div>
                            @elseif(str_contains($gameName, 'pubg'))
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Contoh: 5123456789 (User ID di profil game).</div>
                            @else
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">Pastikan data yang Anda masukkan valid agar pesanan tidak gagal.</div>
                            @endif
                        </div>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="font-bold text-blue-600 dark:text-blue-400">2.</span>
                        <span>Pilih nominal item atau voucher yang Anda inginkan dari daftar yang tersedia.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="font-bold text-blue-600 dark:text-blue-400">3.</span>
                        <span>Pilih salah satu metode pembayaran yang paling memudahkan Anda.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="font-bold text-blue-600 dark:text-blue-400">4.</span>
                        <span>Klik tombol <strong>Beli Sekarang</strong> dan selesaikan pembayaran. @if($isApp) Undangan / akun akan dikirimkan otomatis ke Email & Invoice Anda! @elseif($game->category == 'Voucher' || str_contains($gameName, 'voucher') || str_contains($gameName, 'wallet')) Kode voucher akan otomatis tampil di invoice dan dikirimkan ke WhatsApp Anda! @else Pesanan akan diproses otomatis! @endif</span>
                    </li>
                </ul>
            </div>
        @php
            $productPromoMap = [];
            $activeCategoryProducts = collect($categories)->flatten();
            foreach ($activeCategoryProducts as $p) {
                $calc = \App\Helpers\PromoHelper::calculateDiscount(auth()->user(), (float)$p->price_sell, $game, (float)$p->price_modal);
                $productPromoMap[$p->id] = array_merge([
                    'original_price' => (float)$p->price_sell,
                    'original_formatted' => 'Rp' . number_format($p->price_sell, 0, ',', '.'),
                    'modal_price' => (float)$p->price_modal,
                    'default_promo_type' => $calc['promo_type'],
                    'default_final_amount' => $calc['final_amount'],
                    'default_final_formatted' => 'Rp' . number_format($calc['final_amount'], 0, ',', '.'),
                    'default_savings' => $calc['savings_text'],
                ], $calc);
            }
        @endphp

        <div class="container mx-auto px-4 py-8">
            <div class="flex flex-col lg:flex-row gap-6">
                <!-- Kiri: Info Game -->
                <div class="w-full lg:w-1/4">
                    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-lg rounded-2xl overflow-hidden sticky top-24">
                        <div class="relative w-full h-64 lg:h-48 bg-gradient-to-tr from-slate-900 via-indigo-950 to-slate-900 flex items-center justify-center overflow-hidden">
                            @if($game->cover_image)
                                <img src="{{ $game->cover_image }}" alt="{{ $game->name }}" class="w-full h-full object-cover">
                            @elseif($game->thumbnail)
                                <img src="{{ $game->thumbnail }}" alt="{{ $game->name }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-4xl text-indigo-500"><i class="fas fa-gamepad"></i></div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-gray-900 via-transparent to-transparent opacity-80"></div>
                            <div class="absolute bottom-3 left-4 right-4">
                                <span class="px-2.5 py-1 bg-indigo-600 text-white font-bold text-xs rounded-lg shadow-md uppercase tracking-wider">{{ $game->category ?? 'Game' }}</span>
                            </div>
                        </div>
                        
                        <div class="p-5">
                            <h1 class="text-xl font-black text-gray-900 dark:text-white leading-tight">{{ $game->name }}</h1>
                            <p class="text-xs text-indigo-600 dark:text-indigo-400 font-bold mt-0.5">{{ $game->developer ?? 'Official Publisher' }}</p>
                            
                            <hr class="my-4 border-gray-100 dark:border-gray-700">
                            
                            <div class="space-y-2.5 text-xs">
                                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                                    <i class="fas fa-bolt text-amber-500 w-4 text-center"></i>
                                    <span>Proses Otomatis & Cepat</span>
                                </div>
                                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                                    <i class="fas fa-shield-alt text-emerald-500 w-4 text-center"></i>
                                    <span>Layanan 100% Legal & Aman</span>
                                </div>
                                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                                    <i class="fas fa-headset text-indigo-500 w-4 text-center"></i>
                                    <span>Bantuan CS 24/7 Siaga</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kanan: Form Transaksi -->
                <div class="w-full lg:w-3/4" x-data="{
                    selectedProduct: @if($isTransfer && $transferFirstProduct) '{{ $transferFirstProduct->id }}' @else sessionStorage.getItem('totap_product_{{ $game->slug }}') || null @endif,
                    selectedPayment: sessionStorage.getItem('totap_payment_{{ $game->slug }}') || 'qris',
                    selectedVaBank: 'va_bri',
                    selectedPromo: sessionStorage.getItem('totap_promo_{{ $game->slug }}') || 'auto',
                    playerId: sessionStorage.getItem('totap_player_id_{{ $game->slug }}') || '',
                    zoneId: sessionStorage.getItem('totap_zone_id_{{ $game->slug }}') || '',
                    stockMap: {{ json_encode($stockMap ?? []) }},
                    queueMap: {{ json_encode($queueMap ?? []) }},
                    stockCountMap: {{ json_encode($stockCountMap ?? []) }},
                    productPromoMap: {{ json_encode($productPromoMap) }},
                    isTransferMode: {{ $isTransfer ? 'true' : 'false' }},
                    transferProductId: {{ $transferFirstProduct ? "'" . $transferFirstProduct->id . "'" : 'null' }},
                    transferFeeType: '{{ $game->transfer_fee_type ?? 'flat' }}',
                    transferFeeValue: {{ (float) ($game->transfer_fee_value ?? 0) }},
                    customAmount: '',
                    getAvailablePromos() {
                        if (this.isTransferMode) return [];
                        if (!this.selectedProduct || !this.productPromoMap[this.selectedProduct]) return [];
                        return this.productPromoMap[this.selectedProduct].eligible_promos || [];
                    },
                    getCurrentPrice() {
                        if (this.isTransferMode) {
                            const a = parseInt(this.customAmount) || 0;
                            if (a <= 0) return 0;
                            const fee = this.transferFeeType === 'percent' ? Math.ceil(a * this.transferFeeValue / 100) : this.transferFeeValue;
                            return a + fee;
                        }
                        if (!this.selectedProduct || !this.productPromoMap[this.selectedProduct]) return 0;
                        const item = this.productPromoMap[this.selectedProduct];
                        if (this.selectedPromo === 'none' || !item.eligible_promos || item.eligible_promos.length === 0) {
                            return item.original_price;
                        }
                        const chosen = item.eligible_promos.find(ep => ep.type === this.selectedPromo);
                        return chosen ? chosen.final_amount : item.default_final_amount;
                    },
                    getQrisFee() {
                        if (this.selectedPayment !== 'qris') return 0;
                        const base = Number(this.getCurrentPrice()) || 0;
                        if (base <= 0) return 0;
                        const feeFor = (t) => Math.ceil(t * 0.007) + (t > 250000 ? 700 : 250);
                        let total = Math.ceil((base + 250) / 0.993);
                        if (total > 250000) total = Math.ceil((base + 700) / 0.993);
                        while (total - feeFor(total) < base) total++;
                        while (total > 1 && (total - 1) - feeFor(total - 1) >= base) total--;
                        return total - base;
                    },
                    getVaFee() {
                        if (this.selectedPayment !== 'va') return 0;
                        const base = Number(this.getCurrentPrice()) || 0;
                        if (base <= 0) return 0;
                        let total = base + 5000;
                        if (total <= 1000000) return 5000;
                        const feeFor = (t) => Math.ceil(t * 0.01);
                        total = Math.ceil(base / 0.99);
                        while (total - feeFor(total) < base) total++;
                        while (total > 1 && (total - 1) - feeFor(total - 1) >= base) total--;
                        return total - base;
                    },
                    getCurrentPriceFormatted() {
                        return 'Rp' + Number(Number(this.getCurrentPrice()) + this.getQrisFee() + this.getVaFee()).toLocaleString('id-ID');
                    },
                    fetchStock() {
                        fetch('{{ route('topup.stock-status', $game->slug) }}', { headers: { 'Accept': 'application/json' } })
                            .then(res => res.json())
                            .then(data => {
                                if (data && data.stock_map) {
                                    this.stockMap = data.stock_map;
                                    if (data.queue_map) {
                                        this.queueMap = data.queue_map;
                                    }
                                    if (data.stock_count_map) {
                                        this.stockCountMap = data.stock_count_map;
                                    }
                                    if (this.selectedProduct && this.stockMap[this.selectedProduct]) {
                                        this.selectedProduct = null;
                                    }
                                }
                            })
                            .catch(() => {});
                    },
                    init() {
                        this.$watch('selectedProduct', v => {
                            sessionStorage.setItem('totap_product_{{ $game->slug }}', v || '');
                            if (v && this.productPromoMap[v]) {
                                const item = this.productPromoMap[v];
                                if (item.eligible_promos && item.eligible_promos.length > 0) {
                                    const hasPromo = item.eligible_promos.some(ep => ep.type === this.selectedPromo);
                                    if (!hasPromo && this.selectedPromo !== 'none') {
                                        this.selectedPromo = item.default_promo_type;
                                    }
                                } else {
                                    this.selectedPromo = 'none';
                                }
                            }
                        });
                        this.$watch('selectedPayment', v => sessionStorage.setItem('totap_payment_{{ $game->slug }}', v || ''));
                        this.$watch('selectedPromo', v => sessionStorage.setItem('totap_promo_{{ $game->slug }}', v || 'auto'));
                        this.$watch('playerId', v => sessionStorage.setItem('totap_player_id_{{ $game->slug }}', v || ''));
                        this.$watch('zoneId', v => sessionStorage.setItem('totap_zone_id_{{ $game->slug }}', v || ''));
                        
                        // Auto-polling real-time setiap 3 detik & saat tab dibuka
                        setInterval(() => this.fetchStock(), 3000);
                        window.addEventListener('focus', () => this.fetchStock());

                        // Jika setelah login ada tanda auto-submit, jalankan submit otomatis
                        if (sessionStorage.getItem('totap_auto_submit_{{ $game->slug }}') === '1') {
                            sessionStorage.removeItem('totap_auto_submit_{{ $game->slug }}');
                            @auth
                                this.$nextTick(() => {
                                    if (this.selectedProduct && this.playerId) {
                                        const formEl = document.getElementById('topup-form');
                                        if (formEl) formEl.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                                    }
                                });
                            @endauth
                        }
                    }
                }">
                    <form action="{{ route('topup.process', $game->slug) }}" method="POST" id="topup-form">
                        @csrf
                        <input type="hidden" name="product_id" x-model="selectedProduct">
                        <input type="hidden" name="selected_promo" x-model="selectedPromo">
                        <input type="hidden" name="service_fee" id="service-fee-input" value="0">
                        
                        <div class="flex flex-col xl:flex-row gap-6 items-start">
                            <!-- Kolom Tengah: Tujuan & Nominal -->
                            <div class="w-full xl:w-7/12 space-y-6">
                                <!-- Step 1: Player ID / Email -->
                                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-lg rounded-2xl p-5">
                                    <div class="flex items-center gap-3 mb-4">
                                        <div class="w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold">1</div>
                                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                                            @if($isApp)
                                                Masukkan Data Tujuan (Email)
                                            @else
                                                Masukkan Tujuan
                                            @endif
                                        </h3>
                                    </div>

                                    @if($isNetflix)
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                                    <i class="fas fa-mobile-alt text-indigo-500"></i>
                                                    {{ $field1Label }}
                                                </label>
                                                <input type="text" name="player_id" x-model="playerId" 
                                                    placeholder="Contoh: iPhone 13 / Samsung A54 / iPad Air" required
                                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                                    <i class="fas fa-tablet-alt text-indigo-500"></i>
                                                    {{ $field2Label }}
                                                </label>
                                                <select name="zone_id" x-model="zoneId" required
                                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm cursor-pointer">
                                                    <option value="" disabled>-- Pilih Tipe Device --</option>
                                                    <option value="Android">📱 Android (HP / Tablet)</option>
                                                    <option value="iPhone">🍏 iPhone (iOS)</option>
                                                    <option value="iPad">📱 iPad (iPadOS)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="mt-3 p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-[11px] text-amber-800 dark:text-amber-300 flex items-start gap-2 font-medium">
                                            <i class="fas fa-shield-alt text-amber-500 text-sm mt-0.5 shrink-0"></i>
                                            <span><strong>Ketentuan Device:</strong> 1 Akun/Profil hanya untuk <strong>1 Perangkat HP/Tablet</strong> (Android, iPhone, atau iPad). Tidak diperkenankan untuk Smart TV atau Laptop/PC.</span>
                                        </div>
                                    @elseif($isRequiresZone)
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                                    @if($isApp)
                                                        <i class="fas fa-envelope text-indigo-500"></i>
                                                    @endif
                                                    {{ $field1Label }}
                                                </label>
                                                <input type="{{ $isApp ? 'email' : 'text' }}" name="player_id" x-model="playerId" 
                                                    placeholder="{{ $game->target_field_1_placeholder ?: ($isApp ? 'Masukkan alamat email aktif' : 'Contoh: 12345678') }}" required
                                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                                    {{ $field2Label }}
                                                </label>
                                                <input type="text" name="zone_id" x-model="zoneId" 
                                                    placeholder="{{ $game->target_field_2_placeholder ?: 'Contoh: 1234' }}" required
                                                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm">
                                            </div>
                                        </div>
                                    @else
                                        <!-- Full Width Single Input (Memanjang Sampai Kanan Penuh) -->
                                        <div class="w-full">
                                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                                @if($isApp)
                                                    <i class="fas fa-envelope text-indigo-500"></i>
                                                @else
                                                    <i class="fas fa-user text-indigo-500"></i>
                                                @endif
                                                {{ $field1Label }}
                                            </label>
                                            <input type="{{ $isApp ? 'email' : 'text' }}" name="player_id" x-model="playerId" 
                                                placeholder="{{ $game->target_field_1_placeholder ?: ($isApp ? 'Masukkan alamat email aktif (contoh: nama@gmail.com)' : ($game->slug == 'valorant' ? 'Contoh: RiotID#1234' : 'Masukkan ' . $field1Label)) }}" required
                                                class="w-full block rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm">
                                        </div>
                                    @endif

                                    <!-- Keterangan Tambahan di Bawah Input -->
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 flex items-center gap-1.5">
                                        @if(!empty($game->target_field_1_help))
                                            <span>💡</span> <em>{{ $game->target_field_1_help }}</em>
                                        @elseif($isApp)
                                            <span>📧</span> <em>Data akun / link undangan resmi akan otomatis tampil di layar dan tertera pada invoice pesanan.</em>
                                        @else
                                            <span>💡</span> <em>Pastikan data yang Anda masukkan valid agar pesanan langsung masuk otomatis.</em>
                                        @endif
                                    </p>
                                </div>

                                 <!-- Step 2: Nominal -->
                                 <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-lg rounded-2xl p-5">
                                     @php
                                         $isFirstUserEligible = !empty($isFirstTime) && !empty($promoSettings['first_user_active']) && \App\Helpers\PromoHelper::isCategoryEligible($game, $promoSettings['first_user_categories']);
                                         $isDayPromoEligible = !empty($dayCheck['active']) && \App\Helpers\PromoHelper::isCategoryEligible($game, $promoSettings['day_promo_categories']);
                                         $isDatePromoEligible = !empty($dateCheck['active']) && \App\Helpers\PromoHelper::isCategoryEligible($game, $promoSettings['date_promo_categories']);
                                         $fuValueForGame = \App\Helpers\PromoHelper::valueForCategory($promoSettings, 'first_user', $game);
                                         $dayValueForGame = \App\Helpers\PromoHelper::valueForCategory($promoSettings, 'day_promo', $game);
                                         $dateValueForGame = \App\Helpers\PromoHelper::valueForCategory($promoSettings, 'date_promo', $game);
                                     @endphp

                                     <div class="flex items-center justify-between mb-4">
                                         <div class="flex items-center gap-3">
                                             <div class="w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold">2</div>
                                             <h3 class="text-lg font-bold text-gray-900 dark:text-white">Pilih Nominal</h3>
                                         </div>
                                         @if($isDatePromoEligible)
                                             <span class="px-3.5 py-1 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-black rounded-full shadow-md animate-pulse flex items-center gap-1.5">
                                                 <span>🗓️</span> {{ $promoSettings['promo_date_title'] }}
                                             </span>
                                         @elseif($isDayPromoEligible)
                                             <span class="px-3.5 py-1 bg-gradient-to-r from-emerald-500 to-teal-500 text-white text-xs font-black rounded-full shadow-md animate-pulse flex items-center gap-1.5">
                                                 <span>🔥</span> Promo Hari {{ $dayCheck['day_name'] }}
                                             </span>
                                         @elseif($isFirstUserEligible)
                                             <span class="px-3.5 py-1 bg-gradient-to-r from-pink-500 to-indigo-600 text-white text-xs font-black rounded-full shadow-md flex items-center gap-1.5">
                                                 <span>🎁</span> Diskon Akun Baru
                                             </span>
                                         @endif
                                     </div>

                                     <!-- Promo Alert Box (High Contrast & Glowing) -->
                                     @if($isDatePromoEligible)
                                         <div class="mb-5 p-4 rounded-2xl bg-gradient-to-r from-amber-500/15 via-orange-500/10 to-amber-500/15 dark:from-amber-950/70 dark:via-orange-950/70 dark:to-amber-950/70 border-2 border-amber-500/50 shadow-md">
                                             <div class="flex items-start gap-3">
                                                 <div class="w-9 h-9 rounded-xl bg-amber-500/20 flex items-center justify-center text-xl shrink-0">
                                                     🗓️
                                                 </div>
                                                 <div class="flex-1">
                                                     <h5 class="font-black text-xs sm:text-sm text-amber-700 dark:text-amber-300 uppercase tracking-wide">
                                                         {{ $promoSettings['promo_date_title'] ?: 'Promo Tanggal Spesial' }}
                                                     </h5>
                                                     <p class="text-xs text-gray-700 dark:text-gray-200 font-medium mt-0.5 leading-relaxed">
                                                         Nikmati potongan hingga <strong class="text-amber-500 dark:text-amber-300 font-black text-sm">{{ $promoSettings['date_promo_type'] === 'percent' ? $dateValueForGame.'%' : 'Rp'.number_format($dateValueForGame, 0, ',', '.') }}</strong> otomatis saat checkout!
                                                         @if($promoSettings['date_promo_min_spend'] > 0)
                                                             <span class="text-gray-500 dark:text-gray-400 text-[11px] font-normal">(*Min. belanja Rp{{ number_format($promoSettings['date_promo_min_spend'], 0, ',', '.') }})</span>
                                                         @endif
                                                     </p>
                                                 </div>
                                             </div>
                                         </div>
                                     @elseif($isDayPromoEligible)
                                         <div class="mb-5 p-4 rounded-2xl bg-gradient-to-r from-emerald-500/15 via-teal-500/10 to-emerald-500/15 dark:from-emerald-950/70 dark:via-teal-950/70 dark:to-emerald-950/70 border-2 border-emerald-500/50 shadow-md">
                                             <div class="flex items-start gap-3">
                                                 <div class="w-9 h-9 rounded-xl bg-emerald-500/20 flex items-center justify-center text-xl shrink-0">
                                                     🔥
                                                 </div>
                                                 <div class="flex-1">
                                                     <h5 class="font-black text-xs sm:text-sm text-emerald-700 dark:text-emerald-300 uppercase tracking-wide">
                                                         {{ $promoSettings['promo_day_title'] ?: 'Promo Spesial Hari '.$dayCheck['day_name'] }}
                                                     </h5>
                                                     <p class="text-xs text-gray-700 dark:text-gray-200 font-medium mt-0.5 leading-relaxed">
                                                         Nikmati potongan hingga <strong class="text-amber-500 dark:text-amber-300 font-black text-sm">{{ $promoSettings['day_promo_type'] === 'percent' ? $dayValueForGame.'%' : 'Rp'.number_format($dayValueForGame, 0, ',', '.') }}</strong> otomatis saat checkout!
                                                         @if($promoSettings['day_promo_min_spend'] > 0)
                                                             <span class="text-gray-500 dark:text-gray-400 text-[11px] font-normal">(*Min. belanja Rp{{ number_format($promoSettings['day_promo_min_spend'], 0, ',', '.') }})</span>
                                                         @endif
                                                     </p>
                                                 </div>
                                             </div>
                                         </div>
                                     @elseif($isFirstUserEligible)
                                         <div class="mb-5 p-4 rounded-2xl bg-gradient-to-r from-pink-500/15 via-purple-500/10 to-indigo-500/15 dark:from-pink-950/70 dark:via-purple-950/70 dark:to-indigo-950/70 border-2 border-pink-500/50 shadow-md">
                                             <div class="flex items-start gap-3">
                                                 <div class="w-9 h-9 rounded-xl bg-pink-500/20 flex items-center justify-center text-xl shrink-0">
                                                     🎁
                                                 </div>
                                                 <div class="flex-1">
                                                     <h5 class="font-black text-xs sm:text-sm text-pink-600 dark:text-pink-300 uppercase tracking-wide">
                                                         {{ $promoSettings['first_user_title'] ?: 'Diskon Spesial Pengguna Baru' }}
                                                     </h5>
                                                     <p class="text-xs text-gray-700 dark:text-gray-200 font-medium mt-0.5 leading-relaxed">
                                                         Dapatkan diskon <strong class="text-amber-500 dark:text-amber-300 font-black text-sm">{{ $promoSettings['first_user_type'] === 'percent' ? $fuValueForGame.'%' : 'Rp'.number_format($fuValueForGame, 0, ',', '.') }}</strong> khusus transaksi pertama akun Anda!
                                                         @if($promoSettings['first_user_min_spend'] > 0)
                                                             <span class="text-gray-500 dark:text-gray-400 text-[11px] font-normal">(*Min. belanja Rp{{ number_format($promoSettings['first_user_min_spend'], 0, ',', '.') }})</span>
                                                         @endif
                                                     </p>
                                                 </div>
                                             </div>
                                         </div>
                                     @endif
                                     
@if($isTransfer)
                                     <div class="mb-2">
                                         <label class="block text-sm font-bold text-gray-900 dark:text-white mb-2">Nominal Transfer</label>
                                         <div class="relative">
                                             <span class="absolute left-4 top-1/2 -translate-y-1/2 font-black text-gray-500 dark:text-gray-400">Rp</span>
                                             <input type="number" name="custom_amount" x-model="customAmount" min="{{ $transferMinAmount }}" max="{{ $transferMaxAmount }}" step="500" placeholder="Contoh: 50000" class="w-full pl-12 pr-4 py-3.5 rounded-xl border-2 border-gray-200 dark:border-gray-700 dark:bg-gray-900 focus:border-emerald-500 focus:ring-emerald-500 font-black text-lg text-gray-900 dark:text-white">
                                         </div>
                                         <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 font-medium">Minimal Rp{{ number_format($transferMinAmount, 0, ',', '.') }}, maksimal Rp{{ number_format($transferMaxAmount, 0, ',', '.') }} per transaksi. Jasa transfer: {{ ($game->transfer_fee_type ?? 'flat') === 'percent' ? rtrim(rtrim(number_format((float) ($game->transfer_fee_value ?? 0), 2, ',', '.'), '0'), ',') . '% dari nominal' : 'Rp' . number_format((float) ($game->transfer_fee_value ?? 0), 0, ',', '.') . ' per transaksi' }}. Saldo akan ditransfer ke nomor tujuan setelah pembayaran terkonfirmasi.</p>
                                         @if(!$transferFirstProduct)
                                             <div class="mt-3 p-3.5 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 text-xs font-bold">
                                                 Layanan ini belum siap dipakai karena belum ada produk aktif. Tambahkan satu produk manual berstatus Tersedia untuk layanan ini dari halaman admin, lalu muat ulang halaman ini.
                                             </div>
                                         @endif
                                         @if($transferFirstProduct)
                                             <div class="hidden">
                                                 <label data-product-id="{{ $transferFirstProduct->id }}" data-product-name="{{ $transferFirstProduct->name }}" data-product-price="0" data-product-stock-label="Manual">
                                                     <input type="radio" name="product_id" value="{{ $transferFirstProduct->id }}" checked>
                                                 </label>
                                             </div>
                                         @endif
                                     </div>
                                     @endif
                                     @if(!$isTransfer)
                                     @foreach($categories as $cat => $catProducts)
                                         <h4 class="font-black text-gray-900 dark:text-white mb-3 mt-6 border-b border-gray-200 dark:border-gray-700 pb-2 text-sm sm:text-base flex items-center gap-2">
                                             <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                             <span>{{ $cat }}</span>
                                         </h4>
                                          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3.5">
                                             @foreach($catProducts as $product)
                                                 @php
                                                     $prodCalc = $productPromoMap[$product->id] ?? [
                                                         'final_amount' => $product->price_sell,
                                                         'has_discount' => false,
                                                         'default_final_amount' => $product->price_sell,
                                                     ];
                                                      $prodStockCount = $stockCountMap[(string)$product->id] ?? null;
                                                      $catLowerProd = strtolower($game->category ?? '');
                                                      $isAppPremiumProd = str_contains($catLowerProd, 'app') || str_contains($catLowerProd, 'aplikasi') || str_contains($catLowerProd, 'streaming') || str_contains($catLowerProd, 'voucher') || str_contains($catLowerProd, 'entertainment');
                                                      if ($prodStockCount !== null && $prodStockCount > 0) {
                                                          // Khusus Aplikasi Premium: tampilkan jumlah stok sebagai Pcs (samakan dengan badge Stok VIP di admin)
                                                          $prodStockLabel = $isAppPremiumProd ? ($prodStockCount . ' Pcs') : ($prodStockCount . ' Tersedia');
                                                      } elseif ($prodStockCount === 0 || (!empty($stockMap[(string)$product->id]))) {
                                                          $prodStockLabel = 'Stok Habis';
                                                      } else {
                                                          $prodStockLabel = 'Manual';
                                                      }
                                                     $displayName = $product->name;
                                                     $displayName = preg_replace('/\s*\(\s*\d+\s*(?:\+\s*\d+)?\s*(?:Bonus|bonus)?\s*\)/i', '', $displayName);
                                                     if (preg_match('/(?:Mobile Legends|Free Fire)\s*-\s*(\d+)\s*Diamonds?\s*\+\s*(\d+)\s*Bonus/i', $displayName, $m)) {
                                                         $displayName = ((int)$m[1] + (int)$m[2]) . " Diamonds";
                                                     } elseif (preg_match('/(?:Mobile Legends|Free Fire)\s*-\s*(\d+)\s*\+\s*(\d+)\s*Diamonds?/i', $displayName, $m)) {
                                                         $displayName = ((int)$m[1] + (int)$m[2]) . " Diamonds";
                                                     } elseif (preg_match('/(?:Mobile Legends|Free Fire)\s*-\s*([^#]+?)(?:\s*\(#\d+\))?$/i', $displayName, $m)) {
                                                         $displayName = trim($m[1]);
                                                     }
                                                     $displayName = preg_replace('/\s*\(#\d+\)/', '', $displayName);
                                                     $displayName = preg_replace('/\s+Tested$/i', '', $displayName);
                                                     $displayName = preg_replace('/\s+2x Bonus$/i', '', $displayName);
                                                     $displayName = trim($displayName);
                                                 @endphp
                                                 <div @click="if(!stockMap['{{ $product->id }}']) selectedProduct = '{{ $product->id }}'"
                                                      data-product-id="{{ $product->id }}"
                                                      data-product-name="{{ $displayName }}"
                                                      data-product-price="Rp{{ number_format($prodCalc['final_amount'], 0, ',', '.') }}"
                                                      data-product-original-price="Rp{{ number_format($product->price_sell, 0, ',', '.') }}"
                                                      data-is-queue="{{ (!empty($queueMap[$product->id])) ? '1' : '0' }}"
                                                       data-product-stock-label="{{ $prodStockLabel }}"
                                                       data-product-stock-count="{{ $prodStockCount !== null ? $prodStockCount : '' }}"
                                                      :class="{
                                                          'border-2 border-dashed border-gray-300 dark:border-gray-700 bg-gray-100/50 dark:bg-gray-800/40 opacity-40 cursor-not-allowed select-none': stockMap['{{ $product->id }}'],
                                                          'border-2 border-indigo-500 bg-indigo-50/60 dark:bg-gray-900 shadow-lg shadow-indigo-500/20 ring-2 ring-indigo-500/50 scale-[1.02] cursor-pointer': !stockMap['{{ $product->id }}'] && selectedProduct == '{{ $product->id }}',
                                                          'border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-indigo-400 dark:hover:border-indigo-500 hover:bg-indigo-50/30 dark:hover:bg-gray-700/60 shadow-sm hover:shadow-md hover:scale-[1.01] cursor-pointer': !stockMap['{{ $product->id }}'] && selectedProduct != '{{ $product->id }}'
                                                      }"
                                                      class="relative rounded-2xl p-4 transition-all duration-200 text-center flex flex-col justify-between min-h-[115px] overflow-hidden group">
                                                     
                                                     <!-- Active Indicator Checkmark -->
                                                     <template x-if="selectedProduct == '{{ $product->id }}'">
                                                         <div class="absolute top-2 right-2 w-5 h-5 bg-indigo-600 text-white rounded-full flex items-center justify-center text-[10px] font-black shadow-sm">
                                                             <i class="fas fa-check"></i>
                                                         </div>
                                                     </template>

                                                     <div :class="stockMap['{{ $product->id }}'] ? 'text-gray-400 dark:text-gray-500 line-through' : 'text-gray-900 dark:text-white'" 
                                                          class="text-xs sm:text-sm font-bold leading-snug mb-2 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors">
                                                         {{ $displayName }}
                                                     </div>
                                                     
                                                     <div class="space-y-1 mt-auto">
                                                         @if($prodCalc['has_discount'])
                                                             <!-- Coretan Harga Asli -->
                                                             <div class="text-[11px] text-gray-400 dark:text-gray-400 font-semibold line-through font-mono">
                                                                 Rp{{ number_format($product->price_sell, 0, ',', '.') }}
                                                             </div>
                                                             <!-- Harga Promo Menonjol & Jelas -->
                                                             <div class="text-sm sm:text-base font-black text-amber-500 dark:text-amber-300 font-mono tracking-tight">
                                                                 Rp{{ number_format($prodCalc['final_amount'], 0, ',', '.') }}
                                                             </div>
                                                             <!-- Badge Hemat -->
                                                             <div class="pt-0.5">
                                                                 <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-gradient-to-r from-pink-500 to-rose-600 text-white shadow-sm">
                                                                     ⚡ {{ $prodCalc['savings_text'] }}
                                                                 </span>
                                                             </div>
                                                         @else
                                                             <!-- Harga Normal -->
                                                             <div :class="stockMap['{{ $product->id }}'] ? 'text-gray-400' : 'text-indigo-600 dark:text-indigo-400'" class="text-xs sm:text-sm font-black font-mono">
                                                                 Rp{{ number_format($product->price_sell, 0, ',', '.') }}
                                                             </div>
                                                         @endif

                                                         <template x-if="stockMap['{{ $product->id }}']">
                                                             <span class="inline-block text-[10px] font-black text-red-600 dark:text-red-400 bg-red-100 dark:bg-red-950/80 px-2 py-0.5 rounded-md border border-red-200 dark:border-red-800/60 mt-1">Stok Habis</span>
                                                         </template>
                                                          @if($prodStockCount !== null && $prodStockCount > 0)
                                                          <template x-if="!stockMap['{{ $product->id }}']">
                                                              <span class="inline-block text-[10px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950/80 px-2 py-0.5 rounded-md border border-emerald-200 dark:border-emerald-800/60 mt-1">Sisa {{ $prodStockCount }}</span>
                                                          </template>
                                                          @elseif($prodStockCount === null)
                                                          <template x-if="!stockMap['{{ $product->id }}']">
                                                              <span class="inline-block text-[10px] font-black text-blue-600 dark:text-blue-400 bg-blue-100 dark:bg-blue-950/80 px-2 py-0.5 rounded-md border border-blue-200 dark:border-blue-800/60 mt-1">Manual</span>
                                                          </template>
                                                          @endif
                                                     </div>
                                                 </div>
                                             @endforeach
                                          </div>
                                      @endforeach
                                     @endif
                                  </div>
                              </div>

                            <!-- Kolom Kanan: Promo & Metode Pembayaran -->
                            <div class="w-full xl:w-5/12 space-y-4" style="position: sticky; top: 5rem; align-self: flex-start; max-height: calc(100vh - 5.5rem); overflow-y: auto;">
                                
                                <!-- Box Pilihan Promo Pelanggan (Muncul jika ada promo yang memenuhi syarat) -->
                                <div x-show="selectedProduct && getAvailablePromos().length > 0"
                                     x-transition:enter="transition ease-out duration-300"
                                     x-transition:enter-start="opacity-0 -translate-y-2"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-xl rounded-2xl p-4 space-y-2.5">
                                    <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-2">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-full bg-amber-400 text-gray-950 flex items-center justify-center text-xs font-black shadow-sm">
                                                <i class="fas fa-gift"></i>
                                            </span>
                                            <h4 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                                Pilih Promo Diskon
                                            </h4>
                                        </div>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-600">
                                            Pilih 1 promo
                                        </span>
                                    </div>

                                    <div class="space-y-2 pt-0.5">
                                        <!-- Loop Tiap Promo yang Memenuhi Syarat -->
                                        <template x-for="promo in getAvailablePromos()" :key="promo.type">
                                            <label class="flex items-center justify-between p-2.5 sm:p-3 border-2 rounded-xl cursor-pointer shadow-sm transition"
                                                   :class="(selectedPromo === promo.type || (selectedPromo === 'auto' && promo.type === productPromoMap[selectedProduct]?.default_promo_type)) 
                                                       ? 'border-indigo-600 dark:border-indigo-500 bg-indigo-50/80 dark:bg-gray-900 ring-2 ring-indigo-500/20 text-gray-900 dark:text-white' 
                                                       : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/80 hover:border-gray-300 dark:hover:border-gray-600 text-gray-900 dark:text-gray-200'">
                                                <div class="flex items-center gap-3">
                                                    <input type="radio" name="promo_choice" :value="promo.type"
                                                           :checked="selectedPromo === promo.type || (selectedPromo === 'auto' && promo.type === productPromoMap[selectedProduct]?.default_promo_type)"
                                                           @change="selectedPromo = promo.type"
                                                           class="w-4 h-4 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                                    <div>
                                                        <div class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white" x-text="promo.title"></div>
                                                        <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-bold" x-text="promo.savings_text"></div>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-amber-300 border border-gray-200 dark:border-gray-600 font-mono shadow-sm" x-text="'Rp' + Number(promo.final_amount).toLocaleString('id-ID')"></span>
                                                </div>
                                            </label>
                                        </template>

                                        <!-- Opsi Tidak Memakai Promo (Simpan Promo) -->
                                        <label class="flex items-center justify-between p-2 rounded-xl border cursor-pointer transition text-xs"
                                               :class="selectedPromo === 'none' 
                                                   ? 'border-gray-400 dark:border-gray-600 bg-gray-100 dark:bg-gray-900 text-gray-900 dark:text-white font-bold' 
                                                   : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50'">
                                            <div class="flex items-center gap-2.5">
                                                <input type="radio" name="promo_choice" value="none"
                                                       :checked="selectedPromo === 'none'"
                                                       @change="selectedPromo = 'none'"
                                                       class="w-4 h-4 text-gray-400 focus:ring-gray-400 cursor-pointer">
                                                <span class="text-[11px] text-gray-700 dark:text-gray-300">Jangan gunakan promo (simpan untuk nanti)</span>
                                            </div>
                                            <span class="text-[11px] font-mono font-bold text-gray-500 dark:text-gray-400" x-text="selectedProduct && productPromoMap[selectedProduct] ? productPromoMap[selectedProduct].original_formatted : ''"></span>
                                        </label>
                                    </div>
                                </div>

                                @php $refPrefill = session('ref_code') ?? request()->cookie('ref_code'); @endphp
                                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-xl rounded-2xl p-4">
                                    <label for="referral_code" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Kode Referral <span class="font-medium text-gray-400">(opsional)</span>
                                    </label>
                                    <input type="text" id="referral_code" name="referral_code" value="{{ $refPrefill }}" maxlength="30" placeholder="Contoh: RAKA88"
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm uppercase placeholder:normal-case">
                                    <p class="text-[11px] text-gray-400 mt-1.5">Punya kode dari reseller? Masukkan di sini agar reseller tersebut mendapat komisi dari pesanan ini. Harga yang Anda bayar tidak berubah.</p>
                                </div>

                                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-xl rounded-2xl p-4">
                                    <div class="flex items-center gap-3 mb-3">
                                        <div class="w-7 h-7 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shadow-md shadow-indigo-500/20">3</div>
                                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Metode Pembayaran</h3>
                                    </div>
                                    <div class="space-y-2.5">
                                        <!-- QRIS (Default) -->
                                        <label class="relative flex items-center justify-between p-3 border-2 rounded-xl cursor-pointer shadow-sm transition"
                                               :class="selectedPayment === 'qris' ? 'border-indigo-600 dark:border-indigo-500 bg-indigo-50/80 dark:bg-gray-900 ring-2 ring-indigo-500/20' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/80 hover:border-gray-300 dark:hover:border-gray-600'">
                                            <div class="flex items-center gap-3">
                                                <input type="radio" name="payment_method" x-model="selectedPayment" value="qris" class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500 cursor-pointer shrink-0">
                                                <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white tracking-wide">QRIS All Payment</span>
                                            </div>
                                            <div class="bg-white p-1 rounded-lg shadow-sm border border-gray-200 shrink-0 ml-3">
                                                <img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_QRIS.svg" alt="QRIS" class="h-5 object-contain">
                                            </div>
                                        </label>

                                        <!-- Saldo Akun / Wallet -->
                                        @php
                                            $userBalance = auth()->check() ? (float)auth()->user()->balance : 0;
                                        @endphp
                                        <label class="relative flex items-center justify-between p-3 border-2 rounded-xl cursor-pointer shadow-sm transition"
                                               :class="selectedPayment === 'balance' ? 'border-emerald-600 dark:border-emerald-500 bg-emerald-50/80 dark:bg-gray-900 ring-2 ring-emerald-500/20' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/80 hover:border-gray-300 dark:hover:border-gray-600'">
                                            <div class="flex items-center gap-3">
                                                <input type="radio" name="payment_method" x-model="selectedPayment" value="balance" class="w-4 h-4 text-emerald-600 border-gray-300 focus:ring-emerald-500 cursor-pointer shrink-0">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white tracking-wide">Saldo Akun</span>
                                                    @auth
                                                        <span class="px-2 py-0.5 bg-emerald-400 text-gray-950 font-black text-[10px] rounded-full shadow-sm tracking-wide">Rp{{ number_format($userBalance, 0, ',', '.') }}</span>
                                                    @else
                                                        <span class="px-2 py-0.5 bg-amber-400 text-gray-950 font-bold text-[10px] rounded-full shadow-sm">Perlu Login</span>
                                                    @endauth
                                                </div>
                                            </div>
                                            <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-sm shadow-sm border border-emerald-200 dark:border-emerald-700 shrink-0 ml-3">
                                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                                </svg>
                                            </div>
                                        </label>

                                        <!-- Transfer Bank (Virtual Account) -->
                                        <label class="relative flex items-center justify-between p-3 border-2 rounded-xl cursor-pointer shadow-sm transition"
                                               :class="selectedPayment === 'va' ? 'border-indigo-600 dark:border-indigo-500 bg-indigo-50/80 dark:bg-gray-900 ring-2 ring-indigo-500/20' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/80 hover:border-gray-300 dark:hover:border-gray-600'">
                                            <div class="flex items-center gap-3">
                                                <input type="radio" name="payment_method" x-model="selectedPayment" value="va" class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500 cursor-pointer shrink-0">
                                                <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white tracking-wide">Transfer Bank (VA)</span>
                                            </div>
                                            <div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 flex items-center justify-center text-sm shadow-sm border border-indigo-200 dark:border-indigo-700 shrink-0 ml-3">
                                                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M4 18h16M6 18v-7m4 7v-7m4 7v-7m4 7v-7M3 11l9-7 9 7H3z" />
                                                </svg>
                                            </div>
                                        </label>
                                        <div x-show="selectedPayment === 'va'" x-transition class="p-3 border-2 border-indigo-200 dark:border-indigo-800 rounded-xl bg-indigo-50/60 dark:bg-gray-900/60">
                                            <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1.5">Pilih Bank Tujuan</label>
                                            <select name="va_bank" x-model="selectedVaBank" class="w-full text-sm font-semibold rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500">
                                                @foreach(\App\Services\FintarService::VA_BANKS as $vaCode => $vaName)
                                                    <option value="{{ $vaCode }}">Virtual Account {{ $vaName }}</option>
                                                @endforeach
                                            </select>
                                            <p class="text-[10px] text-gray-500 dark:text-gray-400 font-medium mt-1.5">Nomor VA dibuat khusus untuk pesanan ini. Biaya VA Rp5.000 per pembayaran (di atas Rp1.000.000 sebesar 1%). Total minimal Rp10.000.</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Ringkasan Total Tagihan Dinamis -->
                                <div x-show="selectedProduct || isTransferMode" x-transition class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex justify-between items-center shadow-sm">
                                    <div>
                                        <span class="text-gray-500 dark:text-gray-400 block text-[11px] font-semibold">Total Pembayaran:</span>
                                        <span class="text-base sm:text-lg font-black font-mono text-indigo-600 dark:text-indigo-400" x-text="getCurrentPriceFormatted()"></span>
                                        <span x-show="selectedPayment === 'qris' && getQrisFee() > 0" class="block text-[10px] text-gray-400 dark:text-gray-500 font-semibold" x-text="'Termasuk biaya QRIS Rp' + Number(getQrisFee()).toLocaleString('id-ID')"></span>
                                        <span x-show="selectedPayment === 'va' && getVaFee() > 0" class="block text-[10px] text-gray-400 dark:text-gray-500 font-semibold" x-text="'Termasuk biaya VA Rp' + Number(getVaFee()).toLocaleString('id-ID')"></span>
                                    </div>
                                    <template x-if="selectedPromo !== 'none' && selectedProduct && productPromoMap[selectedProduct]?.has_discount">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                            <i class="fas fa-check-circle mr-1"></i> Promo Aktif
                                        </span>
                                    </template>
                                </div>
                                
                                <button type="submit" class="w-full py-3.5 rounded-xl font-black text-white text-sm shadow-xl transition-all transform hover:scale-[1.01] active:scale-98 flex items-center justify-center gap-2"
                                        :class="((selectedProduct || isTransferMode) && !(isTransferMode && !transferProductId)) ? 'bg-indigo-600 hover:bg-indigo-700 shadow-indigo-600/40 cursor-pointer' : 'bg-gray-400 dark:bg-gray-700 dark:text-gray-400 cursor-not-allowed opacity-75'"
                                        :disabled="(!selectedProduct && !isTransferMode) || (isTransferMode && !transferProductId)">
                                    <span>Beli Sekarang</span>
                                    <i class="fas fa-arrow-right text-xs"></i>
                                </button>

                                @if(!$isTransfer)
                                    {{-- Keranjang belanja: simpan barang ini di sesi,
                                         bayar beberapa produk sekaligus nanti.
                                         type button agar tidak memicu modal
                                         konfirmasi Beli Sekarang. --}}
                                    <button type="button" id="add-to-cart-btn"
                                            class="w-full py-3.5 rounded-xl font-black text-sm flex items-center justify-center gap-2 transition"
                                            style="background:#ffffff;border:2px solid #4f46e5;color:#4f46e5;cursor:pointer;"
                                            :disabled="!selectedProduct"
                                            :style="!selectedProduct ? 'background:#ffffff;border:2px solid #d1d5db;color:#9ca3af;cursor:not-allowed;opacity:0.75;' : 'background:#ffffff;border:2px solid #4f46e5;color:#4f46e5;cursor:pointer;'">
                                        <i class="fas fa-cart-plus text-xs"></i>
                                        <span>Tambah ke Keranjang</span>
                                    </button>
                                    <script>
                                        (function () {
                                            var btn = document.getElementById('add-to-cart-btn');
                                            if (!btn) return;
                                            btn.addEventListener('click', function () {
                                                var form = document.getElementById('topup-form');
                                                var fd = new FormData(form);
                                                var productId = fd.get('product_id');
                                                var playerId = (fd.get('player_id') || '').toString().trim();
                                                var zoneId = (fd.get('zone_id') || '').toString().trim();
                                                function warn(msg) {
                                                    if (window.Swal) {
                                                        Swal.fire({ icon: 'warning', title: 'Oops...', text: msg });
                                                    } else {
                                                        alert(msg);
                                                    }
                                                }
                                                if (!productId) { warn('Pilih nominal terlebih dahulu!'); return; }
                                                if (!playerId) { warn('Masukkan data tujuan terlebih dahulu!'); return; }
                                                var cartForm = document.createElement('form');
                                                cartForm.method = 'POST';
                                                cartForm.action = '{{ route('cart.add') }}';
                                                cartForm.style.display = 'none';
                                                var fields = {
                                                    _token: fd.get('_token') || '',
                                                    product_id: productId,
                                                    player_id: playerId,
                                                    zone_id: zoneId
                                                };
                                                Object.keys(fields).forEach(function (key) {
                                                    var input = document.createElement('input');
                                                    input.type = 'hidden';
                                                    input.name = key;
                                                    input.value = fields[key];
                                                    cartForm.appendChild(input);
                                                });
                                                document.body.appendChild(cartForm);
                                                cartForm.submit();
                                            });
                                        })();
                                    </script>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const form = document.getElementById('topup-form');
        const currentUserBalance = {{ auth()->check() ? (float)auth()->user()->balance : 0 }};
        
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Cegah submit langsung
            
            // JIKA USER BELUM LOGIN: TAMPILKAN MODAL LOGIN SEBELUM MELANJUTKAN PEMBAYARAN
            @guest
                sessionStorage.setItem('totap_auto_submit_{{ $game->slug }}', '1');
                Swal.fire({
                    icon: 'info',
                    title: '<span class="text-base sm:text-lg font-black text-gray-900 dark:text-white">Silakan Masuk Terlebih Dahulu</span>',
                    text: 'Untuk keamanan transaksi, invoice resmi, dan jaminan saldo refund, silakan Masuk atau Buat Akun terlebih dahulu.',
                    confirmButtonText: 'Masuk / Daftar Akun 🔐',
                    confirmButtonColor: '#4f46e5',
                    customClass: {
                        popup: 'rounded-3xl dark:bg-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 shadow-2xl'
                    }
                }).then(() => {
                    if (typeof openLoginModal === 'function') {
                        openLoginModal();
                    } else {
                        const modal = document.getElementById('modal-login-backdrop');
                        if (modal) modal.classList.remove('hidden');
                    }
                });
                return;
            @endguest
            
            const formData = new FormData(form);
            if (!formData.get('product_id')) {
                Swal.fire({ icon: 'warning', title: 'Oops...', text: 'Pilih nominal top up terlebih dahulu!' });
                return;
            }
            if (!formData.get('player_id')) {
                Swal.fire({ icon: 'warning', title: 'Oops...', text: 'Masukkan ID Anda terlebih dahulu!' });
                return;
            }

            const payMethodVal = formData.get('payment_method') || 'qris';
            const qrisFeeForBase = (base) => {
                base = Number(base) || 0;
                if (base <= 0) return 0;
                const feeFor = (t) => Math.ceil(t * 0.007) + (t > 250000 ? 700 : 250);
                let total = Math.ceil((base + 250) / 0.993);
                if (total > 250000) total = Math.ceil((base + 700) / 0.993);
                while (total - feeFor(total) < base) total++;
                while (total > 1 && (total - 1) - feeFor(total - 1) >= base) total--;
                return total - base;
            };
            const vaFeeForBase = (base) => {
                base = Number(base) || 0;
                if (base <= 0) return 0;
                let total = base + 5000;
                if (total <= 1000000) return 5000;
                const feeFor = (t) => Math.ceil(t * 0.01);
                total = Math.ceil(base / 0.99);
                while (total - feeFor(total) < base) total++;
                while (total > 1 && (total - 1) - feeFor(total - 1) >= base) total--;
                return total - base;
            };
            const vaBankNames = { va_bri: 'BRI', va_bni: 'BNI', va_mandiri: 'Mandiri', va_permata: 'Permata', va_cimb: 'CIMB Niaga', va_danamon: 'Danamon', va_maybank: 'Maybank' };
            const payFeeLabel = payMethodVal === 'va' ? 'Biaya VA' : 'Biaya QRIS';
            const payMethodDisplayFor = (fallbackDisplay) => payMethodVal === 'va' ? ('Transfer Bank (VA) ' + (vaBankNames[formData.get('va_bank')] || '')) : fallbackDisplay;
            const prodEl = document.querySelector(`[data-product-id="${formData.get('product_id')}"]`);
            const productName = prodEl ? prodEl.getAttribute('data-product-name') : 'Item Game';
            const productPrice = prodEl ? prodEl.getAttribute('data-product-price') : '';
            const productRawPrice = prodEl ? parseInt(productPrice.replace(/[^0-9]/g, '')) : 0;
            const productStockLabel = prodEl ? (prodEl.getAttribute('data-product-stock-label') || '{{ $isApp ? 'Manual' : 'Tersedia' }}') : '{{ $isApp ? 'Manual' : 'Tersedia' }}';

            if (payMethodVal === 'balance' && currentUserBalance < productRawPrice) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Saldo Akun Tidak Cukup!',
                    text: 'Saldo akun Anda saat ini (Rp' + currentUserBalance.toLocaleString('id-ID') + ') tidak mencukupi untuk nominal ' + productPrice + '. Silakan pilih metode QRIS All Payment.',
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'Pilih QRIS'
                });
                return;
            }
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = 'Mengecek ID... <i class="fas fa-spinner fa-spin ml-2"></i>';
            submitBtn.disabled = true;
            
            @php
                $isAppCategory = str_contains($catLower, 'app') || str_contains($catLower, 'aplikasi') || str_contains($catLower, 'streaming') || str_contains($catLower, 'voucher') || str_contains($catLower, 'transfer');
            @endphp

            @if($isAppCategory)
                // KHUSUS SEMUA APLIKASI PREMIUM & STREAMING:
                // Tidak perlu request ke backend / provider! Langsung tampilkan pop-up konfirmasi pesanan tanpa biaya layanan
                let modalBasePrice = productRawPrice;
                let transferRowsHtml = '';
                if ({{ $isTransfer ? 'true' : 'false' }}) {
                    const nominalTf = parseInt(formData.get('custom_amount')) || 0;
                    if (nominalTf < {{ $transferMinAmount }} || nominalTf > {{ $transferMaxAmount }}) {
                        Swal.fire({ icon: 'warning', title: 'Nominal Transfer Tidak Valid', text: 'Nominal transfer minimal Rp{{ number_format($transferMinAmount, 0, ',', '.') }} dan maksimal Rp{{ number_format($transferMaxAmount, 0, ',', '.') }} per transaksi.', confirmButtonColor: '#4f46e5' });
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                        return;
                    }
                    const jasaTf = ('{{ $game->transfer_fee_type ?? 'flat' }}' === 'percent')
                        ? Math.ceil(nominalTf * {{ number_format((float) ($game->transfer_fee_value ?? 0), 2, '.', '') }} / 100)
                        : {{ (int) ($game->transfer_fee_value ?? 0) }};
                    modalBasePrice = nominalTf + jasaTf;
                    transferRowsHtml = `
                        <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                            <span class="text-gray-500 dark:text-gray-400 font-semibold">Nominal Transfer:</span>
                            <span class="font-bold text-gray-900 dark:text-white font-mono">Rp${Number(nominalTf).toLocaleString('id-ID')}</span>
                        </div>
                        <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                            <span class="text-gray-500 dark:text-gray-400 font-semibold">Jasa Transfer:</span>
                            <span class="font-bold text-gray-900 dark:text-white font-mono">Rp${Number(jasaTf).toLocaleString('id-ID')}</span>
                        </div>
                    `;
                }

                const qrisFeeVal = payMethodVal === 'qris' ? qrisFeeForBase(modalBasePrice) : (payMethodVal === 'va' ? vaFeeForBase(modalBasePrice) : 0);
                const serviceFeeEl = document.getElementById('service-fee-input');
                if (serviceFeeEl) {
                    serviceFeeEl.value = qrisFeeVal;
                }

                let finalTotalVal = modalBasePrice + qrisFeeVal;

                const qrisFeeRowHtml = qrisFeeVal > 0 ? `
                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400 font-semibold">${payFeeLabel}:</span>
                        <span class="font-bold text-gray-900 dark:text-white font-mono">+ Rp${Number(qrisFeeVal).toLocaleString('id-ID')}</span>
                    </div>
                ` : '';

                const totalRowHtml = `
                    <div class="flex justify-between items-center pt-2">
                        <span class="text-gray-900 dark:text-white font-black text-sm">Total Pembayaran:</span>
                        <span class="font-black text-base text-emerald-600 dark:text-emerald-400 font-mono">Rp${Number(finalTotalVal).toLocaleString('id-ID')}</span>
                    </div>
                `;

                const priceBreakdownHtml = transferRowsHtml ? (transferRowsHtml + qrisFeeRowHtml + totalRowHtml) : `
                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400 font-semibold">Harga Produk:</span>
                        <span class="font-bold text-gray-900 dark:text-white font-mono">Rp${Number(productRawPrice).toLocaleString('id-ID')}</span>
                    </div>
                    ${qrisFeeRowHtml}
                    ${totalRowHtml}
                `;

                const payMethodDisplay = payMethodDisplayFor(payMethodVal === 'balance' ? 'Saldo Akun (Dompet Web)' : 'QRIS All Payment');

                Swal.fire({
                    title: '<span class="text-lg font-black text-gray-900 dark:text-white">Konfirmasi Data Pesanan</span>',
                    html: `
                        <div class="text-left text-xs space-y-2.5 p-4 rounded-2xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 my-2">
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Layanan:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $game->name }}</span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Email / Tujuan:</span>
                                <span class="font-mono font-bold text-gray-900 dark:text-white">${formData.get('player_id')}</span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Paket:</span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">${productName}</span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Sisa Produk:</span>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> ${productStockLabel}
                                </span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Metode Bayar:</span>
                                <span class="font-bold text-gray-900 dark:text-white">${payMethodDisplay}</span>
                            </div>
                            ${priceBreakdownHtml}
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 text-center mt-2">Pastikan email tujuan sudah benar sebelum melanjutkan pembayaran.</p>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Lanjutkan Pembayaran 👉',
                    cancelButtonText: 'Batal / Ubah',
                    confirmButtonColor: '#4f46e5',
                    cancelButtonColor: '#6b7280',
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-3xl dark:bg-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 shadow-2xl'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitBtn.innerHTML = 'Memproses Pesanan... <i class="fas fa-spinner fa-spin ml-2"></i>';
                        submitBtn.disabled = true;
                        HTMLFormElement.prototype.submit.call(form);
                    } else {
                        // KEMBALIKAN TOMBOL KE SEMULA JIKA DIBATALKAN / KLIK UBAH
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }
                });
                return;
            @endif

            const runNicknameCheck = (isRetry) => {
            const abortCtrl = new AbortController();
            const abortTimer = setTimeout(() => abortCtrl.abort(), 10000);
            fetch('{{ route("topup.check-nickname", $game->slug) }}', {
                method: 'POST',
                body: formData,
                signal: abortCtrl.signal,
                headers: { 
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(res => {
                clearTimeout(abortTimer);
                if (!res.ok) {
                    return res.text().then(text => {
                        console.error('Check-nickname HTTP error:', res.status, text);
                        throw new Error('HTTP ' + res.status);
                    });
                }
                return res.json();
            })
            .then(data => {
                // 1. JIKA ID BENAR (result: true): TAMPILKAN MODAL KONFIRMASI PESANAN DENGAN NICKNAME!
                if (data.result === true) {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;

                    const serviceFeeVal = (data.discount_info && data.discount_info.service_fee) ? data.discount_info.service_fee : 0;
                    const serviceFeeEl = document.getElementById('service-fee-input');
                    if (serviceFeeEl) {
                        serviceFeeEl.value = (payMethodVal === 'qris') ? serviceFeeVal : 0;
                    }

                    let accountRowHtml = '';
                    if (data.is_checked && data.nickname) {
                        accountRowHtml = `
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Nama Akun (IGN):</span>
                                <span class="font-black text-emerald-600 dark:text-emerald-400">${data.nickname}</span>
                            </div>
                        `;
                    }

                    let idRowsHtml = '';
                    if (formData.get('zone_id')) {
                        idRowsHtml = `
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">User ID:</span>
                                <span class="font-mono font-bold text-gray-900 dark:text-white">${formData.get('player_id')}</span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Zone ID:</span>
                                <span class="font-mono font-bold text-gray-900 dark:text-white">${formData.get('zone_id')}</span>
                            </div>
                        `;
                    } else {
                        idRowsHtml = `
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">ID / Target:</span>
                                <span class="font-mono font-bold text-gray-900 dark:text-white">${formData.get('player_id')}</span>
                            </div>
                        `;
                    }

                    const payMethodDisplay = payMethodDisplayFor(payMethodVal === 'balance' ? 'Saldo Akun (Dompet Web)' : 'QRIS All Payment');

                    let finalTotalVal = data.discount_info ? (data.discount_info.final_amount || productRawPrice) : productRawPrice;
                    const qrisFeeVal = payMethodVal === 'qris' ? Number(serviceFeeVal || 0) : (payMethodVal === 'va' ? vaFeeForBase(finalTotalVal) : 0);
                    finalTotalVal = Number(finalTotalVal) + qrisFeeVal;
                    const qrisFeeRowHtml = qrisFeeVal > 0 ? `
                        <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                            <span class="text-gray-500 dark:text-gray-400 font-semibold">${payFeeLabel}:</span>
                            <span class="font-bold text-gray-900 dark:text-white font-mono">+ Rp${Number(qrisFeeVal).toLocaleString('id-ID')}</span>
                        </div>
                    ` : '';

                    let priceBreakdownHtml = '';
                    if (data.discount_info && data.discount_info.has_discount) {
                        priceBreakdownHtml = `
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Harga Produk:</span>
                                <span class="font-bold text-gray-500 dark:text-gray-400 line-through">Rp${Number(data.discount_info.original_amount).toLocaleString('id-ID')}</span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700 text-emerald-600 dark:text-emerald-400">
                                <span class="font-bold flex items-center gap-1">🎁 ${data.discount_info.promo_title}:</span>
                                <span class="font-black font-mono">- Rp${Number(data.discount_info.discount_amount).toLocaleString('id-ID')}</span>
                            </div>
                            ${qrisFeeRowHtml}
                            <div class="flex justify-between items-center pt-2">
                                <span class="text-gray-900 dark:text-white font-black text-sm">Total Pembayaran:</span>
                                <span class="font-black text-base text-emerald-600 dark:text-emerald-400 font-mono">Rp${Number(finalTotalVal).toLocaleString('id-ID')}</span>
                            </div>
                        `;
                    } else {
                        let basePriceVal = data.discount_info ? data.discount_info.original_amount : productRawPrice;
                        priceBreakdownHtml = `
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Harga Produk:</span>
                                <span class="font-bold text-gray-900 dark:text-white font-mono">Rp${Number(basePriceVal).toLocaleString('id-ID')}</span>
                            </div>
                            ${qrisFeeRowHtml}
                            <div class="flex justify-between items-center pt-2">
                                <span class="text-gray-900 dark:text-white font-black text-sm">Total Pembayaran:</span>
                                <span class="font-black text-base text-emerald-600 dark:text-emerald-400 font-mono">Rp${Number(finalTotalVal).toLocaleString('id-ID')}</span>
                            </div>
                        `;
                    }

                    const isChatGPT = {{ (str_contains(strtolower($game->slug ?? ''), 'chatgpt') || str_contains(strtolower($game->name ?? ''), 'chatgpt')) ? 'true' : 'false' }};
                    const isQueueFromProdEl = prodEl ? (prodEl.getAttribute('data-is-queue') === '1') : false;
                    const isQueueFromAlpine = false;
                    const isQueueGame = isChatGPT || isQueueFromProdEl || isQueueFromAlpine;

                    const queueNoticeHtml = isQueueGame ? `
                        <div class="mb-3 p-3 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400 font-bold text-xs sm:text-sm text-center flex items-center justify-center gap-2">
                            <span class="text-base">⏳</span>
                            <span>Estimasi proses 1 x 24 jam</span>
                        </div>
                    ` : '';

                    Swal.fire({
                        title: '<span class="text-lg font-black text-gray-900 dark:text-white">Konfirmasi Data Pesanan</span>',
                        html: `
                            ${queueNoticeHtml}
                            <div class="text-left text-xs space-y-2.5 p-4 rounded-2xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 my-2">
                                <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                    <span class="text-gray-500 dark:text-gray-400 font-semibold">Game:</span>
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $game->name }}</span>
                                </div>
                                ${accountRowHtml}
                                ${idRowsHtml}
                                <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                    <span class="text-gray-500 dark:text-gray-400 font-semibold">Item:</span>
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">${productName}</span>
                                </div>
                                <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                    <span class="text-gray-500 dark:text-gray-400 font-semibold">Metode Bayar:</span>
                                    <span class="font-bold text-gray-900 dark:text-white">${payMethodDisplay}</span>
                                </div>
                                ${priceBreakdownHtml}
                            </div>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 text-center mt-2">Pastikan data akun dan item sudah sesuai sebelum melanjutkan pembayaran.</p>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Lanjutkan Pembayaran 👉',
                        cancelButtonText: 'Batal / Ubah',
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#6b7280',
                        reverseButtons: true,
                        customClass: {
                            popup: 'rounded-3xl dark:bg-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 shadow-2xl'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            submitBtn.innerHTML = 'Memproses Pesanan... <i class="fas fa-spinner fa-spin ml-2"></i>';
                            submitBtn.disabled = true;
                            
                            sessionStorage.removeItem('totap_product_{{ $game->slug }}');
                            sessionStorage.removeItem('totap_payment_{{ $game->slug }}');
                            sessionStorage.removeItem('totap_player_id_{{ $game->slug }}');
                            sessionStorage.removeItem('totap_zone_id_{{ $game->slug }}');
                            sessionStorage.removeItem('totap_auto_submit_{{ $game->slug }}');
                            
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    });
                } else {
                    // 2. JIKA ID SALAH (result: false): BLOKIR DAN BERITAHU
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    
                    let errorMsg = data.message || 'Player ID / Tagline tidak valid atau tidak ditemukan.';
                    
                    Swal.fire({
                        icon: 'error',
                        title: 'ID Game Tidak Ditemukan!',
                        text: errorMsg,
                        confirmButtonColor: '#4f46e5',
                        confirmButtonText: 'Periksa Kembali',
                        customClass: {
                            popup: 'rounded-3xl dark:bg-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 shadow-2xl'
                        }
                    });
                }
            })
            .catch(err => {
                clearTimeout(abortTimer);
                if (!isRetry) {
                    // Gangguan sesaat (provider lambat, jaringan putus, timeout):
                    // coba sekali lagi secara otomatis tanpa mengganggu pembeli.
                    submitBtn.innerHTML = 'Mengecek ID... <i class="fas fa-spinner fa-spin ml-2"></i>';
                    setTimeout(() => runNicknameCheck(true), 800);
                    return;
                }
                // Tetap gagal: tampilkan modal Konfirmasi Data Pesanan seperti
                // aplikasi premium, dirakit dari data halaman, agar pembeli tetap
                // dapat memeriksa produk, ID, dan total sebelum membayar. Nickname
                // tidak terverifikasi pada jalur ini; harga, promo, dan biaya tetap
                // dihitung ulang di server saat pesanan dibuat.
                const fbQrisFeeVal = payMethodVal === 'qris' ? qrisFeeForBase(productRawPrice) : (payMethodVal === 'va' ? vaFeeForBase(productRawPrice) : 0);
                const fbServiceFeeEl = document.getElementById('service-fee-input');
                if (fbServiceFeeEl) {
                    fbServiceFeeEl.value = fbQrisFeeVal;
                }
                const fbPayMethodDisplay = payMethodDisplayFor(payMethodVal === 'balance' ? 'Saldo Akun (Dompet Web)' : 'QRIS All Payment');
                let fbIdRowsHtml = '';
                if (formData.get('zone_id')) {
                    fbIdRowsHtml = `
                        <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                            <span class="text-gray-500 dark:text-gray-400 font-semibold">User ID:</span>
                            <span class="font-mono font-bold text-gray-900 dark:text-white">${formData.get('player_id')}</span>
                        </div>
                        <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                            <span class="text-gray-500 dark:text-gray-400 font-semibold">Zone ID:</span>
                            <span class="font-mono font-bold text-gray-900 dark:text-white">${formData.get('zone_id')}</span>
                        </div>
                    `;
                } else {
                    fbIdRowsHtml = `
                        <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                            <span class="text-gray-500 dark:text-gray-400 font-semibold">ID / Target:</span>
                            <span class="font-mono font-bold text-gray-900 dark:text-white">${formData.get('player_id')}</span>
                        </div>
                    `;
                }
                const fbQrisFeeRowHtml = fbQrisFeeVal > 0 ? `
                    <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400 font-semibold">${payFeeLabel}:</span>
                        <span class="font-bold text-gray-900 dark:text-white font-mono">+ Rp${Number(fbQrisFeeVal).toLocaleString('id-ID')}</span>
                    </div>
                ` : '';
                const fbTotalVal = Number(productRawPrice) + fbQrisFeeVal;

                Swal.fire({
                    title: '<span class="text-lg font-black text-gray-900 dark:text-white">Konfirmasi Data Pesanan</span>',
                    html: `
                        <div class="text-left text-xs space-y-2.5 p-4 rounded-2xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 my-2">
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Game:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $game->name }}</span>
                            </div>
                            ${fbIdRowsHtml}
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Item:</span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">${productName}</span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Metode Bayar:</span>
                                <span class="font-bold text-gray-900 dark:text-white">${fbPayMethodDisplay}</span>
                            </div>
                            <div class="flex justify-between items-center py-1.5 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400 font-semibold">Harga Produk:</span>
                                <span class="font-bold text-gray-900 dark:text-white font-mono">Rp${Number(productRawPrice).toLocaleString('id-ID')}</span>
                            </div>
                            ${fbQrisFeeRowHtml}
                            <div class="flex justify-between items-center pt-2">
                                <span class="text-gray-900 dark:text-white font-black text-sm">Total Pembayaran:</span>
                                <span class="font-black text-base text-emerald-600 dark:text-emerald-400 font-mono">Rp${Number(fbTotalVal).toLocaleString('id-ID')}</span>
                            </div>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 text-center mt-2">Pastikan data akun dan item sudah sesuai sebelum melanjutkan pembayaran.</p>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Lanjutkan Pembayaran 👉',
                    cancelButtonText: 'Batal / Ubah',
                    confirmButtonColor: '#4f46e5',
                    cancelButtonColor: '#6b7280',
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-3xl dark:bg-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 shadow-2xl'
                    }
                }).then((fbResult) => {
                    if (fbResult.isConfirmed) {
                        submitBtn.innerHTML = 'Memproses Pesanan... <i class="fas fa-spinner fa-spin ml-2"></i>';
                        submitBtn.disabled = true;
                        sessionStorage.removeItem('totap_product_{{ $game->slug }}');
                        sessionStorage.removeItem('totap_payment_{{ $game->slug }}');
                        sessionStorage.removeItem('totap_player_id_{{ $game->slug }}');
                        sessionStorage.removeItem('totap_zone_id_{{ $game->slug }}');
                        sessionStorage.removeItem('totap_auto_submit_{{ $game->slug }}');
                        HTMLFormElement.prototype.submit.call(form);
                    } else {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }
                });
            });
            };
            runNicknameCheck(false);
        });
    </script>
</x-app-layout>
