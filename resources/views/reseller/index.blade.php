<x-app-layout>
    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 px-5 py-3.5 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            @if($user && $user->is_reseller && $dashboard)
                {{-- ================= DASBOR RESELLER ================= --}}
                <div class="rounded-3xl bg-gradient-to-r from-sky-200 to-blue-200 dark:from-slate-800 dark:to-slate-700 p-6 sm:p-8 shadow-sm">
                    <span class="inline-block bg-white/80 dark:bg-slate-900/60 text-slate-600 dark:text-slate-300 text-[11px] font-bold px-3 py-1 rounded-full mb-3">Dashboard Reseller</span>
                    <h1 class="text-3xl font-black text-slate-800 dark:text-white">Halo, {{ $user->name }}!</h1>
                    <p class="text-slate-600 dark:text-slate-300 font-semibold mt-1">Lakukan transaksi dan dapatkan komisi!</p>
                </div>

                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-1">Kode Referral Anda</div>
                            <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400 tracking-wider">{{ $user->referral_code }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 break-all">{{ url('/?ref=' . $user->referral_code) }}</div>
                        </div>
                        <button type="button" onclick="navigator.clipboard.writeText('{{ url('/?ref=' . $user->referral_code) }}'); this.innerText='Tersalin!'; setTimeout(() => this.innerText='Salin Link Referral', 2000);"
                            class="px-5 py-2.5 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-md transition cursor-pointer">
                            Salin Link Referral
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">Bagikan link atau kode ini. Setiap pembeli yang bertransaksi memakai kode Anda dan pesanannya sukses, komisinya otomatis masuk ke Saldo Akun Anda. Pembelian memakai akun Anda sendiri juga menghasilkan komisi.</p>
                </div>

                @if(!empty($settings['wa_group']))
                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="font-black text-gray-800 dark:text-white">Join Grup Reseller!</div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Yuk gabung grup reseller untuk mendapat info khusus reseller.</div>
                    </div>
                    <a href="{{ $settings['wa_group'] }}" target="_blank" rel="noopener" class="px-5 py-2.5 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold shadow-md transition">
                        <i class="fab fa-whatsapp mr-1"></i> Join Grup
                    </a>
                </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                        <div class="text-sm font-bold text-gray-700 dark:text-gray-200 mb-1"><i class="fas fa-shopping-cart text-indigo-400 mr-2"></i>Transaksi Bulan Ini</div>
                        <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400">{{ $dashboard['monthCount'] }}</div>
                    </div>
                    <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                        <div class="text-sm font-bold text-gray-700 dark:text-gray-200 mb-1"><i class="fas fa-money-bill-wave text-indigo-400 mr-2"></i>Total Komisi Reseller</div>
                        <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400">Rp {{ number_format($dashboard['totalCommission'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                        <div class="text-sm font-bold text-gray-700 dark:text-gray-200 mb-1"><i class="fas fa-wallet text-indigo-400 mr-2"></i>Saldo Akun Anda</div>
                        <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400">Rp {{ number_format((float) $user->balance, 0, ',', '.') }}</div>
                    </div>
                </div>

                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                    <h2 class="font-black text-gray-800 dark:text-white mb-4">Riwayat Komisi Reseller</h2>
                    @forelse($dashboard['history'] as $row)
                        <div class="flex items-center justify-between gap-4 py-3 border-b border-gray-50 dark:border-gray-700/60 last:border-0">
                            <div class="min-w-0">
                                <div class="font-bold text-gray-800 dark:text-gray-100 text-sm truncate">Komisi Masuk: {{ $row->product_name }}</div>
                                <div class="text-[11px] text-gray-400">{{ $row->transaction_id }} • {{ $row->created_at->format('d F Y, H:i') }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 mb-1">Sukses</span>
                                <div class="font-black text-emerald-600 dark:text-emerald-400 text-sm">+ Rp {{ number_format($row->commission_amount, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada komisi masuk. Bagikan link referral Anda atau lakukan transaksi untuk mulai mengumpulkan komisi.</p>
                    @endforelse
                    <div class="mt-4">{{ $dashboard['history']->links() }}</div>
                </div>

                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                    <h2 class="font-black text-gray-800 dark:text-white mb-4">Komisi per Kategori</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($categories as $code => $label)
                            <div class="rounded-2xl bg-slate-50 dark:bg-gray-700/50 px-4 py-3">
                                <div class="text-sm font-bold text-gray-700 dark:text-gray-200">{{ $label }}</div>
                                <div class="text-lg font-black text-indigo-600 dark:text-indigo-400">{{ rtrim(rtrim(number_format($settings['percents'][$code] ?? 0, 2, ',', '.'), '0'), ',') }}%</div>
                            </div>
                        @endforeach
                    </div>
                </div>

            @else
                {{-- ================= PENJELASAN + PENDAFTARAN ================= --}}
                <div class="rounded-3xl bg-gradient-to-r from-indigo-600 to-blue-500 p-6 sm:p-10 shadow-lg text-white">
                    <span class="inline-block bg-white/20 text-white text-[11px] font-bold px-3 py-1 rounded-full mb-3">Program Reseller</span>
                    <h1 class="text-3xl sm:text-4xl font-black leading-tight">Jualan Produk ToTap Store,<br>Komisinya Masuk ke Saldo Kamu</h1>
                    <p class="text-indigo-100 font-medium mt-3 max-w-2xl">Tanpa modal, tanpa stok, tanpa API. Kamu cukup membagikan link atau kode referral; setiap pembelian yang sukses lewat kode kamu menghasilkan komisi yang otomatis masuk ke Saldo Akun dan bisa dipakai belanja lagi di ToTap Store.</p>
                </div>

                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                    <h2 class="font-black text-gray-800 dark:text-white mb-4">Komisi per Kategori</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($categories as $code => $label)
                            <div class="rounded-2xl bg-slate-50 dark:bg-gray-700/50 px-4 py-3">
                                <div class="text-sm font-bold text-gray-700 dark:text-gray-200">{{ $label }}</div>
                                <div class="text-lg font-black text-indigo-600 dark:text-indigo-400">{{ rtrim(rtrim(number_format($settings['percents'][$code] ?? 0, 2, ',', '.'), '0'), ',') }}%</div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">Komisi dihitung dari harga produk setelah promo, tidak termasuk Biaya QRIS, dan masuk setelah pesanan pembeli berstatus sukses.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                        <div class="text-3xl mb-2">📝</div>
                        <div class="font-black text-gray-800 dark:text-white mb-1">1. Daftar &amp; Pilih Kode</div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Buat akun, tekan daftar reseller, dan pilih kode referralmu sendiri, misalnya nama tokomu.</p>
                    </div>
                    <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                        <div class="text-3xl mb-2">🔗</div>
                        <div class="font-black text-gray-800 dark:text-white mb-1">2. Bagikan Link &amp; Kode</div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Sebar link referralmu lewat WhatsApp dan media sosial. Pembeli yang datang lewat linkmu tercatat otomatis selama 30 hari.</p>
                    </div>
                    <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                        <div class="text-3xl mb-2">💰</div>
                        <div class="font-black text-gray-800 dark:text-white mb-1">3. Komisi Masuk Saldo</div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Setiap pesanan sukses dari kodemu, dan juga pembelianmu sendiri, komisinya masuk ke Saldo Akun tanpa perlu kamu urus.</p>
                    </div>
                </div>

                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                    <h2 class="font-black text-gray-800 dark:text-white mb-3">Keuntungan Jadi Reseller</h2>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-300 font-medium">
                        <li>✅ Tanpa modal dan tanpa stok barang, semua produk dan pengiriman diurus ToTap Store.</li>
                        <li>✅ Komisi otomatis masuk Saldo Akun setiap pesanan sukses, tercatat rapi di dasbor reseller.</li>
                        <li>✅ Saldo komisi bisa langsung dipakai belanja lagi, termasuk untuk melayani pembelimu berikutnya.</li>
                        <li>✅ Harga untuk pembelimu tetap harga normal, komisi adalah bagi hasil dari ToTap Store.</li>
                        <li>✅ Pembelian memakai akunmu sendiri juga ikut menghasilkan komisi.</li>
                    </ul>

                    <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-700">
                        @auth
                            <form method="POST" action="{{ route('reseller.register') }}" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                                @csrf
                                <div class="flex-1">
                                    <label for="referral_code" class="block text-sm font-bold text-gray-700 dark:text-gray-200 mb-1.5">Pilih Kode Referral Anda</label>
                                    <input type="text" id="referral_code" name="referral_code" value="{{ old('referral_code') }}" maxlength="20" placeholder="Contoh: RAKA88" required
                                        class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 uppercase placeholder:normal-case">
                                    @error('referral_code')
                                        <p class="text-xs text-red-500 font-semibold mt-1.5">{{ $message }}</p>
                                    @enderror
                                    <p class="text-[11px] text-gray-400 mt-1.5">4 sampai 20 karakter: huruf, angka, dan garis bawah. Kode ini yang akan dikenal pembelimu.</p>
                                </div>
                                <button type="submit" class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-sm shadow-md transition cursor-pointer whitespace-nowrap">
                                    Daftar Jadi Reseller
                                </button>
                            </form>
                        @else
                            <p class="text-sm text-gray-600 dark:text-gray-300 font-medium mb-4">Masuk atau buat akun dulu untuk mendaftar sebagai reseller, gratis.</p>
                            <div class="flex flex-wrap gap-3">
                                <button type="button" onclick="openLoginModal()" class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-sm shadow-md transition cursor-pointer">Masuk (Login)</button>
                                <button type="button" onclick="openRegisterModal()" class="px-6 py-3 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-100 font-black text-sm transition cursor-pointer">Daftar Akun Baru</button>
                            </div>
                        @endauth
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
