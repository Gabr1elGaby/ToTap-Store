<x-app-layout>
    <div class="max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h2 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white">Keranjang Belanja</h2>
            <p class="text-xs text-gray-600 dark:text-gray-300 font-medium mt-0.5">Beberapa produk berbeda bisa dibayar sekali jalan. Biaya QRIS atau Virtual Account hanya dikenakan sekali untuk semuanya.</p>
        </div>

        @if(session('error'))
            <div class="bg-red-500/10 border border-red-500 text-red-600 dark:text-red-300 p-4 rounded-xl mb-6 shadow-md flex items-center gap-3">
                <strong class="font-bold">Gagal: </strong> {{ session('error') }}
            </div>
        @endif
        @if(session('success'))
            <div class="bg-green-500/10 border border-green-500 text-green-600 dark:text-green-300 p-4 rounded-xl mb-6 shadow-md flex items-center gap-3">
                {{ session('success') }}
            </div>
        @endif

        @if(empty($lines))
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-200 dark:border-gray-700 p-8 text-center">
                <div style="font-size:44px;line-height:1;margin-bottom:12px;">🛒</div>
                <h3 class="text-base font-black text-gray-900 dark:text-white mb-2">Keranjang Anda masih kosong</h3>
                <p class="text-xs text-gray-600 dark:text-gray-300 font-medium mb-6">Pilih nominal di halaman produk, isi data tujuan, lalu klik tombol Tambah ke Keranjang. Maksimal 5 barang dalam satu pembayaran.</p>
                <a href="{{ route('topup.index') }}" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-black text-sm px-6 py-3 rounded-xl shadow-md transition">
                    Mulai Belanja
                </a>
            </div>
        @else
            <form action="{{ route('cart.checkout') }}" method="POST" id="cart-checkout-form">
                @csrf

                <!-- Daftar Barang -->
                <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-200 dark:border-gray-700 p-5 sm:p-6 mb-6">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Barang di Keranjang ({{ count($lines) }}/5)</h3>

                    @foreach($lines as $line)
                        @php
                            $lineDiscount = (int) ($discounts[$line['index']] ?? 0);
                            $linePrice = (int) $line['product']->price_sell;
                            $lineFinal = max(0, $linePrice - $lineDiscount);
                        @endphp
                        <div class="border border-gray-200 dark:border-gray-700 rounded-2xl p-4 mb-4 bg-gray-50 dark:bg-gray-900">
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="min-w-0">
                                    <div class="font-black text-sm text-gray-900 dark:text-white truncate">{{ $line['game']->name }}</div>
                                    <div class="text-indigo-600 dark:text-indigo-300 font-bold text-xs truncate">{{ $line['product']->name }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    @if($lineDiscount > 0)
                                        <div class="text-[11px] font-bold text-gray-400 line-through">Rp{{ number_format($linePrice, 0, ',', '.') }}</div>
                                    @endif
                                    <div class="font-black text-sm text-gray-900 dark:text-white font-mono">Rp{{ number_format($lineFinal, 0, ',', '.') }}</div>
                                    <button type="button" onclick="removeCartItem({{ $line['index'] }})"
                                        class="text-[11px] font-bold text-red-500 hover:text-red-700 transition cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 {{ $line['requires_zone'] ? 'md:grid-cols-2' : '' }} gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">{{ $line['field1_label'] }}</label>
                                    <input type="{{ $line['is_app'] ? 'email' : 'text' }}"
                                        name="targets[{{ $line['index'] }}][player_id]"
                                        value="{{ $line['target1'] }}" required maxlength="255"
                                        placeholder="{{ $line['game']->target_field_1_placeholder ?: ($line['is_app'] ? 'Masukkan alamat email aktif' : 'Masukkan ' . $line['field1_label']) }}"
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm">
                                </div>
                                @if($line['requires_zone'])
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">{{ $line['field2_label'] }}</label>
                                        @if($line['is_netflix'])
                                            <select name="targets[{{ $line['index'] }}][zone_id]" required
                                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm cursor-pointer">
                                                <option value="" disabled {{ $line['target2'] === '' ? 'selected' : '' }}>-- Pilih Tipe Device --</option>
                                                <option value="Android" {{ $line['target2'] === 'Android' ? 'selected' : '' }}>Android (HP / Tablet)</option>
                                                <option value="iPhone" {{ $line['target2'] === 'iPhone' ? 'selected' : '' }}>iPhone (iOS)</option>
                                                <option value="iPad" {{ $line['target2'] === 'iPad' ? 'selected' : '' }}>iPad (iPadOS)</option>
                                            </select>
                                        @else
                                            <input type="text"
                                                name="targets[{{ $line['index'] }}][zone_id]"
                                                value="{{ $line['target2'] }}" required maxlength="255"
                                                placeholder="{{ $line['game']->target_field_2_placeholder ?: 'Contoh: 1234' }}"
                                                class="w-full rounded-xl border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 shadow-sm p-3 font-semibold text-sm">
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    <a href="{{ route('topup.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 transition">+ Tambah barang lain</a>
                </div>

                <!-- Kode Referral -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm rounded-2xl p-4 mb-6">
                    <label for="referral_code" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                        Kode Referral <span class="font-medium text-gray-400">(opsional)</span>
                    </label>
                    <input type="text" id="referral_code" name="referral_code" value="{{ $refPrefill }}" maxlength="30" placeholder="Contoh: RAKA88"
                        class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm uppercase placeholder:normal-case">
                    <p class="text-[11px] text-gray-400 mt-1.5">Punya kode dari reseller? Masukkan di sini agar reseller tersebut mendapat komisi dari pesanan ini. Harga yang Anda bayar tidak berubah.</p>
                </div>

                <!-- Metode Pembayaran -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm rounded-2xl p-4 mb-6">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mb-3">Metode Pembayaran</h3>
                    <div class="space-y-2.5">
                        <label class="flex items-center justify-between p-3 border-2 border-gray-200 dark:border-gray-700 rounded-xl cursor-pointer bg-white dark:bg-gray-800">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="qris" checked onchange="toggleVaBank()"
                                    class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500 cursor-pointer shrink-0">
                                <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white tracking-wide">QRIS All Payment</span>
                            </div>
                            <span class="text-[10px] font-bold text-gray-400">Biaya QRIS sekali untuk semua barang</span>
                        </label>

                        <label class="flex items-center justify-between p-3 border-2 border-gray-200 dark:border-gray-700 rounded-xl cursor-pointer bg-white dark:bg-gray-800">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="balance" onchange="toggleVaBank()"
                                    class="w-4 h-4 text-emerald-600 border-gray-300 focus:ring-emerald-500 cursor-pointer shrink-0">
                                <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white tracking-wide">Saldo Akun</span>
                                @auth
                                    <span class="px-2 py-0.5 bg-emerald-400 text-gray-950 font-black text-[10px] rounded-full shadow-sm tracking-wide">Rp{{ number_format($userBalance, 0, ',', '.') }}</span>
                                @else
                                    <span class="px-2 py-0.5 bg-amber-400 text-gray-950 font-bold text-[10px] rounded-full shadow-sm">Perlu Login</span>
                                @endauth
                            </div>
                            <span class="text-[10px] font-bold text-gray-400">Tanpa biaya gateway</span>
                        </label>

                        <label class="flex items-center justify-between p-3 border-2 border-gray-200 dark:border-gray-700 rounded-xl cursor-pointer bg-white dark:bg-gray-800">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="va" onchange="toggleVaBank()"
                                    class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500 cursor-pointer shrink-0">
                                <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white tracking-wide">Transfer Bank (VA)</span>
                            </div>
                            <span class="text-[10px] font-bold text-gray-400">Total minimal Rp10.000</span>
                        </label>

                        <div id="va-bank-box" style="display:none;" class="p-3 border-2 border-indigo-200 dark:border-indigo-800 rounded-xl bg-indigo-50 dark:bg-gray-900">
                            <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1.5">Pilih Bank Tujuan</label>
                            <select name="va_bank" class="w-full text-sm font-semibold rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-indigo-500 focus:border-indigo-500">
                                @foreach($vaBanks as $vaCode => $vaName)
                                    <option value="{{ $vaCode }}">Virtual Account {{ $vaName }}</option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-gray-500 dark:text-gray-400 font-medium mt-1.5">Nomor VA dibuat khusus untuk pesanan ini. Biaya VA Rp5.000 per pembayaran (di atas Rp1.000.000 sebesar 1%).</p>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan -->
                <div class="bg-indigo-50 dark:bg-gray-900 p-4 sm:p-5 rounded-2xl border border-indigo-200 dark:border-gray-700 mb-6 space-y-2">
                    <div class="flex justify-between items-center text-xs">
                        <span class="font-bold text-gray-600 dark:text-gray-300">Subtotal {{ count($lines) }} barang</span>
                        <span class="font-black font-mono text-gray-800 dark:text-gray-100">Rp{{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($discountAmount > 0)
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">🎁 {{ $promoTitle ?: 'Potongan Diskon Promo' }}</span>
                            <span class="font-black text-emerald-600 dark:text-emerald-400 font-mono">- Rp{{ number_format($discountAmount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="pt-2 border-t border-indigo-100 dark:border-gray-800 flex justify-between items-center">
                        <span class="text-xs font-black text-indigo-600 dark:text-indigo-300 uppercase tracking-wider">Total Belanja</span>
                        <span class="text-2xl font-black text-indigo-600 dark:text-emerald-400 font-mono">Rp{{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">Biaya QRIS atau Virtual Account dihitung sekali dari total ini dan ditampilkan jelas di invoice sebelum Anda membayar. Pembayaran Saldo Akun tanpa biaya gateway.</p>
                </div>

                @guest
                    <p class="text-xs font-bold text-amber-600 dark:text-amber-400 mb-3 text-center">Anda bisa mengisi keranjang tanpa login, tetapi pembayaran wajib masuk ke akun ToTap Store terlebih dahulu.</p>
                @endguest

                <button type="submit" class="w-full py-3.5 rounded-xl font-black text-white text-sm shadow-xl bg-indigo-600 hover:bg-indigo-700 transition flex items-center justify-center gap-2 cursor-pointer">
                    <span>Bayar Sekaligus</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </button>
            </form>

            <form action="{{ route('cart.remove') }}" method="POST" id="cart-remove-form" style="display:none;">
                @csrf
                <input type="hidden" name="index" id="cart-remove-index" value="">
            </form>

            <script>
                function toggleVaBank() {
                    var vaRadio = document.querySelector('input[name="payment_method"][value="va"]');
                    var box = document.getElementById('va-bank-box');
                    if (box && vaRadio) {
                        box.style.display = vaRadio.checked ? 'block' : 'none';
                    }
                }
                function removeCartItem(index) {
                    document.getElementById('cart-remove-index').value = index;
                    document.getElementById('cart-remove-form').submit();
                }
            </script>
        @endif
    </div>
</x-app-layout>
