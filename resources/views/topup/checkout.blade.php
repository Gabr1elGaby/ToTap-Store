<x-app-layout>
    <div class="max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl overflow-hidden border border-gray-200 dark:border-gray-700">
            <div class="p-6 sm:p-10 border-b border-gray-200 dark:border-gray-700">
                @php
                    $isBalance = ($transaction->payment_method === 'balance');
                    $isSuccess = in_array(strtolower($transaction->status), ['paid', 'success', 'completed']);
                    $isProcessing = in_array(strtolower($transaction->status), ['processing', 'waiting']);
                    $isCancelled = in_array(strtolower($transaction->status), ['cancelled', 'dibatalkan']);
                    $isPaid = $isSuccess || $isProcessing || $isBalance;
                    $isGameOrder = ($transaction->game && !in_array($transaction->game->category, ['Aplikasi Premium', 'Voucher', 'App & Entertainment']) && !str_contains(strtolower($transaction->game->category ?? ''), 'app') && !str_contains(strtolower($transaction->game->category ?? ''), 'aplikasi'));
                    $isChatGPTOrder = ($transaction->game && (str_contains(strtolower($transaction->game->slug ?? ''), 'chatgpt') || str_contains(strtolower($transaction->game->name ?? ''), 'chatgpt')));
                    $threshold = (float) \App\Models\Setting::get('vip_balance_threshold', 0);
                    $vipBal = \Illuminate\Support\Facades\Cache::get('vip_reseller_balance') ?? (float)\App\Models\Setting::get('vip_reseller_balance', 0);
                    $isLowBalance = ($threshold > 0 && $vipBal > 0 && !empty($transaction->gameProduct) && $transaction->gameProduct->price_modal > $vipBal);
                    $isQueueOrder = ($isGameOrder && (($transaction->provider_sn === 'MENUNGGU SALDO ADMIN') || $isLowBalance)) || $isChatGPTOrder;
                @endphp

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white break-words">Detail Pembayaran & Invoice</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-300 font-medium mt-0.5">Selesaikan pembayaran untuk memproses pesanan top up game Anda.</p>
                    </div>
                    <div class="shrink-0">
                        @if($isSuccess)
                            <span id="status-badge" class="px-3.5 py-1.5 bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700 rounded-full text-xs font-bold uppercase tracking-wider inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                Sukses Terkirim
                            </span>
                        @elseif($isCancelled)
                            <span id="status-badge" class="px-3.5 py-1.5 bg-red-100 dark:bg-red-950 text-red-800 dark:text-red-300 border border-red-300 dark:border-red-700 rounded-full text-xs font-bold uppercase tracking-wider inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-red-500"></span>
                                Dibatalkan
                            </span>
                        @elseif($isProcessing || $isBalance)
                            <span id="status-badge" class="px-3.5 py-1.5 bg-blue-100 dark:bg-blue-950 text-blue-800 dark:text-blue-300 border border-blue-300 dark:border-blue-700 rounded-full text-xs font-bold uppercase tracking-wider inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                                Sedang Diproses Provider
                            </span>
                        @else
                            <span id="status-badge" class="px-3.5 py-1.5 bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-700 rounded-full text-xs font-bold uppercase tracking-wider inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                Menunggu Pembayaran
                            </span>
                        @endif
                    </div>
                </div>
                
                @if($isQueueOrder)
                    <div class="mb-6 p-4 rounded-2xl bg-amber-500/10 border-2 border-amber-500/30 flex items-center justify-center gap-2 text-center text-amber-700 dark:text-amber-300 font-bold text-sm shadow-sm">
                        <span class="text-base">⏳</span>
                        <span>Estimasi proses 1 x 24 jam</span>
                    </div>
                @endif
                
                <!-- Order Summary Card -->
                <div class="bg-gray-50 dark:bg-gray-900 rounded-2xl p-4 sm:p-6 mb-8 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-4 mb-4 pb-4 border-b border-gray-200 dark:border-gray-800">
                        @if($transaction->game && $transaction->game->thumbnail)
                        <img src="{{ $transaction->game->thumbnail }}" class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover shadow-md border border-gray-200 dark:border-gray-700 shrink-0">
                        @endif
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white truncate">{{ $transaction->game->name ?? 'Top Up Game' }}</h3>
                            <p class="text-indigo-600 dark:text-indigo-300 font-black text-xs sm:text-sm truncate">{{ $transaction->gameProduct->name ?? 'Nominal Diamond' }}</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 flex flex-col gap-1">
                            <span class="text-xs text-gray-600 dark:text-gray-300 block font-bold">Nomor Invoice</span>
                            <span class="font-mono text-indigo-600 dark:text-indigo-300 font-black text-xs sm:text-sm break-all">{{ $transaction->invoice_number ?? ('TRX-' . $transaction->id) }}</span>
                        </div>
                        <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 flex flex-col gap-1">
                            <span class="text-xs text-gray-600 dark:text-gray-300 block font-bold">{{ $transaction->game ? ($transaction->game->target_field_1 ?: 'Player ID') : 'Target ID' }}</span>
                            <span class="text-gray-900 dark:text-white font-black text-xs sm:text-sm font-mono break-all">
                                {{ $transaction->target_field_1 }}
                                @if($transaction->target_field_2)
                                <span class="text-indigo-600 dark:text-indigo-300">({{ $transaction->target_field_2 }})</span>
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
                
                {{-- Keranjang belanja: rincian tiap barang dan status
                     pengirimannya. Invoice satu produk tidak berubah. --}}
                @if(isset($cartItems) && $cartItems->isNotEmpty())
                    <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 sm:p-6 mb-8 border border-gray-200 dark:border-gray-700">
                        <h3 class="text-sm font-black text-gray-900 dark:text-white mb-4">Rincian Barang Keranjang ({{ $cartItems->count() }} barang)</h3>
                        @foreach($cartItems as $cartItem)
                            @php
                                $itemStatus = strtolower((string) $cartItem->status);
                                $itemStatusLabel = [
                                    'success' => 'Sukses Terkirim',
                                    'processing' => 'Sedang Diproses',
                                    'pending' => 'Menunggu Pembayaran',
                                    'refunded' => 'Dana Kembali ke Saldo Akun',
                                ][$itemStatus] ?? ucfirst($itemStatus);
                                $itemStatusStyle = [
                                    'success' => 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;',
                                    'processing' => 'background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;',
                                    'pending' => 'background:#fffbeb;color:#92400e;border:1px solid #fde68a;',
                                    'refunded' => 'background:#fef2f2;color:#991b1b;border:1px solid #fecaca;',
                                ][$itemStatus] ?? 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;';
                                $showItemSn = $itemStatus === 'success'
                                    && !empty($cartItem->provider_sn)
                                    && !\App\Services\VipResellerService::isPendingSn($cartItem->provider_sn);
                            @endphp
                            <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-3.5 mb-3 bg-gray-50 dark:bg-gray-900">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="font-black text-xs sm:text-sm text-gray-900 dark:text-white break-words">{{ $cartItem->product_name }}</div>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 font-mono break-all">
                                            Tujuan: {{ $cartItem->target_field_1 }}@if($cartItem->target_field_2) ({{ $cartItem->target_field_2 }})@endif
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        @if($cartItem->discount_amount > 0)
                                            <div class="text-[11px] font-bold text-gray-400 line-through">Rp{{ number_format($cartItem->price_original, 0, ',', '.') }}</div>
                                        @endif
                                        <div class="font-black text-xs sm:text-sm text-gray-900 dark:text-white font-mono">Rp{{ number_format($cartItem->price_final, 0, ',', '.') }}</div>
                                        <span style="{{ $itemStatusStyle }}display:inline-block;margin-top:4px;padding:2px 10px;border-radius:9999px;font-size:10px;font-weight:800;">{{ $itemStatusLabel }}</span>
                                    </div>
                                </div>
                                @if($showItemSn)
                                    <div class="mt-3 p-3 rounded-xl bg-white dark:bg-gray-800 border border-emerald-200 dark:border-emerald-800">
                                        <div class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 uppercase tracking-wider mb-1">Isi Pengiriman</div>
                                        <div class="text-xs font-mono font-bold text-gray-900 dark:text-white break-all" style="white-space:pre-wrap;">{{ $cartItem->provider_sn }}</div>
                                    </div>
                                @elseif($itemStatus === 'refunded')
                                    <p class="mt-2 text-[11px] font-medium text-red-500">Barang ini gagal diproses provider. Dana sebesar Rp{{ number_format($cartItem->price_final, 0, ',', '.') }} sudah otomatis kembali ke Saldo Akun Anda.</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Total Amount Banner -->
                <div class="bg-indigo-50 dark:bg-gray-900 p-4 sm:p-5 rounded-2xl border border-indigo-200 dark:border-gray-700 mb-8 space-y-2.5">
                    <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-2">
                        <div>
                            @php $snapHead = json_decode($transaction->snap_token, true) ?: []; $isVaHead = (($snapHead['method'] ?? '') === 'va'); @endphp
                            <span class="text-xs font-black text-indigo-600 dark:text-indigo-300 uppercase tracking-wider block">Metode: {{ $isBalance ? 'Saldo Akun' : ($isVaHead ? ('Transfer Bank (VA) ' . trim(str_ireplace('Virtual Account', '', (string) ($snapHead['va_bank_name'] ?? '')))) : 'QRIS All Payment') }}</span>
                            @if(!empty($transaction->transfer_nominal))
                                <div class="pt-2 border-t border-indigo-100 dark:border-gray-800 flex justify-between items-center text-xs">
                                    <span class="font-bold text-gray-600 dark:text-gray-300">Nominal Transfer</span>
                                    <span class="font-black font-mono text-gray-800 dark:text-gray-100">Rp{{ number_format($transaction->transfer_nominal, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-bold text-gray-600 dark:text-gray-300">Jasa Transfer</span>
                                    <span class="font-black font-mono text-gray-800 dark:text-gray-100">Rp{{ number_format($transaction->transfer_fee, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            @php $qrisFee = (int) ((json_decode($transaction->snap_token, true) ?: [])['qris_fee'] ?? 0); $vaFeeHead = (int) ((json_decode($transaction->snap_token, true) ?: [])['va_fee'] ?? 0); @endphp
                            @if($isVaHead && $vaFeeHead > 0)
                                <span class="text-xs text-gray-600 dark:text-gray-300 font-medium">Harga Rp{{ number_format($transaction->amount - $vaFeeHead, 0, ',', '.') }} + Biaya VA Rp{{ number_format($vaFeeHead, 0, ',', '.') }}</span>
                            @elseif($qrisFee > 0)
                                <span class="text-xs text-gray-600 dark:text-gray-300 font-medium">Harga Rp{{ number_format($transaction->amount - $qrisFee, 0, ',', '.') }} + Biaya QRIS Rp{{ number_format($qrisFee, 0, ',', '.') }}</span>
                            @else
                                <span class="text-xs text-gray-600 dark:text-gray-300 font-medium">Bebas biaya admin gateway (Rp0)</span>
                            @endif
                        </div>
                        <div class="sm:text-right">
                            @if(!empty($transaction->discount_amount) && $transaction->discount_amount > 0)
                                <div class="text-xs font-bold text-gray-400 line-through">Rp{{ number_format($transaction->original_amount ?? ($transaction->amount + $transaction->discount_amount), 0, ',', '.') }}</div>
                            @endif
                            <span class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-emerald-400 font-mono">Rp{{ number_format($transaction->amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    @if(!empty($transaction->discount_amount) && $transaction->discount_amount > 0)
                        <div class="pt-2 border-t border-indigo-100 dark:border-gray-800 flex justify-between items-center text-xs">
                            <span class="font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                🎁 {{ $transaction->promo_title ?: 'Potongan Diskon Promo' }}
                            </span>
                            <span class="font-black text-emerald-600 dark:text-emerald-400 font-mono">
                                - Rp{{ number_format($transaction->discount_amount, 0, ',', '.') }}
                            </span>
                        </div>
                    @endif
                </div>
                
                @php
                    $paymentData = json_decode($transaction->snap_token, true);
                    $adminWa = '6285198503253';
                    $waMsg = "Halo Admin ToTap Store, saya sudah transfer untuk pesanan Top Up Game:\n\n"
                           . "• Order ID: " . $transaction->id . "\n"
                           . "• Game: " . ($transaction->game->name ?? 'Game') . "\n"
                           . "• ID Akun: " . $transaction->target_field_1 . ($transaction->target_field_2 ? " (" . $transaction->target_field_2 . ")" : "") . "\n"
                           . "• Item: " . ($transaction->gameProduct->name ?? '-') . "\n"
                           . "• Total: Rp " . number_format($transaction->amount, 0, ',', '.') . "\n\n"
                           . "Mohon segera di-ACC dan diproses ya min, berikut bukti transfernya. Terima kasih!";
                    $waUrl = "https://wa.me/{$adminWa}?text=" . urlencode($waMsg);
                @endphp
                
                @php
                    $isAppService = $transaction->game && (str_contains(strtolower($transaction->game->category ?? ''), 'app') || str_contains(strtolower($transaction->game->category ?? ''), 'aplikasi') || str_contains(strtolower($transaction->game->category ?? ''), 'streaming'));
                @endphp
                <!-- 1. PAID SUCCESS / PROCESSING CARD (Shows directly if paid with balance or completed) -->
                <div id="topup-paid-card" class="{{ $isPaid ? '' : 'hidden' }} bg-white dark:bg-gray-900 rounded-3xl p-6 sm:p-8 mb-6 text-center border-2 {{ $isSuccess ? 'border-emerald-500/30 dark:border-emerald-500/20' : 'border-blue-500/30 dark:border-blue-500/20' }} shadow-lg space-y-6">
                    @if($isSuccess)
                        <div class="w-16 h-16 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-3xl mx-auto shadow-inner font-bold">
                            ✓
                        </div>

                        <div>
                            <span class="px-3 py-1 bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 font-bold rounded-full text-xs uppercase tracking-wider">
                                Transaksi Lunas & Berhasil
                            </span>
                            <h3 class="text-2xl font-black text-gray-900 dark:text-white mt-3">
                                {{ $isAppService ? 'Aplikasi Premium Berhasil Diaktifkan!' : 'Top Up Game Berhasil!' }}
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-md mx-auto">
                                @if($isAppService)
                                    Undangan / akses akun premium telah dikirimkan ke Email: <strong>{{ $transaction->target_field_1 }}</strong>.
                                @else
                                    Item top up game Anda telah berhasil masuk ke akun <strong>{{ $transaction->target_field_1 }}</strong>.
                                @endif
                            </p>
                        </div>

                        @if(!empty($transaction->provider_sn))
                            @if(\App\Services\VipResellerService::isPendingSn($transaction->provider_sn))
                                <div class="bg-blue-500/10 dark:bg-blue-950/40 border-2 border-blue-500/40 rounded-2xl p-4 sm:p-5 shadow-sm max-w-lg mx-auto flex items-center gap-3.5 text-left">
                                    <div class="w-10 h-10 rounded-xl bg-blue-500/20 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                                        <i class="fas fa-spinner fa-spin text-lg"></i>
                                    </div>
                                    <div class="space-y-0.5">
                                        <div class="font-bold text-slate-900 dark:text-white text-sm">Pesanan Sedang Diproses Provider</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">Data akun / SN resmi sedang dipersiapkan oleh server provider. Begitu selesai, informasi akan langsung muncul di sini. Silakan refresh secara berkala.</div>
                                    </div>
                                </div>
                            @else
                                @php
                                    $rawSn = trim($transaction->provider_sn);
                                    $voucherCode = \App\Helpers\InvoiceHelper::extractVoucherCode($rawSn);
                                    $hasCleanVoucher = !empty($voucherCode) && $voucherCode !== $rawSn;
                                    $isVoucherCat = ($transaction->game && in_array($transaction->game->category, ['Voucher', 'PC Game'])) 
                                        || str_contains(strtolower($transaction->game->name ?? ''), 'voucher')
                                        || str_contains(strtolower($transaction->gameProduct->name ?? ''), 'voucher');
                                    
                                    $isClaude = ($transaction->game && (str_contains(strtolower($transaction->game->slug ?? ''), 'claude') || str_contains(strtolower($transaction->game->name ?? ''), 'claude')))
                                        || str_contains(strtolower($transaction->gameProduct->name ?? ''), 'claude')
                                        || str_contains($rawSn, 'ANTHROPIC_');

                                    if ($isClaude) {
                                        $claudeKey = '';
                                        if (preg_match('/ANTHROPIC_AUTH_TOKEN\s*=\s*["\']?([^"\'\r\n\s]+)/i', $rawSn, $mToken)) {
                                            $claudeKey = trim($mToken[1]);
                                        } elseif (preg_match('/(sk-[a-zA-Z0-9_-]{20,})/i', $rawSn, $mToken)) {
                                            $claudeKey = trim($mToken[1]);
                                        } else {
                                            $claudeKey = trim($rawSn);
                                        }

                                        $claudeScript = "\$env:ANTHROPIC_BASE_URL=\"https://api.mwapi.dev\"\n\$env:ANTHROPIC_AUTH_TOKEN=\"{$claudeKey}\"\n\$env:CLAUDE_CODE_DISABLE_NONESSENTIAL_TRAFFIC=1";
                                        $copyText = $claudeScript;
                                    } else {
                                        $copyText = ($hasCleanVoucher || $isVoucherCat) && !empty($voucherCode) ? $voucherCode : $rawSn;
                                    }

                                    $detectedLink = null;
                                    if (preg_match('/(?:https?:\/\/|bit\.ly\/|tinyurl\.com\/)[^\s|]+/i', $rawSn, $mUrl)) {
                                        $detectedLink = $mUrl[0];
                                        if (!str_starts_with($detectedLink, 'http')) {
                                            $detectedLink = 'https://' . $detectedLink;
                                        }
                                    }
                                @endphp
                                <!-- Kotak Informasi Akun & Voucher Resmi dari Provider -->
                                <div class="bg-amber-500/10 dark:bg-amber-950/40 border-2 border-amber-500 p-5 sm:p-6 rounded-2xl text-left space-y-4 max-w-lg mx-auto shadow-lg">
                                    <div class="flex items-center justify-between border-b border-amber-500/30 pb-3">
                                        <div class="flex items-center gap-2 font-black text-amber-950 dark:text-amber-300 text-sm sm:text-base">
                                            <i class="fas {{ $isClaude ? 'fa-terminal' : (($hasCleanVoucher || $isVoucherCat) ? 'fa-ticket-alt' : 'fa-key') }} text-amber-500 text-base"></i> 
                                            {{ $isClaude ? 'Akses Claude AI API (PowerShell CLI)' : (($hasCleanVoucher || $isVoucherCat) ? 'Detail Voucher / Serial Number' : 'Detail Akun / Akses Langganan') }}
                                        </div>
                                        <span class="text-xs font-black bg-amber-500 text-white dark:text-slate-900 px-3 py-1 rounded-full uppercase tracking-wider shadow-sm">
                                            Aktif & Resmi
                                        </span>
                                    </div>

                                    <div class="space-y-3">
                                        @if($isClaude)
                                            <!-- Claude Code 3-Lines Script Card -->
                                            <div class="space-y-3">
                                                <div class="p-4 bg-slate-950 rounded-xl border-2 border-indigo-500 shadow-inner space-y-2 overflow-hidden">
                                                    <div class="flex items-center justify-between text-xs font-bold text-indigo-400">
                                                        <span><i class="fas fa-terminal mr-1.5"></i> Perintah PowerShell (3 Baris):</span>
                                                        <span class="text-[10px] bg-indigo-500/20 text-indigo-300 px-2 py-0.5 rounded font-mono">Siap Pakai</span>
                                                    </div>
                                                    <div class="p-3 bg-slate-900 rounded-lg border border-slate-800 overflow-x-auto max-w-full">
                                                        <pre class="font-mono text-xs sm:text-sm font-semibold text-emerald-400 select-all leading-relaxed whitespace-pre-wrap break-all" style="word-break: break-all; overflow-wrap: anywhere; white-space: pre-wrap; margin: 0;">{{ $claudeScript }}</pre>
                                                    </div>
                                                </div>

                                                <button type="button" onclick="navigator.clipboard.writeText('{{ addslashes($copyText) }}'); alert('3 Baris Perintah PowerShell berhasil disalin! Silakan paste di Windows PowerShell dan tekan Enter.');" class="w-full px-4 py-3 text-xs sm:text-sm font-black text-white bg-indigo-600 hover:bg-indigo-700 active:scale-95 rounded-xl shadow-md transition cursor-pointer flex items-center justify-center gap-2">
                                                    <i class="fas fa-copy text-sm"></i> Salin 3 Baris Perintah PowerShell
                                                </button>

                                                <!-- Tutorial Penggunaan untuk Customer -->
                                                <div class="p-4 bg-slate-900/90 rounded-xl border border-indigo-500/30 text-left text-xs space-y-2.5">
                                                    <div class="font-bold text-white flex items-center gap-2 text-xs sm:text-sm text-indigo-300">
                                                        <i class="fas fa-book-open"></i> Panduan Penggunaan Claude Code (Customer):
                                                    </div>
                                                    <ol class="list-decimal list-inside space-y-2 text-slate-300 leading-relaxed">
                                                        <li>Buka aplikasi <strong>Windows PowerShell</strong> di laptop/PC Anda (Klik tombol <em>Start Windows</em> &gt; ketik <strong>PowerShell</strong>).</li>
                                                        <li>Klik tombol biru <strong>"Salin 3 Baris Perintah PowerShell"</strong> di atas.</li>
                                                        <li><strong>Paste</strong> di jendela PowerShell (klik kanan atau tekan <code>Ctrl + V</code>), lalu tekan <strong>Enter</strong> di keyboard.</li>
                                                        <li>Ketik perintah <code class="bg-indigo-950 text-indigo-300 px-1.5 py-0.5 rounded font-mono font-bold">claude</code> lalu tekan <strong>Enter</strong>. Selesai! Claude langsung aktif dan siap koding otomatis.</li>
                                                    </ol>
                                                    <div class="text-[11px] text-slate-400 pt-2 border-t border-slate-800 leading-relaxed">
                                                        💡 <em>Catatan: Jika laptop belum pernah memasang Claude Code, jalankan perintah instalasi 1 kali ini di PowerShell:</em><br>
                                                        <code class="text-amber-400 font-mono select-all">npm install -g @anthropic-ai/claude-code</code>
                                                    </div>
                                                </div>
                                            </div>
                                        @elseif(($hasCleanVoucher || $isVoucherCat) && !empty($voucherCode))
                                            <!-- Voucher Code Highlight Card -->
                                            <div class="p-4 bg-slate-900 dark:bg-slate-950 rounded-xl border-2 border-amber-500 text-center shadow-inner space-y-1">
                                                <div class="text-[11px] font-black uppercase tracking-wider text-amber-400">
                                                    🎟️ Kode Voucher / Serial Number Resmi
                                                </div>
                                                <div class="font-mono text-base sm:text-xl font-black text-white select-all break-all tracking-wider py-1">
                                                    {{ $voucherCode }}
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                                <button type="button" onclick="navigator.clipboard.writeText('{{ addslashes($copyText) }}'); alert('Kode voucher berhasil disalin!');" class="flex-1 px-4 py-2.5 text-xs font-black text-white bg-amber-600 hover:bg-amber-700 active:scale-95 rounded-xl shadow-md transition whitespace-nowrap cursor-pointer flex items-center justify-center gap-2">
                                                    <i class="fas fa-copy text-sm"></i> Salin Kode Voucher
                                                </button>

                                                @if($detectedLink)
                                                <a href="{{ $detectedLink }}" target="_blank" class="px-4 py-2.5 text-xs font-black text-white bg-blue-600 hover:bg-blue-700 active:scale-95 rounded-xl shadow-md transition whitespace-nowrap cursor-pointer flex items-center gap-1.5 shrink-0">
                                                    <i class="fas fa-external-link-alt"></i> Buka Link Panduan
                                                </a>
                                                @endif
                                            </div>
                                        @else
                                            <div class="p-4 bg-slate-900 dark:bg-slate-950 rounded-xl border-2 border-amber-500/40 font-mono text-xs sm:text-sm font-bold text-amber-300 select-all shadow-inner leading-relaxed break-words whitespace-pre-wrap">
                                                {{ $rawSn }}
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                                <button type="button" onclick="navigator.clipboard.writeText('{{ addslashes($copyText) }}'); alert('Semua data akun berhasil disalin ke clipboard!');" class="flex-1 px-4 py-2.5 text-xs font-black text-white bg-amber-600 hover:bg-amber-700 active:scale-95 rounded-xl shadow-md transition whitespace-nowrap cursor-pointer flex items-center justify-center gap-2">
                                                    <i class="fas fa-copy text-sm"></i> Salin Semua Data Akun
                                                </button>

                                                @if($detectedLink)
                                                <a href="{{ $detectedLink }}" target="_blank" class="px-4 py-2.5 text-xs font-black text-white bg-blue-600 hover:bg-blue-700 active:scale-95 rounded-xl shadow-md transition whitespace-nowrap cursor-pointer flex items-center gap-1.5 shrink-0">
                                                    <i class="fas fa-external-link-alt"></i> Buka Link Panduan
                                                </a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="text-xs font-medium text-slate-800 dark:text-slate-200 space-y-1.5 pt-2.5 border-t border-amber-500/30">
                                        <p class="flex items-center gap-2">
                                            <i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400"></i>
                                            <span>{{ ($hasCleanVoucher || $isVoucherCat) ? 'Gunakan kode voucher di atas untuk melakukan redeem pada game/aplikasi Anda.' : 'Gunakan data di atas untuk login / aktivasi layanan aplikasi Anda.' }}</span>
                                        </p>
                                    </div>
                                </div>
                            @endif
                        @elseif($isAppService)
                        <!-- Kotak Informasi Email & Undangan Aplikasi Premium -->
                        <div class="bg-amber-500/10 dark:bg-amber-950/40 border-2 border-amber-500/60 p-5 rounded-2xl text-left space-y-2.5 max-w-lg mx-auto shadow-md">
                            <div class="flex items-center gap-2 font-black text-amber-950 dark:text-amber-300 text-sm">
                                <i class="fas fa-envelope-open-text text-base text-amber-500"></i> Pengiriman Undangan / Akun ke Email
                            </div>
                            <p class="text-xs text-slate-800 dark:text-slate-200 leading-relaxed font-medium">
                                Akses / link invite untuk <strong>{{ $transaction->gameProduct->name ?? 'Aplikasi Premium' }}</strong> dikirim ke: <br>
                                <span class="inline-block mt-1 font-mono font-bold text-amber-900 dark:text-amber-200 bg-amber-200/60 dark:bg-amber-900/60 px-3 py-1 rounded-lg border border-amber-400 dark:border-amber-700">📧 {{ $transaction->target_field_1 }}</span>
                            </p>
                            <div class="text-xs text-slate-700 dark:text-slate-300 space-y-1.5 pt-2.5 border-t border-amber-500/30">
                                <p class="flex items-center gap-1.5"><i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400"></i> Buka email Anda (Inbox Gmail, Outlook, atau Yahoo).</p>
                                <p class="flex items-center gap-1.5"><i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400"></i> Buka pesan undangan masuk dari provider dan klik <strong>Terima Undangan (Accept)</strong>.</p>
                                <p class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 pt-0.5 text-[11px]">💡 <em>Jika belum masuk, periksa juga folder <strong>Spam / Promosi / Update</strong> email Anda.</em></p>
                            </div>
                        </div>
                        @endif
                    @else
                        <div class="w-16 h-16 rounded-full bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center text-3xl mx-auto shadow-inner font-bold animate-pulse">
                            <i class="fas fa-spinner fa-spin text-2xl"></i>
                        </div>

                        <div>
                            <span class="px-3 py-1 bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 font-bold rounded-full text-xs uppercase tracking-wider">
                                Pembayaran Lunas via {{ $isBalance ? 'Saldo Akun' : ((($paymentData['method'] ?? '') === 'va') ? 'Transfer Bank (VA)' : 'QRIS') }}
                            </span>
                            <h3 class="text-2xl font-black text-gray-900 dark:text-white mt-3">Pesanan Sedang Diproses!</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-md mx-auto">
                                Pembayaran sebesar <strong>Rp{{ number_format($transaction->amount, 0, ',', '.') }}</strong> telah diterima. Pesanan Anda saat ini sedang dalam antrean pengiriman server provider ke email/akun Anda.
                            </p>
                        </div>
                    @endif

                    <!-- Top Up Rating & Kritik/Saran Form -->
                    <div class="bg-slate-50 dark:bg-gray-800/80 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-gray-700 text-left space-y-4 max-w-lg mx-auto shadow-sm">
                        <div class="text-center">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Kepuasan Pelanggan</span>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white mt-0.5">Beri Rating & Masukan untuk Super Admin</h4>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Kritik & saran hanya dapat dibaca secara privat oleh Super Admin untuk terus meningkatkan kecepatan & kualitas layanan.</p>
                        </div>

                        <form id="topupInlineReviewForm" onsubmit="submitTopupInlineReview(event)" class="space-y-3">
                            <input type="hidden" name="order_id" value="{{ $transaction->invoice_number ?? ('TRX-' . $transaction->id) }}">
                            <input type="hidden" name="order_type" value="topup">
                            <input type="hidden" name="customer_name" value="{{ $transaction->target_field_1 ?? 'Gamer ToTap' }}">
                            <input type="hidden" name="customer_contact" value="{{ $transaction->target_field_1 ?? '' }}">
                            <input type="hidden" name="product_name" value="{{ $transaction->game ? $transaction->game->name : 'Top Up' }} ({{ $transaction->gameProduct ? $transaction->gameProduct->name : 'Diamond' }})">
                            <input type="hidden" id="topup-inline-selected-rating" name="rating" value="5">

                            <!-- Star Picker -->
                            <div class="flex flex-col items-center justify-center gap-1">
                                <div class="flex items-center gap-2 text-3xl cursor-pointer" id="topup-inline-star-container">
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setTopupInlineRating(1)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setTopupInlineRating(2)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setTopupInlineRating(3)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setTopupInlineRating(4)">★</span>
                                    <span class="star text-amber-400 transition transform hover:scale-125 select-none" onclick="setTopupInlineRating(5)">★</span>
                                </div>
                                <span id="topup-inline-rating-label" class="text-xs font-bold text-amber-500 mt-1">5/5 - Sangat Cepat & Puas! ⭐</span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kritik & Saran Khusus Super Admin:</label>
                                <textarea name="review_text" rows="2" placeholder="Tuliskan pengalaman top up, kritik, atau saran game baru..." class="w-full text-xs p-3 rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 resize-none focus:ring-indigo-500"></textarea>
                            </div>

                            <button type="submit" id="topup-inline-review-btn" class="w-full py-3 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 text-white font-bold rounded-xl text-xs shadow-md transition cursor-pointer">
                                Kirim Rating & Masukan ⭐
                            </button>
                        </form>

                        <div id="topup-inline-review-success" class="hidden text-center py-3 space-y-1">
                            <div class="w-7 h-7 bg-emerald-100 dark:bg-emerald-950 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-sm font-bold">
                                ✓
                            </div>
                            <h5 class="text-xs font-bold text-gray-900 dark:text-white">Terima Kasih Atas Ulasan Anda!</h5>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">Rating & saran Anda telah berhasil diteruskan ke Super Admin.</p>
                        </div>
                    </div>

                    <!-- Navigation Links -->
                    <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
                        <a href="{{ route('transactions.invoice', $transaction->id) }}" class="w-full sm:w-auto px-5 py-2.5 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 text-xs font-bold rounded-xl transition inline-flex items-center justify-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Lihat Invoice Resmi</span>
                        </a>
                        <a href="/" class="w-full sm:w-auto px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition inline-flex items-center justify-center gap-1.5">
                            <span>Kembali ke Beranda</span>
                        </a>
                    </div>
                </div>

                @if($isCancelled)
                <div class="bg-red-50 dark:bg-red-950/40 rounded-3xl p-6 sm:p-8 mb-6 text-center border-2 border-red-200 dark:border-red-800 shadow-lg">
                    <div class="text-4xl mb-3">🚫</div>
                    <h3 class="text-lg font-black text-red-700 dark:text-red-300 mb-2">Pesanan Dibatalkan</h3>
                    <p class="text-sm text-red-600 dark:text-red-400 font-medium mb-5">Invoice ini sudah ditutup dan tidak dapat dibayar lagi. Silakan buat pesanan baru bila masih ingin melanjutkan.</p>
                    <a href="{{ route('topup.index') }}" class="inline-block font-bold py-3 px-6 rounded-2xl bg-red-600 text-white shadow hover:bg-red-700 transition-all text-sm">Buat Pesanan Baru</a>
                </div>
                @endif

                <!-- 2. PENDING QRIS & PAYMENT CARD (Hidden if already paid or paid with balance) -->
                <div id="topup-pending-card" class="{{ ($isPaid || $isCancelled) ? 'hidden' : '' }} bg-gray-50 dark:bg-gray-900 rounded-3xl p-6 sm:p-8 mb-6 text-center border-2 border-gray-200 dark:border-gray-700 shadow-lg">
                    @if(($paymentData['method'] ?? 'qris') === 'va')
                    <!-- Virtual Account Panel -->
                    @php
                        $vaCode = $paymentData['va_code'] ?? null;
                        $vaBankName = trim(str_ireplace('Virtual Account', '', (string) ($paymentData['va_bank_name'] ?? ''))) ?: 'Bank';
                        $vaExpiresAtMs = null;
                        if (!empty($paymentData['expires_at'])) {
                            $vaExpiresAtMs = strtotime($paymentData['expires_at']) * 1000;
                        } elseif ($transaction->created_at) {
                            $vaExpiresAtMs = ($transaction->created_at->timestamp + 86400) * 1000;
                        }
                        $vaSteps = [];
                        $vaInstr = $paymentData['va_instructions'] ?? null;
                        if (is_string($vaInstr) && trim($vaInstr) !== '') {
                            $vaSteps = [$vaInstr];
                        } elseif (is_array($vaInstr)) {
                            array_walk_recursive($vaInstr, function ($v) use (&$vaSteps) {
                                if (is_string($v) && trim($v) !== '') {
                                    $vaSteps[] = $v;
                                }
                            });
                            $vaSteps = array_slice(array_unique($vaSteps), 0, 12);
                        }
                    @endphp
                    <div class="flex items-center justify-center gap-2 mb-3">
                        <span class="px-3.5 py-1.5 bg-indigo-100 dark:bg-indigo-950 text-indigo-800 dark:text-indigo-300 border border-indigo-300 dark:border-indigo-700 rounded-full text-xs font-black uppercase tracking-wider">Virtual Account {{ $vaBankName }}</span>
                    </div>
                    <p class="text-xs font-semibold text-gray-600 dark:text-gray-300 mb-6">
                        Transfer dari aplikasi bank {{ $vaBankName }} Anda ke nomor Virtual Account khusus pesanan ini. <br>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 font-bold rounded-full mt-2 text-xs border border-emerald-300 dark:border-emerald-700">
                            Nominal Transfer: Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                        </span>
                    </p>

                    <div class="max-w-md mx-auto p-5 bg-white dark:bg-gray-800 rounded-2xl shadow-md border-2 border-indigo-200 dark:border-indigo-800 mb-4">
                        <span class="text-[11px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-wider block mb-1">Nomor Virtual Account {{ $vaBankName }}</span>
                        @if($vaCode)
                        <div class="font-mono text-2xl sm:text-3xl font-black text-gray-900 dark:text-white select-all tracking-wider break-all">{{ $vaCode }}</div>
                        <button type="button" onclick="navigator.clipboard.writeText('{{ $vaCode }}'); alert('Nomor Virtual Account berhasil disalin!');" style="background-color:#4f46e5;color:#ffffff;" class="mt-3 px-4 py-2.5 text-xs font-black active:scale-95 rounded-xl shadow-md transition cursor-pointer inline-flex items-center justify-center gap-2">
                            <i class="fas fa-copy text-sm"></i> Salin Nomor VA
                        </button>
                        @else
                        <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
                            Nomor Virtual Account tidak tersedia untuk transaksi ini. Silakan buat pesanan baru atau hubungi Admin ToTap Store.
                        </div>
                        @endif
                    </div>

                    @if($vaExpiresAtMs)
                    <div id="va-countdown-wrap" class="mb-5 text-sm font-bold text-gray-700 dark:text-gray-200">
                        Selesaikan pembayaran dalam <span id="va-countdown" class="text-red-600 dark:text-red-400 font-black">--:--</span>
                    </div>
                    <script>
                        (function () {
                            const el = document.getElementById('va-countdown');
                            if (!el) return;
                            const target = {{ $vaExpiresAtMs }};
                            const tick = () => {
                                const diff = Math.floor((target - Date.now()) / 1000);
                                if (diff <= 0) {
                                    el.textContent = '00:00';
                                    const wrap = document.getElementById('va-countdown-wrap');
                                    if (wrap) wrap.innerHTML = '<span class="text-red-600 dark:text-red-400 font-black">Nomor VA telah kedaluwarsa. Silakan buat pesanan baru.</span>';
                                    return;
                                }
                                const h = Math.floor(diff / 3600);
                                const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                                const sec = String(diff % 60).padStart(2, '0');
                                el.textContent = h > 0 ? (String(h).padStart(2, '0') + ':' + m + ':' + sec) : (m + ':' + sec);
                                setTimeout(tick, 1000);
                            };
                            tick();
                        })();
                    </script>
                    @endif

                    @if(!empty($vaSteps))
                    <div class="max-w-md mx-auto text-left bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl p-4 mb-6">
                        <div class="text-xs font-black text-gray-800 dark:text-gray-100 mb-2">Cara Membayar</div>
                        <ol class="list-decimal list-inside space-y-1 text-xs text-gray-600 dark:text-gray-300 font-medium">
                            @foreach($vaSteps as $step)
                            <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    </div>
                    @else
                    <p class="text-[11px] text-gray-400 dark:text-gray-500 max-w-md mx-auto mb-6">Buka aplikasi bank {{ $vaBankName }}, pilih menu Transfer / Bayar, lalu pilih Virtual Account dan masukkan nomor di atas beserta nominal persis seperti tertera. Pengiriman produk digital instan setelah pembayaran terverifikasi.</p>
                    @endif
                    @else
                    <!-- QRIS Header -->
                    <div class="flex items-center justify-center gap-2 mb-3">
                        <div class="bg-white p-2 rounded-xl shadow-sm border border-gray-200 inline-block">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_QRIS.svg" alt="QRIS" class="h-7 object-contain">
                        </div>
                    </div>
                    <p class="text-xs font-semibold text-gray-600 dark:text-gray-300 mb-6">
                        Scan QRIS di bawah menggunakan M-Banking atau E-Wallet apa pun. <br>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 font-bold rounded-full mt-2 text-xs border border-emerald-300 dark:border-emerald-700">
                            ⚡ Nominal Terisi Otomatis: Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                        </span>
                    </p>
                    
                    <!-- QR Box -->
                    <div class="inline-block p-4 bg-white rounded-2xl shadow-md border-2 border-gray-200 dark:border-gray-600 mb-4">
                        @php
                            // QRIS hanya dari Fintar. Tanpa qr_string Fintar,
                            // jangan tampilkan QRIS lain: tampilkan pesan error.
                            $qrString = $paymentData['qr_string'] ?? null;
                            $qrSrc = !empty($qrString)
                                ? 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qrString)
                                : null;
                            $qrExpiresAtMs = null;
                            if (!empty($paymentData['expires_at'])) {
                                $qrExpiresAtMs = strtotime($paymentData['expires_at']) * 1000;
                            } elseif ($transaction->created_at) {
                                // Hanya untuk transaksi lama tanpa expires_at tersimpan:
                                // QR pada masa itu berlaku 60 menit sejak dibuat
                                $qrExpiresAtMs = ($transaction->created_at->timestamp + 3600) * 1000;
                            }
                        @endphp
                        @if($qrSrc)
                        <img id="qr-image" src="{{ $qrSrc }}" alt="QRIS Dinamis ToTap Store" class="w-56 h-56 mx-auto rounded-lg">
                        @elseif(!empty($paymentData['checkout_url']))
                        {{-- Fintar tidak menerbitkan qr_string untuk transaksi ini,
                             tetapi memberi halaman pembayaran resmi. Pembeli membayar
                             QRIS di sana; konfirmasi tetap otomatis lewat webhook. --}}
                        <div class="w-64 mx-auto p-4">
                            <p class="text-xs font-bold text-gray-600 mb-3">Kode QR ditampilkan di halaman pembayaran resmi Fintar. Klik tombol di bawah, lalu pindai QRIS di sana dengan nominal yang sudah terisi otomatis.</p>
                            <a href="{{ $paymentData['checkout_url'] }}" target="_blank" rel="noopener" style="background-color:#4f46e5;color:#ffffff;" class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-black rounded-xl shadow-md transition active:scale-95">
                                Bayar Sekarang
                            </a>
                        </div>
                        @else
                        <div class="w-56 mx-auto p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
                            QRIS pembayaran tidak tersedia untuk transaksi ini. Silakan buat pesanan baru atau hubungi Admin ToTap Store. Jangan membayar ke QRIS lain.
                        </div>
                        @endif
                        <div class="mt-3 text-center space-y-0.5">
                            <span class="text-xs font-black text-gray-900 block">TOTAP STORE</span>
                            <span class="text-[11px] font-mono text-gray-600 block">QRIS Dinamis Otomatis</span>
                        </div>
                    </div>

                    @if($qrExpiresAtMs)
                    <div id="qr-countdown-wrap" class="mb-5 text-sm font-bold text-gray-700 dark:text-gray-200">
                        ⏱️ Selesaikan pembayaran dalam <span id="qr-countdown" class="text-red-600 dark:text-red-400 font-black">--:--</span>
                    </div>
                    @endif

                    <!-- Supported E-Wallets -->
                    <div class="flex flex-wrap items-center justify-center gap-2 mb-6">
                        <span class="px-2.5 py-1 bg-gray-200 dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-lg">GoPay</span>
                        <span class="px-2.5 py-1 bg-gray-200 dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-lg">OVO</span>
                        <span class="px-2.5 py-1 bg-gray-200 dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-lg">DANA</span>
                        <span class="px-2.5 py-1 bg-gray-200 dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-lg">ShopeePay</span>
                        <span class="px-2.5 py-1 bg-gray-200 dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-lg">BCA Mobile</span>
                        <span class="px-2.5 py-1 bg-gray-200 dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-lg">Livin'</span>
                        <span class="px-2.5 py-1 bg-gray-200 dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-lg">BRImo</span>
                    </div>

                    @endif

                    <!-- Action Buttons -->
                    <div class="space-y-3 max-w-md mx-auto">
                        <!-- WhatsApp Direct Button -->
                        <a href="{{ $waUrl }}" target="_blank" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff !important;" class="w-full font-bold py-4 px-5 rounded-2xl shadow-xl shadow-emerald-600/30 hover:opacity-95 transition-all transform hover:-translate-y-0.5 flex items-center justify-center gap-3 text-sm sm:text-base cursor-pointer">
                            <svg class="w-6 h-6 fill-current text-white flex-shrink-0" viewBox="0 0 24 24">
                                <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.669-.699c.969.53 1.771.815 2.791.815 3.181 0 5.767-2.586 5.768-5.766 0-3.18-2.586-5.768-5.768-5.768zm3.393 8.307c-.149.421-.849.771-1.189.815-.34.043-.77.065-2.221-.525-1.745-.71-2.87-2.478-2.958-2.593-.088-.115-.711-.944-.711-1.802 0-.858.451-1.282.611-1.455.16-.173.349-.216.465-.216.116 0 .233.001.334.007.108.005.249-.041.389.296.149.36.508 1.238.552 1.328.044.09.073.195.015.311-.058.116-.088.188-.175.289-.088.101-.184.225-.264.303-.088.086-.179.179-.077.354.102.175.451.744.969 1.205.666.594 1.228.777 1.403.864.175.086.277.073.379-.044.102-.116.437-.508.553-.682.116-.175.233-.146.393-.088.16.058 1.018.48 1.193.567.175.088.291.131.334.204.044.073.044.423-.105.844z"/>
                            </svg>
                            <span class="font-black text-white tracking-wide">Konfirmasi / Kirim Bukti ke WhatsApp</span>
                        </a>

                        <!-- Verify / I Have Paid Button -->
                        <button id="verify-button" onclick="checkStatusManual()" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff !important;" class="w-full font-bold py-3.5 px-5 rounded-2xl shadow-xl shadow-indigo-600/30 hover:opacity-95 transition-all transform hover:-translate-y-0.5 flex justify-center items-center gap-2.5 text-sm sm:text-base cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span class="font-extrabold text-white">Saya Sudah Bayar (Cek Status)</span>
                        </button>
                    </div>

                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-4 max-w-md mx-auto">
                        <button type="button" onclick="cancelOrder()" class="w-full font-bold py-3 px-5 rounded-2xl border-2 border-red-300 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950 transition-all flex justify-center items-center gap-2 text-sm cursor-pointer">
                            Batalkan Pesanan
                        </button>

                        💡 <em>Halaman ini otomatis mengecek status setiap 3 detik. Begitu pesanan Anda di-ACC oleh Admin, proses top up langsung selesai secara otomatis!</em>
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Rating & Feedback Modal for Topup --}}
    <div id="ratingModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-3xl p-6 sm:p-8 max-w-md w-full text-center space-y-5 shadow-2xl border border-gray-100 dark:border-gray-700 animate-in fade-in zoom-in duration-200">
            <div class="w-16 h-16 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-500 flex items-center justify-center text-3xl mx-auto shadow-inner">
                <i class="fas fa-check text-2xl"></i>
            </div>
            <div>
                <h3 class="text-xl font-black text-gray-900 dark:text-white">Rating Berhasil Dikirim!</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Terima kasih atas ulasan dan masukan berharga Anda untuk ToTap Store.</p>
            </div>
            <button onclick="document.getElementById('ratingModal').classList.add('hidden')" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let isAlreadyPaid = {{ $isPaid ? 'true' : 'false' }};
        let pollInterval = null;
        const qrExpiresAt = {{ isset($qrExpiresAtMs) && $qrExpiresAtMs ? $qrExpiresAtMs : 'null' }};

        // Hitung mundur masa berlaku QR
        (function () {
            const el = document.getElementById('qr-countdown');
            if (!el || !qrExpiresAt || isAlreadyPaid) return;
            const tick = () => {
                const diff = Math.floor((qrExpiresAt - Date.now()) / 1000);
                if (diff <= 0) {
                    el.textContent = '00:00';
                    const wrap = document.getElementById('qr-countdown-wrap');
                    if (wrap) wrap.innerHTML = '<span class="text-red-600 dark:text-red-400 font-black">⏱️ QR telah kedaluwarsa. Silakan buat pesanan baru.</span>';
                    const img = document.getElementById('qr-image');
                    if (img) { img.style.filter = 'grayscale(100%)'; img.style.opacity = '0.35'; }
                    if (pollInterval) clearInterval(pollInterval);
                    return;
                }
                const h = Math.floor(diff / 3600);
                const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                const sec = String(diff % 60).padStart(2, '0');
                el.textContent = h > 0 ? (String(h).padStart(2, '0') + ':' + m + ':' + sec) : (m + ':' + sec);
                setTimeout(tick, 1000);
            };
            tick();
        })();

        function cancelOrder() {
            Swal.fire({
                icon: 'warning',
                title: 'Batalkan pesanan ini?',
                text: 'Invoice akan ditutup dan tidak dapat dibayar lagi.',
                showCancelButton: true,
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Kembali',
                confirmButtonColor: '#dc2626'
            }).then((result) => {
                if (!result.isConfirmed) return;
                fetch('{{ route("topup.checkout.cancel", $transaction->id) }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Tidak Dapat Dibatalkan', text: data.message || 'Pesanan tidak dapat dibatalkan.', confirmButtonColor: '#4f46e5' });
                    }
                })
                .catch(() => {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan jaringan. Coba lagi.', confirmButtonColor: '#4f46e5' });
                });
            });
        }

        function checkStatusManual() {
            const btn = document.getElementById('verify-button');
            if (btn) {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Memeriksa Status...';
                btn.disabled = true;
            }

            fetch('{{ route("topup.checkout.verify", $transaction->id) }}', {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'cancelled') {
                    window.location.reload();
                    return;
                }
                if (data.success) {
                    onPaymentSuccess();
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Belum Terkonfirmasi',
                        text: data.message || 'Pembayaran belum terdeteksi. Jika sudah transfer via QRIS, silakan kirim bukti ke WhatsApp Admin untuk proses kilat.',
                        confirmButtonColor: '#4f46e5'
                    });
                }
            })
            .catch(() => {})
            .finally(() => {
                if (btn) {
                    btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg><span class="font-extrabold text-white">Saya Sudah Bayar (Cek Status)</span>';
                    btn.disabled = false;
                }
            });
        }

        function onPaymentSuccess() {
            isAlreadyPaid = true;
            if (pollInterval) clearInterval(pollInterval);
            window.location.reload();
        }

        if (!isAlreadyPaid) {
            pollInterval = setInterval(() => {
                fetch('{{ route("topup.checkout.verify", $transaction->id) }}', {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'cancelled') {
                        if (pollInterval) clearInterval(pollInterval);
                        window.location.reload();
                        return;
                    }
                    if (data.success) {
                        onPaymentSuccess();
                    }
                })
                .catch(() => {});
            }, 3000);
        }

        function setTopupInlineRating(val) {
            document.getElementById('topup-inline-selected-rating').value = val;
            const stars = document.querySelectorAll('#topup-inline-star-container .star');
            const labels = {
                1: '1/5 - Sangat Kurang 😞',
                2: '2/5 - Kurang Memuaskan 😐',
                3: '3/5 - Cukup Bagus 🙂',
                4: '4/5 - Bagus & Cepat 😊',
                5: '5/5 - Sangat Cepat & Puas! ⭐'
            };
            stars.forEach((s, idx) => {
                s.className = (idx < val) ? 'star text-amber-400 transition transform hover:scale-125 select-none' : 'star text-gray-300 dark:text-gray-600 transition transform hover:scale-125 select-none';
            });
            document.getElementById('topup-inline-rating-label').innerText = labels[val] || '';
        }

        function submitTopupInlineReview(e) {
            e.preventDefault();
            const btn = document.getElementById('topup-inline-review-btn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengirim Ulasan...';
            btn.disabled = true;

            const formData = new FormData(document.getElementById('topupInlineReviewForm'));
            fetch('{{ route("reviews.store") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                document.getElementById('topupInlineReviewForm').classList.add('hidden');
                document.getElementById('topup-inline-review-success').classList.remove('hidden');
            })
            .catch(() => {
                document.getElementById('topupInlineReviewForm').classList.add('hidden');
                document.getElementById('topup-inline-review-success').classList.remove('hidden');
            });
        }
    </script>
</x-app-layout>
