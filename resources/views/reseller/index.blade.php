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
                @php
                    $catVisual = [
                        'games'    => ['icon' => 'fa-gamepad', 'chip' => 'background: rgba(14,165,233,.14); color:#0284c7;'],
                        'apps'     => ['icon' => 'fa-crown', 'chip' => 'background: rgba(245,158,11,.16); color:#d97706;'],
                        'software' => ['icon' => 'fa-laptop-code', 'chip' => 'background: rgba(139,92,246,.14); color:#7c3aed;'],
                        'voucher'  => ['icon' => 'fa-ticket-alt', 'chip' => 'background: rgba(244,63,94,.12); color:#e11d48;'],
                        'transfer' => ['icon' => 'fa-exchange-alt', 'chip' => 'background: rgba(16,185,129,.14); color:#059669;'],
                    ];
                @endphp
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-sky-200 via-blue-100 to-indigo-200 p-6 sm:p-8 shadow-md">
                    <div class="absolute -right-10 -top-10 w-40 h-40 bg-white/30 rounded-full blur-2xl pointer-events-none"></div>
                    <div class="absolute -left-8 -bottom-12 w-36 h-36 bg-sky-300/30 rounded-full blur-2xl pointer-events-none"></div>
                    <div class="relative">
                        <span class="inline-block bg-white/80 text-slate-600 text-[11px] font-bold px-3 py-1 rounded-full mb-3 shadow-sm">Dashboard Reseller</span>
                        <h1 class="text-3xl font-black text-slate-800">Halo, {{ $user->name }}! ✨</h1>
                        <p class="text-slate-600 font-semibold mt-1">Lakukan transaksi dan dapatkan komisi!</p>
                    </div>
                </div>

                <div class="rounded-3xl bg-white border border-indigo-100 shadow-md p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="text-[11px] font-black text-gray-400 uppercase tracking-widest mb-1.5">Kode Referral Anda</div>
                            <button type="button" title="Klik untuk menyalin kode"
                                onclick="navigator.clipboard.writeText('{{ $user->referral_code }}'); this.querySelector('span').innerText='Tersalin!'; setTimeout(() => this.querySelector('span').innerText='Klik untuk menyalin', 2000);"
                                class="inline-flex items-center gap-2.5 px-4 py-2 rounded-2xl border-2 border-dashed border-indigo-300 bg-indigo-50/60 hover:bg-indigo-50 transition cursor-pointer">
                                <span class="text-2xl font-black text-indigo-600 tracking-[0.2em]">{{ $user->referral_code }}</span>
                                <span class="text-[10px] font-bold text-indigo-400">Klik untuk menyalin</span>
                            </button>
                            <div class="mt-2.5 inline-flex items-center gap-1.5 max-w-full px-3 py-1.5 rounded-full bg-slate-100 text-slate-500 text-xs font-medium">
                                <i class="fas fa-link text-[10px] text-slate-400 shrink-0"></i>
                                <span class="truncate">{{ url('/?ref=' . $user->referral_code) }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2 shrink-0">
                            <button type="button" onclick="navigator.clipboard.writeText('{{ url('/?ref=' . $user->referral_code) }}'); this.innerText='Link Tersalin!'; setTimeout(() => this.innerText='Salin Link Referral', 2000);"
                                class="px-5 py-2.5 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-md shadow-indigo-600/25 transition cursor-pointer">
                                Salin Link Referral
                            </button>
                            <a href="https://wa.me/?text={{ urlencode('Top up game & aplikasi premium murah di ToTap Store, pakai link saya: ' . url('/?ref=' . $user->referral_code)) }}" target="_blank" rel="noopener"
                                class="px-5 py-2.5 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold shadow-md shadow-emerald-500/25 transition text-center">
                                <i class="fab fa-whatsapp mr-1"></i> Bagikan ke WA
                            </a>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mt-4 leading-relaxed">Bagikan link atau kode ini. Setiap pembeli yang bertransaksi memakai kode Anda dan pesanannya sukses, komisinya otomatis masuk ke Saldo Akun Anda. Pembelian memakai akun Anda sendiri juga menghasilkan komisi.</p>
                </div>

                @if(!empty($settings['wa_group']))
                <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0" style="background: rgba(16,185,129,.14); color:#059669;">
                            <i class="fas fa-users text-lg"></i>
                        </div>
                        <div>
                            <div class="font-black text-gray-800">Join Grup Reseller!</div>
                            <div class="text-sm text-gray-500">Yuk gabung grup reseller untuk mendapat info khusus reseller.</div>
                        </div>
                    </div>
                    <a href="{{ $settings['wa_group'] }}" target="_blank" rel="noopener" class="px-5 py-2.5 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold shadow-md shadow-emerald-500/25 transition">
                        <i class="fab fa-whatsapp mr-1"></i> Join Grup
                    </a>
                </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0" style="background: rgba(99,102,241,.13); color:#4f46e5;">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-gray-500">Transaksi Bulan Ini</div>
                            <div class="text-2xl font-black text-gray-900 leading-tight">{{ $dashboard['monthCount'] }}</div>
                        </div>
                    </div>
                    <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0" style="background: rgba(16,185,129,.13); color:#059669;">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-gray-500">Total Komisi Reseller</div>
                            <div class="text-2xl font-black text-emerald-600 leading-tight">Rp {{ number_format($dashboard['totalCommission'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0" style="background: rgba(14,165,233,.13); color:#0284c7;">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-gray-500">Saldo Akun Anda</div>
                            <div class="text-2xl font-black text-sky-600 leading-tight">Rp {{ number_format((float) $user->balance, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 sm:p-6">
                    <div class="flex items-center gap-3 mb-1">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background: rgba(16,185,129,.13); color:#059669;">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h2 class="font-black text-gray-800">Tarik Komisi ke Rekening / E-Wallet</h2>
                    </div>
                    <p class="text-xs text-gray-400 mb-5">Isi tujuan pengirimanmu, admin akan mentransfer komisinya ke sana dan mengirimkan bukti transfer ke email yang kamu tulis. Biaya penarikan Rp {{ number_format($settings['withdraw_fee'], 0, ',', '.') }}, minimal penarikan Rp {{ number_format($settings['min_withdraw'], 0, ',', '.') }}. Saldo dipotong sebesar nominal + biaya saat permintaan dibuat sebagai pengunci, dan dikembalikan utuh bila permintaan ditolak.</p>
                    @php $lastWd = $dashboard['lastWithdrawal']; @endphp
                    <form method="POST" action="{{ route('reseller.withdraw') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Email untuk Menerima Bukti Pengiriman</label>
                            <input type="email" name="email" required value="{{ old('email', $lastWd->email ?? $user->email) }}" placeholder="email@contoh.com"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1.5">Tujuan Pengiriman</label>
                                <select id="wdType" name="destination_type" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="bank" {{ old('destination_type', $lastWd->destination_type ?? 'bank') === 'bank' ? 'selected' : '' }}>Rekening Bank</option>
                                    <option value="ewallet" {{ old('destination_type', $lastWd->destination_type ?? '') === 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
                                </select>
                            </div>
                            <div id="wdBankWrap">
                                <label class="block text-xs font-bold text-gray-600 mb-1.5">Nama Bank</label>
                                <input type="text" id="wdBankName" name="destination_name" value="{{ old('destination_name', ($lastWd && $lastWd->destination_type === 'bank') ? $lastWd->destination_name : '') }}" placeholder="Contoh: BCA"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div id="wdEwalletWrap" style="display:none;">
                                <label class="block text-xs font-bold text-gray-600 mb-1.5">Pilih E-Wallet</label>
                                <select id="wdEwalletName" name="destination_name" disabled
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    @foreach(['DANA','OVO','GoPay','ShopeePay'] as $brand)
                                        <option value="{{ $brand }}" {{ ($lastWd && $lastWd->destination_type === 'ewallet' && $lastWd->destination_name === $brand) ? 'selected' : '' }}>{{ $brand }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1.5">Nomor Rekening / Nomor HP E-Wallet</label>
                                <input type="text" name="account_number" required value="{{ old('account_number', $lastWd->account_number ?? '') }}" placeholder="Contoh: 1234567890"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1.5">Nama Tujuan (sesuai rekening / e-wallet)</label>
                                <input type="text" name="account_name" required value="{{ old('account_name', $lastWd->account_name ?? '') }}" placeholder="Contoh: Budi Santoso"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1.5">Nominal Penarikan (Rp)</label>
                            <input type="number" id="wdAmount" name="amount" required min="{{ $settings['min_withdraw'] }}" step="1000" value="{{ old('amount') }}" placeholder="{{ number_format($settings['min_withdraw'], 0, ',', '.') }}"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <p class="text-[11px] text-gray-400 mt-1.5">Saldo kamu sekarang Rp {{ number_format((float) $user->balance, 0, ',', '.') }}. Total yang dipotong dari saldo: <span id="wdTotal" class="font-bold text-gray-600">Rp 0</span> (nominal + biaya Rp {{ number_format($settings['withdraw_fee'], 0, ',', '.') }}). Yang kamu terima di tujuan persis sebesar nominal penarikan.</p>
                        </div>
                        @if($errors->any())
                            <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-600 px-4 py-3 text-xs font-semibold">{{ $errors->first() }}</div>
                        @endif
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold shadow-md shadow-emerald-500/25 transition cursor-pointer">
                            <i class="fas fa-paper-plane mr-1"></i> Ajukan Penarikan
                        </button>
                    </form>
                    <script>
                        (function () {
                            var type = document.getElementById('wdType');
                            var bankWrap = document.getElementById('wdBankWrap');
                            var ewWrap = document.getElementById('wdEwalletWrap');
                            var bankName = document.getElementById('wdBankName');
                            var ewName = document.getElementById('wdEwalletName');
                            var amount = document.getElementById('wdAmount');
                            var total = document.getElementById('wdTotal');
                            var fee = {{ (int) $settings['withdraw_fee'] }};
                            function fmt(n) { return 'Rp ' + n.toLocaleString('id-ID'); }
                            function syncType() {
                                var isBank = type.value === 'bank';
                                bankWrap.style.display = isBank ? '' : 'none';
                                ewWrap.style.display = isBank ? 'none' : '';
                                bankName.disabled = !isBank;
                                ewName.disabled = isBank;
                            }
                            function syncTotal() {
                                var v = parseInt(amount.value || '0', 10);
                                total.textContent = v > 0 ? fmt(v + fee) : 'Rp 0';
                            }
                            type.addEventListener('change', syncType);
                            amount.addEventListener('input', syncTotal);
                            syncType(); syncTotal();
                        })();
                    </script>

                    @if($dashboard['withdrawals']->isNotEmpty())
                        <h3 class="font-black text-gray-800 text-sm mt-7 mb-3">Riwayat Penarikan</h3>
                        <div class="space-y-2">
                            @foreach($dashboard['withdrawals'] as $wd)
                                <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 border border-slate-100 px-4 py-3">
                                    <div class="min-w-0 text-sm">
                                        <div class="font-bold text-gray-800">Rp {{ number_format($wd->amount, 0, ',', '.') }} <span class="font-semibold text-gray-400">ke {{ $wd->destinationLabel() }} • {{ $wd->account_number }}</span></div>
                                        <div class="text-[11px] text-gray-400">{{ $wd->created_at->format('d F Y, H:i') }} • Biaya Rp {{ number_format($wd->fee, 0, ',', '.') }}@if($wd->status === 'completed') • Bukti terkirim ke {{ $wd->email }}@endif</div>
                                    </div>
                                    @if($wd->status === 'completed')
                                        <span class="shrink-0 text-[10px] font-black px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700">SELESAI</span>
                                    @elseif($wd->status === 'rejected')
                                        <span class="shrink-0 text-[10px] font-black px-2.5 py-1 rounded-full bg-rose-100 text-rose-600">DITOLAK</span>
                                    @else
                                        <span class="shrink-0 text-[10px] font-black px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">MENUNGGU</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 sm:p-6">
                    <h2 class="font-black text-gray-800 mb-4">Riwayat Komisi Reseller</h2>
                    @forelse($dashboard['history'] as $row)
                        <div class="flex items-center justify-between gap-4 py-3 border-b border-gray-50 last:border-0">
                            <div class="min-w-0">
                                <div class="font-bold text-gray-800 text-sm truncate">Komisi Masuk: {{ $row->product_name }}</div>
                                <div class="text-[11px] text-gray-400">{{ $row->transaction_id }} • {{ $row->created_at->format('d F Y, H:i') }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200 mb-1">Sukses</span>
                                <div class="font-black text-emerald-600 text-sm">+ Rp {{ number_format($row->commission_amount, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8">
                            <div class="w-14 h-14 mx-auto rounded-full bg-indigo-50 flex items-center justify-center text-indigo-400 text-xl mb-3">
                                <i class="fas fa-piggy-bank"></i>
                            </div>
                            <p class="text-sm font-bold text-gray-700">Belum ada komisi masuk</p>
                            <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">Bagikan link referral Anda atau lakukan transaksi untuk mulai mengumpulkan komisi.</p>
                        </div>
                    @endforelse
                    <div class="mt-4">{{ $dashboard['history']->links() }}</div>
                </div>

                <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 sm:p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background: rgba(244,63,94,.12); color:#e11d48;">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div>
                            <h2 class="font-black text-gray-800 leading-tight">Info Stok Kosong</h2>
                            <p class="text-xs text-gray-400">Produk yang sedang tidak bisa dibeli, supaya tidak ikut dipromosikan dulu.</p>
                        </div>
                    </div>
                    @if($dashboard['emptyProducts']->isEmpty())
                        <div class="flex items-center gap-3 rounded-2xl bg-emerald-50 border border-emerald-100 px-4 py-3.5">
                            <i class="fas fa-check-circle text-emerald-500 text-lg shrink-0"></i>
                            <p class="text-sm font-semibold text-emerald-700">Semua produk sedang tersedia. Tidak ada stok yang kosong.</p>
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach($dashboard['emptyProducts']->take(30) as $ep)
                                <div class="flex items-center justify-between gap-3 rounded-2xl bg-rose-50/60 border border-rose-100 px-4 py-2.5">
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-800 text-sm truncate">{{ $ep['product_name'] }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $ep['game_name'] }}</div>
                                    </div>
                                    <span class="shrink-0 text-[10px] font-black px-2.5 py-1 rounded-full bg-rose-500 text-white tracking-wide">KOSONG</span>
                                </div>
                            @endforeach
                        </div>
                        @if($dashboard['emptyProducts']->count() > 30)
                            <p class="text-xs text-gray-400 mt-3">dan {{ $dashboard['emptyProducts']->count() - 30 }} produk kosong lainnya.</p>
                        @endif
                    @endif
                </div>

                <div class="rounded-3xl bg-white border border-gray-100 shadow-md p-5 sm:p-6">
                    <h2 class="font-black text-gray-800 mb-4">Komisi per Kategori</h2>
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($categories as $code => $label)
                            <div class="rounded-2xl bg-slate-50 border border-slate-100 px-4 py-3.5 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="{{ $catVisual[$code]['chip'] ?? 'background: rgba(99,102,241,.13); color:#4f46e5;' }}">
                                    <i class="fas {{ $catVisual[$code]['icon'] ?? 'fa-tag' }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-gray-500 truncate">{{ $label }}</div>
                                    <div class="text-lg font-black text-indigo-600 leading-tight">{{ rtrim(rtrim(number_format($settings['percents'][$code] ?? 0, 2, ',', '.'), '0'), ',') }}%</div>
                                </div>
                            </div>
                        @endforeach
                        <div class="rounded-2xl border-2 border-dashed border-indigo-200 bg-indigo-50/50 px-4 py-3.5 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 bg-white text-indigo-400">
                                <i class="fas fa-share-alt"></i>
                            </div>
                            <div class="text-xs font-semibold text-indigo-500 leading-snug">Bagikan link referral &amp; kumpulkan komisi dari semua kategori</div>
                        </div>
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
                    @php
                        $catVisual = [
                            'games'    => ['icon' => 'fa-gamepad', 'chip' => 'background: rgba(14,165,233,.14); color:#0284c7;'],
                            'apps'     => ['icon' => 'fa-crown', 'chip' => 'background: rgba(245,158,11,.16); color:#d97706;'],
                            'software' => ['icon' => 'fa-laptop-code', 'chip' => 'background: rgba(139,92,246,.14); color:#7c3aed;'],
                            'voucher'  => ['icon' => 'fa-ticket-alt', 'chip' => 'background: rgba(244,63,94,.12); color:#e11d48;'],
                            'transfer' => ['icon' => 'fa-exchange-alt', 'chip' => 'background: rgba(16,185,129,.14); color:#059669;'],
                        ];
                    @endphp
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($categories as $code => $label)
                            <div class="rounded-2xl bg-slate-50 border border-slate-100 px-4 py-3.5 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="{{ $catVisual[$code]['chip'] ?? 'background: rgba(99,102,241,.13); color:#4f46e5;' }}">
                                    <i class="fas {{ $catVisual[$code]['icon'] ?? 'fa-tag' }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-gray-500 truncate">{{ $label }}</div>
                                    <div class="text-lg font-black text-indigo-600 leading-tight">{{ rtrim(rtrim(number_format($settings['percents'][$code] ?? 0, 2, ',', '.'), '0'), ',') }}%</div>
                                </div>
                            </div>
                        @endforeach
                        <div class="rounded-2xl border-2 border-dashed border-indigo-200 bg-indigo-50/50 px-4 py-3.5 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 bg-white text-indigo-400">
                                <i class="fas fa-share-alt"></i>
                            </div>
                            <div class="text-xs font-semibold text-indigo-500 leading-snug">Bagikan link referral &amp; kumpulkan komisi dari semua kategori</div>
                        </div>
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
