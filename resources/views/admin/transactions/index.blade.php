<x-app-layout>
    <div class="py-12 bg-slate-50 dark:bg-gray-900 min-h-screen text-gray-900 dark:text-gray-100 transition-colors duration-200" x-data="{ openSnModal: false, openProofModal: false, openCartSnModal: false, activeTrx: '', activeSn: '', activeProduct: '', activeProofEmail: '', activeCartItem: '', activeCartProduct: '' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            
            <!-- Header Card -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white dark:bg-gray-800 p-6 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl transition-colors duration-200">
                <div>
                    <h1 class="text-2xl font-black text-gray-900 dark:text-white flex items-center gap-3">
                        <i class="fas fa-receipt text-indigo-500"></i> Kelola Seluruh Transaksi Pelanggan
                    </h1>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Pantau seluruh riwayat transaksi pembelian sistem software, aplikasi POS, dan top up game dari semua pengguna.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="px-4 py-2.5 rounded-2xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-sm font-bold text-blue-600 dark:text-blue-300 shadow-sm">
                        <i class="fas fa-desktop mr-1.5"></i> Software: {{ $orders->total() }}
                    </span>
                    <span class="px-4 py-2.5 rounded-2xl bg-purple-50 dark:bg-purple-950/60 border border-purple-200 dark:border-purple-800/80 text-sm font-bold text-purple-600 dark:text-purple-300 shadow-sm">
                        <i class="fas fa-gamepad mr-1.5"></i> Top Up: {{ $transactions->total() }}
                    </span>
                    <span class="px-4 py-2.5 rounded-2xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/80 text-sm font-bold text-amber-600 dark:text-amber-300 shadow-sm">
                        <i class="fas fa-crown mr-1.5"></i> App Premium: {{ $appTransactions->total() }}
                    </span>
                    <span class="px-4 py-2.5 rounded-2xl bg-orange-50 dark:bg-orange-950/60 border border-orange-200 dark:border-orange-800/80 text-sm font-bold text-orange-600 dark:text-orange-300 shadow-sm">
                        <i class="fas fa-file-alt mr-1.5"></i> CV Builder: {{ $cvOrders->total() }}
                    </span>
                    <span class="px-4 py-2.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-sm font-bold text-emerald-600 dark:text-emerald-300 shadow-sm">
                        <i class="fas fa-wallet mr-1.5"></i> Isi Saldo: {{ $deposits->total() }}
                    </span>

                    <!-- Auto-Refresh Live Indicator -->
                    <button id="toggle-autorefresh-btn" type="button" onclick="toggleAutoRefresh()" class="px-4 py-2.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/60 border border-emerald-200 dark:border-emerald-800 text-sm font-bold text-emerald-700 dark:text-emerald-300 shadow-sm flex items-center gap-2 cursor-pointer transition" title="Klik untuk menjeda / melanjutkan auto-refresh">
                        <span id="autorefresh-dot" class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="autorefresh-text">Auto-Refresh: ON (<span id="autorefresh-countdown">10</span>s)</span>
                    </button>
                    
                    <!-- Clear All Data Button -->
                    <form action="{{ route('admin.transactions.clear-all') }}" method="POST" onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin MENGHAPUS SELURUH riwayat transaksi lama? Data yang dihapus tidak dapat dikembalikan.');" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2.5 rounded-2xl bg-red-50 hover:bg-red-100 dark:bg-red-950/50 dark:hover:bg-red-900/60 border border-red-200 dark:border-red-800 text-sm font-bold text-red-600 dark:text-red-300 shadow-sm transition flex items-center gap-1.5 cursor-pointer" title="Bersihkan Seluruh Transaksi Lama">
                            <i class="fas fa-trash-alt"></i> Bersihkan Riwayat
                        </button>
                    </form>
                </div>
            </div>

            @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 font-bold text-sm flex items-center gap-3">
                <i class="fas fa-check-circle text-lg text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            @endif
            @if(session('warning'))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 font-bold text-sm flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-lg text-amber-600"></i>
                <span>{{ session('warning') }}</span>
            </div>
            @endif
            @if(session('error'))
            <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/60 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 font-bold text-sm flex items-center gap-3">
                <i class="fas fa-times-circle text-lg text-red-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            @endif
            @if(session('info'))
            <div class="p-4 rounded-2xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200 font-bold text-sm flex items-center gap-3">
                <i class="fas fa-info-circle text-lg text-blue-600"></i>
                <span>{{ session('info') }}</span>
            </div>
            @endif

            <!-- Tab Switcher -->
            <div class="flex flex-wrap items-center gap-2 bg-white dark:bg-gray-800 p-1.5 rounded-2xl border border-gray-200 dark:border-gray-700 w-fit shadow-sm dark:shadow-lg">
                <button id="admin-tab-all" 
                        type="button"
                        onclick="filterAdminTrxTab('all')" 
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-indigo-600 text-white shadow-md cursor-pointer">
                    Semua Kategori
                </button>
                <button id="admin-tab-software" 
                        type="button"
                        onclick="filterAdminTrxTab('software')" 
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-desktop text-blue-500"></i> Pembelian Sistem & Software ({{ $orders->total() }})
                </button>
                <button id="admin-tab-topup" 
                        type="button"
                        onclick="filterAdminTrxTab('topup')" 
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-gamepad text-purple-500"></i> Transaksi Top Up Game ({{ $transactions->total() }})
                </button>
                <button id="admin-tab-app" 
                        type="button"
                        onclick="filterAdminTrxTab('app')" 
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-crown text-amber-500"></i> Transaksi Aplikasi Premium ({{ $appTransactions->total() }})
                </button>
                <button id="admin-tab-cart"
                        type="button"
                        onclick="filterAdminTrxTab('cart')"
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-shopping-cart text-indigo-500"></i> Transaksi Keranjang ({{ $cartTransactions->total() }})
                </button>
                <button id="admin-tab-transfer"
                        type="button"
                        onclick="filterAdminTrxTab('transfer')"
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-exchange-alt text-teal-500"></i> Transaksi Transfer Saldo ({{ $transferTransactions->total() }})
                </button>
                <button id="admin-tab-cv" 
                        type="button"
                        onclick="filterAdminTrxTab('cv')" 
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-file-alt text-orange-500"></i> Pesanan CV & Resume ({{ $cvOrders->total() }})
                </button>
                <button id="admin-tab-deposit" 
                        type="button"
                        onclick="filterAdminTrxTab('deposit')" 
                        class="admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-wallet text-emerald-500"></i> Isi Saldo User ({{ $deposits->total() }})
                </button>
            </div>

            <!-- TAB 1: Pembelian Sistem & Software (POS / Software) -->
            <div id="admin-section-software" class="admin-trx-section bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl overflow-hidden transition-colors duration-200">
                <div class="px-6 py-4.5 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between bg-slate-50 dark:bg-gray-800/80">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                        <i class="fas fa-desktop text-blue-500"></i> Daftar Pembelian Lisensi Sistem & Software
                    </h2>
                    <span class="text-xs text-blue-600 dark:text-blue-400 font-bold bg-blue-500/10 px-3 py-1 rounded-full border border-blue-500/20">
                        Total: {{ $orders->total() }} Transaksi
                    </span>
                </div>

                @if($orders->isEmpty())
                    <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                        <i class="fas fa-laptop-code text-5xl mb-3 text-gray-300 dark:text-gray-600"></i>
                        <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Belum ada transaksi pembelian sistem atau software.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
                                    <th class="py-3.5 px-6">No. Order</th>
                                    <th class="py-3.5 px-6">Customer / Akun</th>
                                    <th class="py-3.5 px-6">Sistem Software</th>
                                    <th class="py-3.5 px-6">Paket Lisensi</th>
                                    <th class="py-3.5 px-6">Total Biaya</th>
                                    <th class="py-3.5 px-6">Status Bayar</th>
                                    <th class="py-3.5 px-6">Tanggal</th>
                                    <th class="py-3.5 px-6 text-center">Aksi & Invoice</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                @foreach($orders as $ord)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                        <td class="py-4 px-6 font-mono text-xs text-blue-600 dark:text-blue-400 font-bold whitespace-nowrap">
                                            <div>{{ $ord->order_number }}</div>
                                            @php
                                                $ordRev = null;
                                                $checkKeys = array_filter([$ord->order_number, (string)$ord->id, 'POS-' . $ord->id]);
                                                foreach ($checkKeys as $k) {
                                                    if (isset($reviewedMap[$k])) {
                                                        $ordRev = $reviewedMap[$k];
                                                        break;
                                                    }
                                                }
                                            @endphp
                                            @if($ordRev)
                                                <div class="mt-1">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-500 border border-amber-500/20" title="{{ $ordRev->review_text ?? ('Rating ' . $ordRev->rating . '/5') }}">
                                                        <i class="fas fa-star text-[9px]"></i> {{ $ordRev->rating }}/5 (Ada Review)
                                                    </span>
                                                </div>
                                            @elseif(in_array(strtoupper($ord->payment_status), ['PAID', 'SUCCESS']))
                                                <div class="mt-1">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                                        <i class="far fa-clock text-[9px]"></i> Belum Review
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-4 px-6">
                                            @if($ord->user)
                                                <div class="font-bold text-gray-900 dark:text-white">{{ $ord->user->name }}</div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $ord->user->email }}</div>
                                                @if($ord->user->phone_number)
                                                    <div class="text-[11px] text-gray-400 font-mono">{{ $ord->user->phone_number }}</div>
                                                @endif
                                            @else
                                                <span class="text-gray-400 italic text-xs">User Terhapus</span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                                <i class="fas fa-box text-blue-500"></i> {{ $ord->product->name ?? 'Software' }}
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-600">
                                                {{ $ord->plan->name ?? 'Standard' }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-6 font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                            Rp{{ number_format($ord->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-4 px-6 whitespace-nowrap">
                                            @if($ord->payment_status === 'PAID')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                    <i class="fas fa-check-circle text-[10px]"></i> Lunas / Aktif
                                                </span>
                                            @elseif($ord->payment_status === 'FAILED')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                                                    <i class="fas fa-times-circle text-[10px]"></i> Dibatalkan
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                    <i class="fas fa-clock text-[10px]"></i> Menunggu
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-6 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                            {{ $ord->created_at->format('d M Y, H:i') }}
                                        </td>
                                        <td class="py-4 px-6 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1.5">
                                                @if($ord->payment_status !== 'PAID')
                                                    <!-- ACC / Selesai -->
                                                    <form action="{{ route('admin.transactions.order.approve', $ord->id) }}" method="POST" class="inline" onsubmit="return confirm('ACC dan aktifkan langganan software untuk pesanan ini?')">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-100 dark:bg-emerald-950/60 hover:bg-emerald-200 border border-emerald-300 dark:border-emerald-700 transition flex items-center gap-1 shadow-sm" title="ACC & Aktifkan Lisensi">
                                                            <i class="fas fa-check"></i> <span>ACC</span>
                                                        </button>
                                                    </form>

                                                    <!-- Tolak / Cancel -->
                                                    <form action="{{ route('admin.transactions.order.reject', $ord->id) }}" method="POST" class="inline" onsubmit="return confirm('Tolak pesanan software ini?')">
                                                        @csrf
                                                        <button type="submit" class="p-1.5 rounded-lg text-xs font-bold text-red-600 dark:text-red-400 bg-red-100 dark:bg-red-950/60 hover:bg-red-200 border border-red-300 dark:border-red-700 transition" title="Tolak Pesanan">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <!-- Invoice -->
                                                <a href="{{ route('admin.transactions.invoice', $ord->order_number) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-500/10 hover:bg-blue-500/20 border border-blue-500/30 transition shadow-sm" title="Lihat Invoice">
                                                    <i class="fas fa-file-invoice"></i> <span>Invoice</span>
                                                </a>

                                                <!-- Hapus -->
                                                <form action="{{ route('admin.transactions.order.destroy', $ord->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus permanen riwayat pesanan software #{{ $ord->order_number }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-1.5 rounded-lg text-xs text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition" title="Hapus Riwayat">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($orders->hasPages())
                        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                            {{ $orders->links() }}
                        </div>
                    @endif
                @endif
            </div>

            <!-- TAB 2: Transaksi Top Up Game (H2H / API Top Up) -->
            <div id="admin-section-topup" class="admin-trx-section space-y-6">
                <!-- Filter Search & Status -->
                <div class="bg-white dark:bg-gray-800 p-5 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl transition-colors duration-200">
                    <form method="GET" action="{{ route('admin.transactions.index') }}" class="flex flex-wrap items-center gap-4">
                        <div class="flex-1 min-w-[240px]">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Order ID, Target ID, Provider TRX ID..." 
                                class="w-full bg-slate-50 dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:border-indigo-500">
                        </div>
                        <div>
                            <select name="status" class="bg-slate-50 dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                                <option value="">Semua Status Bayar</option>
                                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid / Success</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                            </select>
                        </div>
                        <div>
                            <select name="review_status" class="bg-slate-50 dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                                <option value="">Semua Status Review</option>
                                <option value="unreviewed" {{ request('review_status') == 'unreviewed' ? 'selected' : '' }}>⏳ Belum Review</option>
                                <option value="reviewed" {{ request('review_status') == 'reviewed' ? 'selected' : '' }}>⭐ Sudah Review</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold transition shadow-md shadow-indigo-600/30 cursor-pointer">
                                <i class="fas fa-search mr-1.5"></i> Filter
                            </button>
                            @if(request('search') || request('status') || request('review_status'))
                                <a href="{{ route('admin.transactions.index') }}" class="p-2.5 text-gray-400 hover:text-gray-900 dark:hover:text-white transition" title="Reset Filter">
                                    <i class="fas fa-undo"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Top Up Game Transactions Table -->
                <div class="bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl overflow-hidden transition-colors duration-200">
                    <div class="px-6 py-4.5 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between bg-slate-50 dark:bg-gray-800/80">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                            <i class="fas fa-gamepad text-purple-500"></i> Transaksi Top Up Game
                        </h2>
                        <span class="text-xs text-purple-600 dark:text-purple-400 font-bold bg-purple-500/10 px-3 py-1 rounded-full border border-purple-500/20">
                            Total: {{ $transactions->total() }} Transaksi
                        </span>
                    </div>

                    @if($transactions->isEmpty())
                        <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-inbox text-5xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Tidak ada transaksi top up ditemukan.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
                                        <th class="py-3.5 px-6">No. Invoice</th>
                                        <th class="py-3.5 px-6">Customer</th>
                                        <th class="py-3.5 px-6">Game & Item</th>
                                        <th class="py-3.5 px-6">Target ID</th>
                                        <th class="py-3.5 px-6">Total</th>
                                        <th class="py-3.5 px-6">Status Bayar</th>
                                        <th class="py-3.5 px-6">Tanggal</th>
                                        <th class="py-3.5 px-6 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                    @foreach($transactions as $trx)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                            <td class="py-4 px-6 font-mono text-xs text-indigo-600 dark:text-indigo-400 font-bold whitespace-nowrap">
                                                <div>{{ $trx->invoice_number ?? $trx->id }}</div>
                                                @php
                                                    $rev = null;
                                                    $checkKeys = array_filter([$trx->invoice_number, $trx->id, 'TRX-' . $trx->id]);
                                                    foreach ($checkKeys as $k) {
                                                        if (isset($reviewedMap[$k])) {
                                                            $rev = $reviewedMap[$k];
                                                            break;
                                                        }
                                                    }
                                                @endphp
                                                @if($rev)
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-500 border border-amber-500/20" title="{{ $rev->review_text ?? ('Rating ' . $rev->rating . '/5') }}">
                                                            <i class="fas fa-star text-[9px]"></i> {{ $rev->rating }}/5 (Ada Review)
                                                        </span>
                                                        @if(!empty($rev->review_text))
                                                            <div class="text-[10px] text-gray-400 font-normal italic mt-0.5 truncate max-w-[190px]" title="{{ $rev->review_text }}">
                                                                "{{ Str::limit($rev->review_text, 28) }}"
                                                            </div>
                                                        @endif
                                                    </div>
                                                @elseif(in_array(strtolower($trx->status), ['success', 'paid']))
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                                            <i class="far fa-clock text-[9px]"></i> Belum Review
                                                        </span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6">
                                                @if($trx->user)
                                                    <div class="font-bold text-gray-900 dark:text-white">{{ $trx->user->name }}</div>
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $trx->user->email }}</div>
                                                @else
                                                    <div class="font-semibold text-gray-500 dark:text-gray-400 italic">Guest</div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6">
                                                <div class="font-bold text-gray-900 dark:text-white">{{ $trx->game->name ?? 'Game' }}</div>
                                                <div class="text-xs text-indigo-600 dark:text-indigo-400">{{ $trx->gameProduct->name ?? '-' }}</div>
                                            </td>
                                            <td class="py-4 px-6 font-mono text-xs text-gray-700 dark:text-gray-300">
                                                {{ $trx->target_field_1 }}
                                                @if($trx->target_field_2)
                                                    <span class="text-gray-400">({{ $trx->target_field_2 }})</span>
                                                @endif
                                                @if(!empty($trx->provider_sn))
                                                    @if(\App\Services\VipResellerService::isPendingSn($trx->provider_sn))
                                                        <div class="mt-1 text-[10px] text-blue-500 font-sans flex items-center gap-1">
                                                            <i class="fas fa-spinner fa-spin text-[9px]"></i> Menunggu SN...
                                                        </div>
                                                    @else
                                                        <div class="mt-1 p-1 bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 text-[10px] text-gray-700 dark:text-gray-300 font-mono select-all break-all">
                                                            <span class="font-bold text-gray-500">SN:</span> {{ $trx->provider_sn }}
                                                        </div>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                                Rp{{ number_format($trx->amount, 0, ',', '.') }}
                                            </td>
                                             <td class="py-4 px-6 whitespace-nowrap">
                                                @if($trx->status === 'success')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                        <i class="fas fa-check-circle text-[10px]"></i> Sukses
                                                    </span>
                                                @elseif($trx->status === 'processing' || $trx->status === 'waiting')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                                        <i class="fas fa-spinner animate-spin text-[10px]"></i> Diproses Provider
                                                    </span>
                                                @elseif($trx->status === 'refunded')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                                        <i class="fas fa-undo text-[10px]"></i> Refunded
                                                    </span>
                                                @elseif($trx->status === 'pending' || $trx->status === 'paid')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                        <i class="fas fa-clock text-[10px]"></i> Pending
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                                                        <i class="fas fa-times-circle text-[10px]"></i> {{ ucfirst($trx->status) }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                                {{ $trx->created_at->format('d M Y, H:i') }}
                                            </td>
                                            <td class="py-4 px-6 text-center whitespace-nowrap">
                                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                                    @if($trx->status === 'pending' || $trx->status === 'paid')
                                                        <!-- ACC & Auto Fulfillment via API -->
                                                        <form action="{{ route('admin.transactions.approve', $trx->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin ACC dan OTOMATIS menembak diamond ke ID {{ $trx->target_field_1 }} via API VIP Reseller?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="ACC & Kirim Otomatis via API VIP Reseller" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition cursor-pointer">
                                                                <i class="fas fa-bolt"></i> ACC (API)
                                                            </button>
                                                        </form>

                                                        <!-- Manual Success -->
                                                        <form action="{{ route('admin.transactions.manual-success', $trx->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan ini Sukses Manual?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tandai Sukses Manual" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-500/10 hover:bg-blue-500/20 border border-blue-500/30 transition cursor-pointer">
                                                                <i class="fas fa-check"></i> Manual
                                                            </button>
                                                        </form>

                                                        <!-- Input Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $trx->id }}'; activeSn = '{{ addslashes($trx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($trx->gameProduct->name ?? ($trx->game->name ?? 'Top Up')) }}'; openSnModal = true;" title="Input Token / SN Akun" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Input Token/SN
                                                        </button>
                                                    @elseif($trx->status === 'processing')
                                                        <!-- Manual Success if finished -->
                                                        <form action="{{ route('admin.transactions.manual-success', $trx->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan ini Sukses Manual?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tandai Sukses Manual" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                                <i class="fas fa-check-double"></i> Selesai
                                                            </button>
                                                        </form>

                                                        <!-- Input Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $trx->id }}'; activeSn = '{{ addslashes($trx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($trx->gameProduct->name ?? ($trx->game->name ?? 'Top Up')) }}'; openSnModal = true;" title="Input Token / SN Akun" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Input Token/SN
                                                        </button>
                                                    @else
                                                        <!-- Input / Edit Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $trx->id }}'; activeSn = '{{ addslashes($trx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($trx->gameProduct->name ?? ($trx->game->name ?? 'Top Up')) }}'; openSnModal = true;" title="Input / Edit Token / SN Akun" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Edit SN
                                                        </button>
                                                    @endif

                                                    @if($trx->user_id && $trx->status !== 'refunded')
                                                        <!-- Refund ke Saldo Akun -->
                                                        <form action="{{ route('admin.transactions.refund', $trx->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin me-REFUND dana sebesar Rp{{ number_format($trx->amount, 0, ',', '.') }} ke Saldo Akun {{ $trx->user ? $trx->user->name : 'User' }}?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Refund ke Saldo Akun User" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/80 hover:bg-amber-200 dark:hover:bg-amber-900 border border-amber-300 dark:border-amber-700 transition cursor-pointer">
                                                                <i class="fas fa-undo"></i> Refund Saldo
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($trx->status !== 'refunded' && $trx->status !== 'failed')
                                                        <!-- Reject / Batalkan -->
                                                        <form action="{{ route('admin.transactions.reject', $trx->id) }}" method="POST" onsubmit="return confirm('Tolak/Batalkan pesanan ini?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tolak Pesanan" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl text-xs font-bold text-red-600 dark:text-red-400 bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 transition cursor-pointer">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    @endif

<button type="button" @click="activeTrx = '{{ $trx->id }}'; activeProofEmail = '{{ addslashes($trx->user->email ?? '') }}'; openProofModal = true;" title="Kirim gambar bukti ke email customer" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-sky-700 dark:text-sky-300 bg-sky-100 dark:bg-sky-950/80 hover:bg-sky-200 dark:hover:bg-sky-900 border border-sky-300 dark:border-sky-700 transition cursor-pointer">
                                                        <i class="fas fa-envelope-open-text"></i> Kirim Bukti
                                                    </button>
                                                    @if(!empty($trx->proof_sent_at))
                                                        <span class="block w-full text-[10px] text-emerald-600 dark:text-emerald-400 font-bold mt-1">Bukti terkirim {{ \Carbon\Carbon::parse($trx->proof_sent_at)->format('d M H:i') }}</span>
                                                    @endif

                                                                                                        <a href="{{ route('admin.transactions.invoice', $trx->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition shadow-sm" title="Lihat Invoice">
                                                        <i class="fas fa-file-invoice"></i> Invoice
                                                    </a>

                                                    <!-- Delete Row -->
                                                    <form action="{{ route('admin.transactions.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus permanen riwayat transaksi ini?');" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus Transaksi" class="inline-flex items-center p-1.5 rounded-xl text-xs text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/50 transition cursor-pointer">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($transactions->hasPages())
                            <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                                {{ $transactions->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <!-- TAB 3: Transaksi Aplikasi Premium -->
            <div id="admin-section-app" class="admin-trx-section space-y-6">
                <div class="bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl overflow-hidden transition-colors duration-200">
                    <div class="px-6 py-4.5 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between bg-slate-50 dark:bg-gray-800/80">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                            <i class="fas fa-crown text-amber-500"></i> Transaksi Aplikasi Premium
                        </h2>
                        <span class="text-xs text-amber-600 dark:text-amber-400 font-bold bg-amber-500/10 px-3 py-1 rounded-full border border-amber-500/20">
                            Total: {{ $appTransactions->total() }} Transaksi
                        </span>
                    </div>

                    @if($appTransactions->isEmpty())
                        <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-crown text-5xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Belum ada transaksi aplikasi premium.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
                                        <th class="py-3.5 px-6">No. Invoice</th>
                                        <th class="py-3.5 px-6">Customer</th>
                                        <th class="py-3.5 px-6">Aplikasi & Paket</th>
                                        <th class="py-3.5 px-6">Email / Tujuan</th>
                                        <th class="py-3.5 px-6">Total</th>
                                        <th class="py-3.5 px-6">Status Bayar</th>
                                        <th class="py-3.5 px-6">Tanggal</th>
                                        <th class="py-3.5 px-6 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                    @foreach($appTransactions as $appTrx)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                            <td class="py-4 px-6 font-mono text-xs text-amber-600 dark:text-amber-400 font-bold whitespace-nowrap">
                                                <div>{{ $appTrx->invoice_number ?? $appTrx->id }}</div>
                                                @php
                                                    $appRev = null;
                                                    $checkKeys = array_filter([$appTrx->invoice_number, $appTrx->id, 'TRX-' . $appTrx->id]);
                                                    foreach ($checkKeys as $k) {
                                                        if (isset($reviewedMap[$k])) {
                                                            $appRev = $reviewedMap[$k];
                                                            break;
                                                        }
                                                    }
                                                @endphp
                                                @if($appRev)
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-500 border border-amber-500/20" title="{{ $appRev->review_text ?? ('Rating ' . $appRev->rating . '/5') }}">
                                                            <i class="fas fa-star text-[9px]"></i> {{ $appRev->rating }}/5 (Ada Review)
                                                        </span>
                                                        @if(!empty($appRev->review_text))
                                                            <div class="text-[10px] text-gray-400 font-normal italic mt-0.5 truncate max-w-[190px]" title="{{ $appRev->review_text }}">
                                                                "{{ Str::limit($appRev->review_text, 28) }}"
                                                            </div>
                                                        @endif
                                                    </div>
                                                @elseif(in_array(strtolower($appTrx->status), ['success', 'paid']))
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                                            <i class="far fa-clock text-[9px]"></i> Belum Review
                                                        </span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6">
                                                @if($appTrx->user)
                                                    <div class="font-bold text-gray-900 dark:text-white">{{ $appTrx->user->name }}</div>
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $appTrx->user->email }}</div>
                                                @else
                                                    <div class="font-semibold text-gray-500 dark:text-gray-400 italic">Guest</div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6">
                                                <div class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                                    <i class="fas fa-crown text-amber-500 text-xs"></i> {{ $appTrx->game->name ?? 'Aplikasi Premium' }}
                                                </div>
                                                <div class="text-xs text-amber-600 dark:text-amber-400 font-medium">{{ $appTrx->gameProduct->name ?? '-' }}</div>
                                            </td>
                                            <td class="py-4 px-6 font-mono text-xs text-gray-700 dark:text-gray-300">
                                                <div class="flex items-center gap-1 text-indigo-600 dark:text-indigo-400 font-semibold">
                                                    <i class="fas fa-envelope text-xs"></i> {{ $appTrx->target_field_1 }}
                                                </div>
                                                @if($appTrx->target_field_2)
                                                    <div class="text-gray-500 text-[11px] mt-0.5 font-sans">Request: {{ $appTrx->target_field_2 }}</div>
                                                @endif
                                                @if(!empty($appTrx->transfer_nominal))
                                                    <div class="text-emerald-600 dark:text-emerald-400 text-[11px] mt-0.5 font-sans font-bold">Nominal transfer: Rp{{ number_format($appTrx->transfer_nominal, 0, ',', '.') }} • Jasa: Rp{{ number_format($appTrx->transfer_fee, 0, ',', '.') }}</div>
                                                @endif
                                                @if(!empty($appTrx->provider_sn))
                                                    @if(\App\Services\VipResellerService::isPendingSn($appTrx->provider_sn))
                                                        <div class="mt-2 p-2 bg-blue-500/10 dark:bg-blue-950/40 border border-blue-400/40 dark:border-blue-700/40 rounded-xl text-[11px] text-blue-600 dark:text-blue-300 font-bold flex items-center gap-1.5 shadow-sm">
                                                            <i class="fas fa-spinner fa-spin text-xs text-blue-500"></i> Menunggu SN / Akun dari Provider...
                                                        </div>
                                                    @else
                                                        @php
                                                            $adminAcc = \App\Helpers\InvoiceHelper::parseAccountCredentials($appTrx->provider_sn);
                                                        @endphp
                                                        <div class="mt-2 p-2.5 bg-amber-500/10 dark:bg-amber-950/60 border border-amber-400 dark:border-amber-700 rounded-xl text-xs space-y-1 shadow-sm">
                                                            <div class="font-black text-amber-800 dark:text-amber-300 text-[10px] uppercase tracking-wider flex items-center gap-1">
                                                                <i class="fas fa-key"></i> DETAIL AKUN PROVIDER:
                                                            </div>
                                                            @if($adminAcc['is_structured'] && ($adminAcc['email'] || $adminAcc['password']))
                                                                @if($adminAcc['email'])
                                                                    <div class="text-[11px] text-slate-800 dark:text-amber-100 font-mono select-all">
                                                                        <span class="font-bold text-amber-700 dark:text-amber-400">Akun:</span> {{ $adminAcc['email'] }}
                                                                    </div>
                                                                @endif
                                                                @if($adminAcc['password'])
                                                                    <div class="text-[11px] text-slate-800 dark:text-emerald-300 font-mono select-all">
                                                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">PW:</span> {{ $adminAcc['password'] }}
                                                                    </div>
                                                                @endif
                                                                @if($adminAcc['link'])
                                                                    <div class="text-[11px]">
                                                                        <a href="{{ $adminAcc['link'] }}" target="_blank" class="text-blue-600 dark:text-blue-400 hover:underline font-mono inline-flex items-center gap-1">
                                                                            <i class="fas fa-link text-[10px]"></i> {{ $adminAcc['link'] }}
                                                                        </a>
                                                                    </div>
                                                                @endif
                                                            @else
                                                                <div class="text-[11px] font-mono text-slate-800 dark:text-amber-200 break-all select-all">
                                                                    {{ $appTrx->provider_sn }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                                Rp{{ number_format($appTrx->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="py-4 px-6 whitespace-nowrap">
                                                @if($appTrx->status === 'success')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                        <i class="fas fa-check-circle text-[10px]"></i> Sukses
                                                    </span>
                                                @elseif($appTrx->status === 'processing' || $appTrx->status === 'waiting')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                                        <i class="fas fa-spinner animate-spin text-[10px]"></i> Diproses Provider
                                                    </span>
                                                @elseif($appTrx->status === 'refunded')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                                        <i class="fas fa-undo text-[10px]"></i> Refunded
                                                    </span>
                                                @elseif($appTrx->status === 'pending' || $appTrx->status === 'paid')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                        <i class="fas fa-clock text-[10px]"></i> Pending
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                                                        <i class="fas fa-times-circle text-[10px]"></i> {{ ucfirst($appTrx->status) }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                                {{ $appTrx->created_at->format('d M Y, H:i') }}
                                            </td>
                                            <td class="py-4 px-6 text-center whitespace-nowrap">
                                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                                    @php
                                                        $isAppManual = ($appTrx->gameProduct && $appTrx->gameProduct->provider === 'manual') || ($appTrx->game && $appTrx->game->category === 'manual');
                                                    @endphp

                                                    @if($appTrx->status === 'pending' || $appTrx->status === 'paid')
                                                        <!-- ACC & Auto Fulfillment -->
                                                        <form action="{{ route('admin.transactions.approve', $appTrx->id) }}" method="POST" onsubmit="return confirm('{{ $isAppManual ? "ACC pesanan ini dan alokasikan 1 token dari stok otomatis ke customer?" : "Apakah Anda yakin ingin ACC dan proses otomatis via API VIP Reseller?" }}');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="{{ $isAppManual ? 'ACC & Berikan 1 Token dari Stok Otomatis' : 'ACC & Kirim Otomatis via API VIP Reseller' }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition cursor-pointer">
                                                                <i class="fas {{ $isAppManual ? 'fa-check-circle' : 'fa-bolt' }}"></i> {{ $isAppManual ? 'ACC (Stok)' : 'ACC (API)' }}
                                                            </button>
                                                        </form>

                                                        <!-- Manual Success -->
                                                        <form action="{{ route('admin.transactions.manual-success', $appTrx->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan aplikasi ini Sukses Manual?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tandai Sukses Manual" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-500/10 hover:bg-blue-500/20 border border-blue-500/30 transition cursor-pointer">
                                                                <i class="fas fa-check"></i> Manual
                                                            </button>
                                                        </form>

                                                        <!-- Input Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $appTrx->id }}'; activeSn = '{{ addslashes($appTrx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($appTrx->gameProduct->name ?? ($appTrx->game->name ?? 'Aplikasi')) }}'; openSnModal = true;" title="Input Token Claude atau SN Akun" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Input Token/SN
                                                        </button>
                                                    @elseif($appTrx->status === 'processing')
                                                        <!-- Manual Success if finished -->
                                                        <form action="{{ route('admin.transactions.manual-success', $appTrx->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan ini Sukses Manual?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tandai Sukses Manual" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                                <i class="fas fa-check-double"></i> Selesai
                                                            </button>
                                                        </form>

                                                        <!-- Input Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $appTrx->id }}'; activeSn = '{{ addslashes($appTrx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($appTrx->gameProduct->name ?? ($appTrx->game->name ?? 'Aplikasi')) }}'; openSnModal = true;" title="Input Token Claude atau SN Akun" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Input Token/SN
                                                        </button>
                                                    @else
                                                        <!-- Input / Edit Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $appTrx->id }}'; activeSn = '{{ addslashes($appTrx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($appTrx->gameProduct->name ?? ($appTrx->game->name ?? 'Aplikasi')) }}'; openSnModal = true;" title="Input / Edit Token Claude atau SN Akun" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Edit SN
                                                        </button>
                                                    @endif

                                                    @if($isAppManual)
                                                        @if(empty($appTrx->provider_sn))
                                                            <!-- Alokasikan dari Stok Pool Otomatis -->
                                                            <form action="{{ route('admin.transactions.sync-status', $appTrx->id) }}" method="POST" class="inline">
                                                                @csrf
                                                                <button type="submit" title="Ambil 1 token dari Stok Pool otomatis" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                                    <i class="fas fa-boxes"></i> Ambil Stok
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @elseif(!empty($appTrx->provider_trx_id))
                                                        <!-- Cek & Tarik Status/SN dari VIP Reseller -->
                                                        <form action="{{ route('admin.transactions.sync-status', $appTrx->id) }}" method="POST" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tarik Status & SN Akun Terbaru dari VIP Reseller" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 hover:bg-indigo-500/20 border border-indigo-500/30 transition cursor-pointer">
                                                                <i class="fas fa-sync-alt"></i> Cek Provider
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($appTrx->user_id && $appTrx->status !== 'refunded')
                                                        <!-- Refund ke Saldo Akun -->
                                                        <form action="{{ route('admin.transactions.refund', $appTrx->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin me-REFUND dana sebesar Rp{{ number_format($appTrx->amount, 0, ',', '.') }} ke Saldo Akun {{ $appTrx->user ? $appTrx->user->name : 'User' }}?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Refund ke Saldo Akun User" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/80 hover:bg-amber-200 dark:hover:bg-amber-900 border border-amber-300 dark:border-amber-700 transition cursor-pointer">
                                                                <i class="fas fa-undo"></i> Refund Saldo
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($appTrx->status !== 'refunded' && $appTrx->status !== 'failed')
                                                        <!-- Reject / Batalkan -->
                                                        <form action="{{ route('admin.transactions.reject', $appTrx->id) }}" method="POST" onsubmit="return confirm('Tolak/Batalkan pesanan ini?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tolak Pesanan" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl text-xs font-bold text-red-600 dark:text-red-400 bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 transition cursor-pointer">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    @endif

<button type="button" @click="activeTrx = '{{ $appTrx->id }}'; activeProofEmail = '{{ addslashes($appTrx->user->email ?? '') }}'; openProofModal = true;" title="Kirim gambar bukti ke email customer" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-sky-700 dark:text-sky-300 bg-sky-100 dark:bg-sky-950/80 hover:bg-sky-200 dark:hover:bg-sky-900 border border-sky-300 dark:border-sky-700 transition cursor-pointer">
                                                        <i class="fas fa-envelope-open-text"></i> Kirim Bukti
                                                    </button>
                                                    @if(!empty($appTrx->proof_sent_at))
                                                        <span class="block w-full text-[10px] text-emerald-600 dark:text-emerald-400 font-bold mt-1">Bukti terkirim {{ \Carbon\Carbon::parse($appTrx->proof_sent_at)->format('d M H:i') }}</span>
                                                    @endif

                                                                                                        <a href="{{ route('admin.transactions.invoice', $appTrx->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-amber-600 dark:text-amber-400 bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/30 transition shadow-sm" title="Lihat Invoice">
                                                        <i class="fas fa-file-invoice"></i> Invoice
                                                    </a>

                                                    <!-- Delete Row -->
                                                    <form action="{{ route('admin.transactions.destroy', $appTrx->id) }}" method="POST" onsubmit="return confirm('Hapus permanen riwayat transaksi ini?');" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus Transaksi" class="inline-flex items-center p-1.5 rounded-xl text-xs text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/50 transition cursor-pointer">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($appTransactions->hasPages())
                            <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                                {{ $appTransactions->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <!-- TAB 3C: Transaksi Keranjang (pembayaran gabungan beberapa produk) -->
            <div id="admin-section-cart" class="admin-trx-section space-y-6">
                <div class="bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl overflow-hidden transition-colors duration-200">
                    <div class="px-6 py-4.5 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between bg-slate-50 dark:bg-gray-800/80">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                            <i class="fas fa-shopping-cart text-indigo-500"></i> Transaksi Keranjang
                        </h2>
                        <span class="text-xs text-indigo-600 dark:text-indigo-400 font-bold bg-indigo-500/10 px-3 py-1 rounded-full border border-indigo-500/30">
                            Total: {{ $cartTransactions->total() }} Transaksi
                        </span>
                    </div>

                    @if($cartTransactions->isEmpty())
                        <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-shopping-cart text-5xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Belum ada transaksi keranjang.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
                                        <th class="py-3.5 px-6">No. Invoice</th>
                                        <th class="py-3.5 px-6">Customer</th>
                                        <th class="py-3.5 px-6">Barang yang Dibeli</th>
                                        <th class="py-3.5 px-6">Total</th>
                                        <th class="py-3.5 px-6">Status Bayar</th>
                                        <th class="py-3.5 px-6">Tanggal</th>
                                        <th class="py-3.5 px-6 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                    @foreach($cartTransactions as $cartTrx)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                            <td class="py-4 px-6 font-mono text-xs text-indigo-600 dark:text-indigo-400 font-bold whitespace-nowrap">
                                                <div>{{ $cartTrx->invoice_number ?? $cartTrx->id }}</div>
                                                <div class="mt-1">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/30">
                                                        <i class="fas fa-shopping-cart text-[9px]"></i> {{ $cartTrx->items->count() }} barang
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="py-4 px-6">
                                                @if($cartTrx->user)
                                                    <div class="font-bold text-gray-900 dark:text-white">{{ $cartTrx->user->name }}</div>
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $cartTrx->user->email }}</div>
                                                @else
                                                    <div class="font-semibold text-gray-500 dark:text-gray-400 italic">Guest</div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 min-w-[240px]">
                                                @if($cartTrx->items->isEmpty())
                                                    <div class="text-xs text-gray-500 dark:text-gray-400 italic">Rincian barang tidak tersedia</div>
                                                @else
                                                    <div class="space-y-1">
                                                        @foreach($cartTrx->items as $cartItem)
                                                            <div class="p-2.5 bg-slate-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-xl">
                                                                <div class="font-bold text-gray-900 dark:text-white text-xs">{{ $cartItem->product_name ?: trim(($cartItem->game->name ?? '') . ' - ' . ($cartItem->gameProduct->name ?? ''), ' -') }}</div>
                                                                <div class="text-[11px] text-gray-500 dark:text-gray-400 font-mono mt-0.5">
                                                                    Tujuan: {{ $cartItem->target_field_1 }}@if($cartItem->target_field_2) ({{ $cartItem->target_field_2 }})@endif
                                                                </div>
                                                                <div class="flex items-center gap-1.5 mt-1">
                                                                    <span class="text-[11px] font-bold text-gray-900 dark:text-white">Rp{{ number_format($cartItem->price_final, 0, ',', '.') }}</span>
                                                                    @if($cartItem->status === 'success')
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                                            <i class="fas fa-check-circle text-[9px]"></i> Sukses
                                                                        </span>
                                                                    @elseif($cartItem->status === 'processing')
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                                                            <i class="fas fa-spinner animate-spin text-[9px]"></i> Diproses
                                                                        </span>
                                                                    @elseif($cartItem->status === 'refunded')
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                                            <i class="fas fa-undo text-[9px]"></i> Refunded
                                                                        </span>
                                                                    @elseif($cartItem->status === 'failed')
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                                                                            <i class="fas fa-times-circle text-[9px]"></i> Gagal
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                                                            <i class="fas fa-clock text-[9px]"></i> {{ ucfirst($cartItem->status) }}
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                @if($cartItem->status === 'success' && !empty($cartItem->provider_sn))
                                                                    <div class="text-[11px] font-mono text-gray-700 dark:text-gray-300 break-all select-all mt-1">{{ $cartItem->provider_sn }}</div>
                                                                @endif
                                                                @if(!empty($cartItem->note))
                                                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 italic mt-0.5">{{ $cartItem->note }}</div>
                                                                @endif
                                                                @if($cartItem->status !== 'refunded')
                                                                    <button type="button" @click="activeCartItem = '{{ $cartItem->id }}'; activeCartProduct = '{{ addslashes($cartItem->product_name ?? 'Barang Keranjang') }}'; openCartSnModal = true;" title="{{ $cartItem->status === 'success' ? 'Input / Edit Token / SN Akun barang ini' : 'Input Token / SN Akun barang ini' }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer mt-2">
                                                                        <i class="fas fa-key"></i> {{ $cartItem->status === 'success' ? 'Edit SN' : 'Input Token/SN' }}
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                                Rp{{ number_format($cartTrx->amount, 0, ',', '.') }}
                                                @if(!empty($cartTrx->payment_method))
                                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 font-semibold mt-0.5">{{ strtoupper($cartTrx->payment_method) }}</div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 whitespace-nowrap">
                                                @if($cartTrx->status === 'success')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                        <i class="fas fa-check-circle text-[10px]"></i> Sukses
                                                    </span>
                                                @elseif($cartTrx->status === 'processing' || $cartTrx->status === 'waiting')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                                        <i class="fas fa-spinner animate-spin text-[10px]"></i> Diproses Provider
                                                    </span>
                                                @elseif($cartTrx->status === 'refunded')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                                        <i class="fas fa-undo text-[10px]"></i> Refunded
                                                    </span>
                                                @elseif($cartTrx->status === 'pending' || $cartTrx->status === 'paid')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                        <i class="fas fa-clock text-[10px]"></i> Pending
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                                                        <i class="fas fa-times-circle text-[10px]"></i> {{ ucfirst($cartTrx->status) }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                                {{ $cartTrx->created_at->format('d M Y, H:i') }}
                                            </td>
                                            <td class="py-4 px-6 text-center whitespace-nowrap">
                                                @php
                                                    $cartStatus = strtolower((string) $cartTrx->status);
                                                    $cartHasSuccess = $cartTrx->items->contains(fn ($cartItem) => strtolower((string) $cartItem->status) === 'success');
                                                    $cartHasUndelivered = $cartTrx->items->contains(fn ($cartItem) => !in_array(strtolower((string) $cartItem->status), ['success', 'refunded']));
                                                @endphp
                                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                                    @if(in_array($cartStatus, ['pending', 'paid', 'processing']))
                                                        <!-- ACC & Proses Semua Barang Keranjang -->
                                                        <form action="{{ route('admin.transactions.approve', $cartTrx->id) }}" method="POST" onsubmit="return confirm('ACC pembayaran keranjang ini dan proses semua barangnya sekarang?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="ACC & Proses Semua Barang Keranjang" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition cursor-pointer">
                                                                <i class="fas fa-bolt"></i> ACC & Proses
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if(in_array($cartStatus, ['processing', 'paid']))
                                                        <!-- Cek Provider Per Barang -->
                                                        <form action="{{ route('admin.transactions.sync-status', $cartTrx->id) }}" method="POST" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Cek status provider tiap barang dan coba lagi barang yang menunggu" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 hover:bg-indigo-500/20 border border-indigo-500/30 transition cursor-pointer">
                                                                <i class="fas fa-sync-alt"></i> Cek Provider
                                                            </button>
                                                        </form>

                                                        <!-- Tandai Semua Barang Sukses Manual -->
                                                        <form action="{{ route('admin.transactions.manual-success', $cartTrx->id) }}" method="POST" onsubmit="return confirm('Tandai semua barang keranjang yang belum terkirim sebagai Sukses Manual?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tandai Semua Barang Sukses Manual" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-500/10 hover:bg-blue-500/20 border border-blue-500/30 transition cursor-pointer">
                                                                <i class="fas fa-check-double"></i> Selesai
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($cartTrx->user_id && $cartHasUndelivered && $cartStatus !== 'refunded')
                                                        <!-- Refund Barang Belum Terkirim ke Saldo Akun -->
                                                        <form action="{{ route('admin.transactions.refund', $cartTrx->id) }}" method="POST" onsubmit="return confirm('Refund hanya barang keranjang yang belum terkirim ke Saldo Akun pembeli? Barang yang sudah terkirim tidak ikut di-refund.');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Refund Barang Belum Terkirim ke Saldo Akun" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/80 hover:bg-amber-200 dark:hover:bg-amber-900 border border-amber-300 dark:border-amber-700 transition cursor-pointer">
                                                                <i class="fas fa-undo"></i> Refund Saldo
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if(!in_array($cartStatus, ['refunded', 'failed']))
                                                        <!-- Reject / Batalkan Keranjang -->
                                                        <form action="{{ route('admin.transactions.reject', $cartTrx->id) }}" method="POST" onsubmit="return confirm('Tolak/Batalkan pesanan keranjang ini?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tolak Pesanan Keranjang" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl text-xs font-bold text-red-600 dark:text-red-400 bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 transition cursor-pointer">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    <button type="button" @click="activeTrx = '{{ $cartTrx->id }}'; activeProofEmail = '{{ addslashes($cartTrx->user->email ?? '') }}'; openProofModal = true;" title="Kirim gambar bukti ke email customer" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-sky-700 dark:text-sky-300 bg-sky-100 dark:bg-sky-950/80 hover:bg-sky-200 dark:hover:bg-sky-900 border border-sky-300 dark:border-sky-700 transition cursor-pointer">
                                                        <i class="fas fa-envelope-open-text"></i> Kirim Bukti
                                                    </button>
                                                    @if(!empty($cartTrx->proof_sent_at))
                                                        <span class="block w-full text-[10px] text-emerald-600 dark:text-emerald-400 font-bold mt-1">Bukti terkirim {{ \Carbon\Carbon::parse($cartTrx->proof_sent_at)->format('d M H:i') }}</span>
                                                    @endif

                                                    <a href="{{ route('admin.transactions.invoice', $cartTrx->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition shadow-sm" title="Lihat Invoice">
                                                        <i class="fas fa-file-invoice"></i> Invoice
                                                    </a>

                                                    <!-- Delete Row -->
                                                    <form action="{{ route('admin.transactions.destroy', $cartTrx->id) }}" method="POST" onsubmit="return confirm('Hapus permanen riwayat transaksi ini?');" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus Transaksi" class="inline-flex items-center p-1.5 rounded-xl text-xs text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/50 transition cursor-pointer">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($cartTransactions->hasPages())
                            <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                                {{ $cartTransactions->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <!-- TAB 3B: Transaksi Transfer Saldo -->
            <div id="admin-section-transfer" class="admin-trx-section space-y-6">
                <div class="bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl overflow-hidden transition-colors duration-200">
                    <div class="px-6 py-4.5 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between bg-slate-50 dark:bg-gray-800/80">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                            <i class="fas fa-exchange-alt text-teal-500"></i> Transaksi Transfer Saldo
                        </h2>
                        <span class="text-xs text-teal-600 dark:text-teal-400 font-bold bg-teal-500/10 px-3 py-1 rounded-full border border-teal-500/20">
                            Total: {{ $transferTransactions->total() }} Transaksi
                        </span>
                    </div>

                    @if($transferTransactions->isEmpty())
                        <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-exchange-alt text-5xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Belum ada transaksi transfer saldo.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
                                        <th class="py-3.5 px-6">No. Invoice</th>
                                        <th class="py-3.5 px-6">Customer</th>
                                        <th class="py-3.5 px-6">Layanan & Item</th>
                                        <th class="py-3.5 px-6">Email / Tujuan</th>
                                        <th class="py-3.5 px-6">Total</th>
                                        <th class="py-3.5 px-6">Status Bayar</th>
                                        <th class="py-3.5 px-6">Tanggal</th>
                                        <th class="py-3.5 px-6 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                    @foreach($transferTransactions as $tfTrx)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                            <td class="py-4 px-6 font-mono text-xs text-amber-600 dark:text-amber-400 font-bold whitespace-nowrap">
                                                <div>{{ $tfTrx->invoice_number ?? $tfTrx->id }}</div>
                                                @php
                                                    $appRev = null;
                                                    $checkKeys = array_filter([$tfTrx->invoice_number, $tfTrx->id, 'TRX-' . $tfTrx->id]);
                                                    foreach ($checkKeys as $k) {
                                                        if (isset($reviewedMap[$k])) {
                                                            $appRev = $reviewedMap[$k];
                                                            break;
                                                        }
                                                    }
                                                @endphp
                                                @if($appRev)
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-500 border border-amber-500/20" title="{{ $appRev->review_text ?? ('Rating ' . $appRev->rating . '/5') }}">
                                                            <i class="fas fa-star text-[9px]"></i> {{ $appRev->rating }}/5 (Ada Review)
                                                        </span>
                                                        @if(!empty($appRev->review_text))
                                                            <div class="text-[10px] text-gray-400 font-normal italic mt-0.5 truncate max-w-[190px]" title="{{ $appRev->review_text }}">
                                                                "{{ Str::limit($appRev->review_text, 28) }}"
                                                            </div>
                                                        @endif
                                                    </div>
                                                @elseif(in_array(strtolower($tfTrx->status), ['success', 'paid']))
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                                            <i class="far fa-clock text-[9px]"></i> Belum Review
                                                        </span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6">
                                                @if($tfTrx->user)
                                                    <div class="font-bold text-gray-900 dark:text-white">{{ $tfTrx->user->name }}</div>
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $tfTrx->user->email }}</div>
                                                @else
                                                    <div class="font-semibold text-gray-500 dark:text-gray-400 italic">Guest</div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6">
                                                <div class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                                    <i class="fas fa-exchange-alt text-teal-500 text-xs"></i> {{ $tfTrx->game->name ?? 'Aplikasi Premium' }}
                                                </div>
                                                <div class="text-xs text-amber-600 dark:text-amber-400 font-medium">{{ $tfTrx->gameProduct->name ?? '-' }}</div>
                                            </td>
                                            <td class="py-4 px-6 font-mono text-xs text-gray-700 dark:text-gray-300">
                                                <div class="flex items-center gap-1 text-indigo-600 dark:text-indigo-400 font-semibold">
                                                    <i class="fas fa-envelope text-xs"></i> {{ $tfTrx->target_field_1 }}
                                                </div>
                                                @if($tfTrx->target_field_2)
                                                    <div class="text-gray-500 text-[11px] mt-0.5 font-sans">Request: {{ $tfTrx->target_field_2 }}</div>
                                                @endif
                                                @if(!empty($tfTrx->transfer_nominal))
                                                    <div class="text-emerald-600 dark:text-emerald-400 text-[11px] mt-0.5 font-sans font-bold">Nominal transfer: Rp{{ number_format($tfTrx->transfer_nominal, 0, ',', '.') }} • Jasa: Rp{{ number_format($tfTrx->transfer_fee, 0, ',', '.') }}</div>
                                                @endif
                                                @if(!empty($tfTrx->provider_sn))
                                                    @if(\App\Services\VipResellerService::isPendingSn($tfTrx->provider_sn))
                                                        <div class="mt-2 p-2 bg-blue-500/10 dark:bg-blue-950/40 border border-blue-400/40 dark:border-blue-700/40 rounded-xl text-[11px] text-blue-600 dark:text-blue-300 font-bold flex items-center gap-1.5 shadow-sm">
                                                            <i class="fas fa-spinner fa-spin text-xs text-blue-500"></i> Menunggu SN / Akun dari Provider...
                                                        </div>
                                                    @else
                                                        @php
                                                            $adminAcc = \App\Helpers\InvoiceHelper::parseAccountCredentials($tfTrx->provider_sn);
                                                        @endphp
                                                        <div class="mt-2 p-2.5 bg-amber-500/10 dark:bg-amber-950/60 border border-amber-400 dark:border-amber-700 rounded-xl text-xs space-y-1 shadow-sm">
                                                            <div class="font-black text-amber-800 dark:text-amber-300 text-[10px] uppercase tracking-wider flex items-center gap-1">
                                                                <i class="fas fa-key"></i> DETAIL AKUN PROVIDER:
                                                            </div>
                                                            @if($adminAcc['is_structured'] && ($adminAcc['email'] || $adminAcc['password']))
                                                                @if($adminAcc['email'])
                                                                    <div class="text-[11px] text-slate-800 dark:text-amber-100 font-mono select-all">
                                                                        <span class="font-bold text-amber-700 dark:text-amber-400">Akun:</span> {{ $adminAcc['email'] }}
                                                                    </div>
                                                                @endif
                                                                @if($adminAcc['password'])
                                                                    <div class="text-[11px] text-slate-800 dark:text-emerald-300 font-mono select-all">
                                                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">PW:</span> {{ $adminAcc['password'] }}
                                                                    </div>
                                                                @endif
                                                                @if($adminAcc['link'])
                                                                    <div class="text-[11px]">
                                                                        <a href="{{ $adminAcc['link'] }}" target="_blank" class="text-blue-600 dark:text-blue-400 hover:underline font-mono inline-flex items-center gap-1">
                                                                            <i class="fas fa-link text-[10px]"></i> {{ $adminAcc['link'] }}
                                                                        </a>
                                                                    </div>
                                                                @endif
                                                            @else
                                                                <div class="text-[11px] font-mono text-slate-800 dark:text-amber-200 break-all select-all">
                                                                    {{ $tfTrx->provider_sn }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                                Rp{{ number_format($tfTrx->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="py-4 px-6 whitespace-nowrap">
                                                @if($tfTrx->status === 'success')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                        <i class="fas fa-check-circle text-[10px]"></i> Sukses
                                                    </span>
                                                @elseif($tfTrx->status === 'processing' || $tfTrx->status === 'waiting')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                                        <i class="fas fa-spinner animate-spin text-[10px]"></i> Diproses Provider
                                                    </span>
                                                @elseif($tfTrx->status === 'refunded')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                                        <i class="fas fa-undo text-[10px]"></i> Refunded
                                                    </span>
                                                @elseif($tfTrx->status === 'pending' || $tfTrx->status === 'paid')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                        <i class="fas fa-clock text-[10px]"></i> Pending
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                                                        <i class="fas fa-times-circle text-[10px]"></i> {{ ucfirst($tfTrx->status) }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                                {{ $tfTrx->created_at->format('d M Y, H:i') }}
                                            </td>
                                            <td class="py-4 px-6 text-center whitespace-nowrap">
                                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                                    @php
                                                        $isAppManual = ($tfTrx->gameProduct && $tfTrx->gameProduct->provider === 'manual') || ($tfTrx->game && $tfTrx->game->category === 'manual');
                                                    @endphp

                                                    @if($tfTrx->status === 'pending' || $tfTrx->status === 'paid')
                                                        <!-- ACC & Auto Fulfillment -->
                                                        <form action="{{ route('admin.transactions.approve', $tfTrx->id) }}" method="POST" onsubmit="return confirm('{{ $isAppManual ? "ACC pesanan ini dan alokasikan 1 token dari stok otomatis ke customer?" : "Apakah Anda yakin ingin ACC dan proses otomatis via API VIP Reseller?" }}');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="{{ $isAppManual ? 'ACC & Berikan 1 Token dari Stok Otomatis' : 'ACC & Kirim Otomatis via API VIP Reseller' }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition cursor-pointer">
                                                                <i class="fas {{ $isAppManual ? 'fa-check-circle' : 'fa-bolt' }}"></i> {{ $isAppManual ? 'ACC (Stok)' : 'ACC (API)' }}
                                                            </button>
                                                        </form>

                                                        <!-- Manual Success -->
                                                        <form action="{{ route('admin.transactions.manual-success', $tfTrx->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan aplikasi ini Sukses Manual?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tandai Sukses Manual" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-500/10 hover:bg-blue-500/20 border border-blue-500/30 transition cursor-pointer">
                                                                <i class="fas fa-check"></i> Manual
                                                            </button>
                                                        </form>

                                                        <!-- Input Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $tfTrx->id }}'; activeSn = '{{ addslashes($tfTrx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($tfTrx->gameProduct->name ?? ($tfTrx->game->name ?? 'Aplikasi')) }}'; openSnModal = true;" title="Input Token Claude atau SN Akun" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Input Token/SN
                                                        </button>
                                                    @elseif($tfTrx->status === 'processing')
                                                        <!-- Manual Success if finished -->
                                                        <form action="{{ route('admin.transactions.manual-success', $tfTrx->id) }}" method="POST" onsubmit="return confirm('Tandai pesanan ini Sukses Manual?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tandai Sukses Manual" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                                <i class="fas fa-check-double"></i> Selesai
                                                            </button>
                                                        </form>

                                                        <!-- Input Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $tfTrx->id }}'; activeSn = '{{ addslashes($tfTrx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($tfTrx->gameProduct->name ?? ($tfTrx->game->name ?? 'Aplikasi')) }}'; openSnModal = true;" title="Input Token Claude atau SN Akun" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Input Token/SN
                                                        </button>
                                                    @else
                                                        <!-- Input / Edit Token/SN -->
                                                        <button type="button" @click="activeTrx = '{{ $tfTrx->id }}'; activeSn = '{{ addslashes($tfTrx->provider_sn ?? '') }}'; activeProduct = '{{ addslashes($tfTrx->gameProduct->name ?? ($tfTrx->game->name ?? 'Aplikasi')) }}'; openSnModal = true;" title="Input / Edit Token Claude atau SN Akun" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                            <i class="fas fa-key"></i> Edit SN
                                                        </button>
                                                    @endif

                                                    @if($isAppManual)
                                                        @if(empty($tfTrx->provider_sn))
                                                            <!-- Alokasikan dari Stok Pool Otomatis -->
                                                            <form action="{{ route('admin.transactions.sync-status', $tfTrx->id) }}" method="POST" class="inline">
                                                                @csrf
                                                                <button type="submit" title="Ambil 1 token dari Stok Pool otomatis" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                                    <i class="fas fa-boxes"></i> Ambil Stok
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @elseif(!empty($tfTrx->provider_trx_id))
                                                        <!-- Cek & Tarik Status/SN dari VIP Reseller -->
                                                        <form action="{{ route('admin.transactions.sync-status', $tfTrx->id) }}" method="POST" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tarik Status & SN Akun Terbaru dari VIP Reseller" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 hover:bg-indigo-500/20 border border-indigo-500/30 transition cursor-pointer">
                                                                <i class="fas fa-sync-alt"></i> Cek Provider
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($tfTrx->user_id && $tfTrx->status !== 'refunded')
                                                        <!-- Refund ke Saldo Akun -->
                                                        <form action="{{ route('admin.transactions.refund', $tfTrx->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin me-REFUND dana sebesar Rp{{ number_format($tfTrx->amount, 0, ',', '.') }} ke Saldo Akun {{ $tfTrx->user ? $tfTrx->user->name : 'User' }}?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Refund ke Saldo Akun User" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/80 hover:bg-amber-200 dark:hover:bg-amber-900 border border-amber-300 dark:border-amber-700 transition cursor-pointer">
                                                                <i class="fas fa-undo"></i> Refund Saldo
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($tfTrx->status !== 'refunded' && $tfTrx->status !== 'failed')
                                                        <!-- Reject / Batalkan -->
                                                        <form action="{{ route('admin.transactions.reject', $tfTrx->id) }}" method="POST" onsubmit="return confirm('Tolak/Batalkan pesanan ini?');" class="inline">
                                                            @csrf
                                                            <button type="submit" title="Tolak Pesanan" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-xl text-xs font-bold text-red-600 dark:text-red-400 bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 transition cursor-pointer">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    @endif

<button type="button" @click="activeTrx = '{{ $tfTrx->id }}'; activeProofEmail = '{{ addslashes($tfTrx->user->email ?? '') }}'; openProofModal = true;" title="Kirim gambar bukti ke email customer" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-sky-700 dark:text-sky-300 bg-sky-100 dark:bg-sky-950/80 hover:bg-sky-200 dark:hover:bg-sky-900 border border-sky-300 dark:border-sky-700 transition cursor-pointer">
                                                        <i class="fas fa-envelope-open-text"></i> Kirim Bukti
                                                    </button>
                                                    @if(!empty($tfTrx->proof_sent_at))
                                                        <span class="block w-full text-[10px] text-emerald-600 dark:text-emerald-400 font-bold mt-1">Bukti terkirim {{ \Carbon\Carbon::parse($tfTrx->proof_sent_at)->format('d M H:i') }}</span>
                                                    @endif

                                                                                                        <a href="{{ route('admin.transactions.invoice', $tfTrx->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-amber-600 dark:text-amber-400 bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/30 transition shadow-sm" title="Lihat Invoice">
                                                        <i class="fas fa-file-invoice"></i> Invoice
                                                    </a>

                                                    <!-- Delete Row -->
                                                    <form action="{{ route('admin.transactions.destroy', $tfTrx->id) }}" method="POST" onsubmit="return confirm('Hapus permanen riwayat transaksi ini?');" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus Transaksi" class="inline-flex items-center p-1.5 rounded-xl text-xs text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/50 transition cursor-pointer">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($transferTransactions->hasPages())
                            <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                                {{ $transferTransactions->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <!-- TAB 4: Pesanan CV & Resume Builder -->
            <div id="admin-section-cv" class="admin-trx-section bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl overflow-hidden transition-colors duration-200">
                <div class="px-6 py-4.5 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between bg-slate-50 dark:bg-gray-800/80">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                        <i class="fas fa-file-alt text-amber-500"></i> Daftar Pesanan Pembuatan CV & Resume Builder
                    </h2>
                    <span class="text-xs text-amber-600 dark:text-amber-400 font-bold bg-amber-500/10 px-3 py-1 rounded-full border border-amber-500/20">
                        Total: {{ $cvOrders->total() }} Pesanan
                    </span>
                </div>

                @if($cvOrders->isEmpty())
                    <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                        <i class="fas fa-file-invoice text-5xl mb-3 text-gray-300 dark:text-gray-600"></i>
                        <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Belum ada pesanan pembuatan CV yang masuk.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700/80 text-[11px] font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400 bg-gray-50/50 dark:bg-gray-800/50">
                                    <th class="py-4 px-6">Invoice</th>
                                    <th class="py-4 px-6">Pemesan & Kontak</th>
                                    <th class="py-4 px-6">Template CV</th>
                                    <th class="py-4 px-6">Tagihan</th>
                                    <th class="py-4 px-6">Tanggal</th>
                                    <th class="py-4 px-6 text-center">Status</th>
                                    <th class="py-4 px-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700/60 text-sm">
                                @foreach($cvOrders as $cvItem)
                                    <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition">
                                        <td class="py-4 px-6 font-mono font-bold text-gray-900 dark:text-white">
                                            {{ $cvItem->invoice_number ?? ('INV/CV/' . $cvItem->id) }}
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="font-bold text-gray-900 dark:text-white">{{ $cvItem->name }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $cvItem->email }}</div>
                                            @if(!empty($cvItem->phone))
                                            <div class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">{{ $cvItem->phone }}</div>
                                            @endif
                                        </td>
                                        <td class="py-4 px-6">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold text-xs border border-amber-200 dark:border-amber-800">
                                                <i class="fas fa-file-alt"></i> {{ $cvItem->template_name }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-6 font-black text-gray-900 dark:text-white">
                                            Rp{{ number_format($cvItem->price, 0, ',', '.') }}
                                        </td>
                                        <td class="py-4 px-6 text-xs text-gray-500 dark:text-gray-400">
                                            {{ \Carbon\Carbon::parse($cvItem->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        </td>
                                        <td class="py-4 px-6 text-center">
                                            @if($cvItem->status === 'PAID')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-full text-xs font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Diterima / Paid
                                                </span>
                                            @elseif($cvItem->status === 'FAILED')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-red-50 dark:bg-red-950/60 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800 rounded-full text-xs font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Ditolak
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 rounded-full text-xs font-bold animate-pulse">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Menunggu ACC
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-6 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($cvItem->status === 'PENDING')
                                                    <!-- ACC Button (Direct & Form compatible) -->
                                                    <a href="{{ route('admin.transactions.cv.approve', $cvItem->id) }}" onclick="if(typeof autoRefreshEnabled !== 'undefined') autoRefreshEnabled = false; return confirm('ACC pembayaran CV ini? Link download PDF akan langsung aktif untuk pengguna.');" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 cursor-pointer">
                                                        <i class="fas fa-check"></i> ACC Bayar
                                                    </a>
                                                    <!-- Reject Button -->
                                                    <a href="{{ route('admin.transactions.cv.reject', $cvItem->id) }}" onclick="if(typeof autoRefreshEnabled !== 'undefined') autoRefreshEnabled = false; return confirm('Tolak pesanan CV ini?');" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 cursor-pointer">
                                                        <i class="fas fa-times"></i> Tolak
                                                    </a>
                                                @endif

                                                @if($cvItem->status === 'PAID')
                                                    <!-- Download PDF for Admin -->
                                                    <a href="{{ route('cv.download', $cvItem->access_token ?? $cvItem->id) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5">
                                                        <i class="fas fa-download"></i> PDF
                                                    </a>
                                                @endif

                                                <!-- Invoice / Details Link -->
                                                <a href="{{ route('cv.checkout.show', $cvItem->access_token ?? $cvItem->id) }}" target="_blank" class="p-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 font-bold text-xs" title="Lihat Halaman Checkout / Invoice">
                                                    <i class="fas fa-external-link-alt"></i>
                                                </a>

                                                <!-- Delete Button -->
                                                <form action="{{ route('admin.transactions.cv.destroy', $cvItem->id) }}" method="POST" onsubmit="return confirm('Hapus data pesanan CV ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-2 rounded-xl bg-red-50 hover:bg-red-100 dark:bg-red-950/40 text-red-600 dark:text-red-400 font-bold text-xs cursor-pointer" title="Hapus Data">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($cvOrders->hasPages())
                        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                            {{ $cvOrders->links() }}
                        </div>
                    @endif
                @endif
            </div>

            <!-- TAB 4: Isi Saldo User (Deposits) -->
            <div id="admin-section-deposit" class="admin-trx-section bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-sm dark:shadow-2xl overflow-hidden transition-colors duration-200">
                <div class="px-6 py-4.5 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between bg-slate-50 dark:bg-gray-800/80">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                        <i class="fas fa-wallet text-emerald-500"></i> Daftar Permintaan Isi Saldo (Deposit) User
                    </h2>
                    <span class="text-xs text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-500/10 px-3 py-1 rounded-full border border-emerald-500/20">
                        Total: {{ $deposits->total() }} Transaksi
                    </span>
                </div>

                @if($deposits->isEmpty())
                    <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                        <i class="fas fa-wallet text-5xl mb-3 text-gray-300 dark:text-gray-600"></i>
                        <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Belum ada transaksi pengisian saldo akun.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 dark:bg-gray-800/80 text-gray-500 dark:text-gray-400 text-xs font-bold uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="py-4 px-6">ID Deposit</th>
                                    <th class="py-4 px-6">Pengguna</th>
                                    <th class="py-4 px-6">Nominal Saldo</th>
                                    <th class="py-4 px-6">Metode</th>
                                    <th class="py-4 px-6">Status</th>
                                    <th class="py-4 px-6">Waktu</th>
                                    <th class="py-4 px-6 text-right">Aksi Super Admin</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 font-medium">
                                @foreach($deposits as $dep)
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-gray-700/40 transition-colors">
                                        <td class="py-4 px-6 font-mono font-bold text-gray-900 dark:text-white">
                                            {{ $dep->id }}
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="font-bold text-gray-900 dark:text-white">{{ $dep->user->name ?? 'User #' . $dep->user_id }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $dep->user->email ?? '-' }}</div>
                                        </td>
                                        <td class="py-4 px-6 font-black text-emerald-600 dark:text-emerald-400 font-mono text-base">
                                            Rp{{ number_format($dep->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-4 px-6 uppercase font-bold text-xs text-gray-600 dark:text-gray-300">
                                            {{ $dep->payment_method }}
                                        </td>
                                        <td class="py-4 px-6">
                                            @if($dep->status === 'success' || $dep->status === 'paid')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                                                    <i class="fas fa-check-circle text-[10px]"></i> Sukses Masuk
                                                </span>
                                            @elseif($dep->status === 'pending')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                    <i class="fas fa-clock text-[10px] animate-spin"></i> Menunggu Bayar
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-gray-500/10 text-gray-600 dark:text-gray-400 border border-gray-500/20">
                                                    {{ ucfirst($dep->status) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-6 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $dep->created_at->format('d M Y, H:i') }}
                                        </td>
                                        <td class="py-4 px-6 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($dep->status === 'pending')
                                                    <!-- ACC Deposit Button -->
                                                    <form action="{{ route('admin.deposits.approve', $dep->id) }}" method="POST" onsubmit="return confirm('Setujui permintaan deposit ini? Saldo akun pengguna akan otomatis bertambah.');">
                                                        @csrf
                                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md transition cursor-pointer" title="ACC Saldo Masuk">
                                                            <i class="fas fa-check text-xs"></i> ACC Deposit
                                                        </button>
                                                    </form>

                                                    <!-- Batalkan Button -->
                                                    <form action="{{ route('admin.deposits.cancel', $dep->id) }}" method="POST" onsubmit="return confirm('Batalkan permintaan deposit ini?');">
                                                        @csrf
                                                        <button type="submit" class="p-2 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-600 dark:text-amber-400 border border-amber-500/20 font-bold text-xs transition cursor-pointer" title="Batalkan">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <!-- Delete Button -->
                                                <form action="{{ route('admin.deposits.destroy', $dep->id) }}" method="POST" onsubmit="return confirm('Hapus data deposit ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-2 rounded-xl bg-red-500/10 hover:bg-red-500/20 text-red-600 dark:text-red-400 border border-red-500/20 font-bold text-xs transition cursor-pointer" title="Hapus Data">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($deposits->hasPages())
                        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                            {{ $deposits->links() }}
                        </div>
                    @endif
                @endif
            </div>

        </div>

        <!-- Modal Kirim Bukti ke Email Customer -->
        <div x-show="openProofModal"
             x-cloak
             id="admin-proof-modal"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">

            <div @click.away="openProofModal = false"
                 class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl border border-gray-200 dark:border-gray-700 w-full max-w-lg p-6 sm:p-8 space-y-5">

                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <h3 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fas fa-envelope-open-text text-sky-500"></i> Kirim Bukti ke Email Customer
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pesanan: <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400" x-text="'#' + activeTrx"></span></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Email tujuan: <span class="font-bold text-gray-700 dark:text-gray-200" x-text="activeProofEmail || 'tidak ada email'"></span></p>
                    </div>
                    <button type="button" @click="openProofModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-lg cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="'/admin/transactions/' + activeTrx + '/send-proof'" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Gambar Bukti (JPG / PNG / WebP, maks 5MB):
                        </label>
                        <input type="file" name="proof_image" accept="image/*" required class="w-full p-3 rounded-xl border border-gray-300 dark:border-gray-700 bg-slate-50 dark:bg-gray-900 text-sm text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-sky-500">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Contoh: screenshot bukti transfer ke nomor tujuan customer. Gambar dikirim sebagai lampiran email.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Catatan untuk Customer (opsional):
                        </label>
                        <textarea name="note" rows="2" maxlength="1000" class="w-full p-3 rounded-xl border border-gray-300 dark:border-gray-700 bg-slate-50 dark:bg-gray-900 text-sm text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-sky-500" placeholder="Contoh: Transfer sudah dikirim, silakan cek saldo Anda."></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" @click="openProofModal = false" class="px-4 py-2.5 rounded-xl text-sm font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-sky-600 hover:bg-sky-700 transition cursor-pointer">
                            <i class="fas fa-paper-plane mr-1"></i> Kirim Email
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Input Token / SN -->
        <div x-show="openSnModal" 
             x-cloak 
             id="admin-sn-modal"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            
            <div @click.away="openSnModal = false" 
                 class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl border border-gray-200 dark:border-gray-700 w-full max-w-lg p-6 sm:p-8 space-y-5">
                
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <h3 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fas fa-key text-emerald-500"></i> Input Token / Serial Number (SN)
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pesanan: <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400" x-text="'#' + activeTrx"></span> (<span x-text="activeProduct"></span>)</p>
                    </div>
                    <button type="button" @click="openSnModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-lg cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="'/admin/transactions/' + activeTrx + '/update-sn'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Masukkan Token / Kunci Akses / SN:
                        </label>
                        <textarea name="provider_sn" x-model="activeSn" rows="3" class="w-full p-3 rounded-xl border border-gray-300 dark:border-gray-700 bg-slate-50 dark:bg-gray-900 text-emerald-600 dark:text-emerald-400 font-mono text-xs focus:ring-2 focus:ring-emerald-500" placeholder="Paste Token Claude (sk-...) atau Serial Number di sini..."></textarea>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            💡 Khusus Claude AI: Cukup paste token API Claude saja, sistem otomatis merangkainya menjadi 3 baris perintah PowerShell siap pakai beserta tutorial untuk customer di invoice!
                        </p>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="openSnModal = false" class="px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-md transition flex items-center gap-1.5 text-xs cursor-pointer">
                            <i class="fas fa-paper-plane"></i> Simpan & Kirim ke Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Input SN Barang Keranjang -->
        <div x-show="openCartSnModal"
             x-cloak
             id="admin-cart-sn-modal"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">

            <div @click.away="openCartSnModal = false"
                 class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl border border-gray-200 dark:border-gray-700 w-full max-w-lg p-6 sm:p-8 space-y-5">

                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <h3 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fas fa-key text-emerald-500"></i> Input SN Barang Keranjang
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Barang: <span class="font-bold text-gray-700 dark:text-gray-200" x-text="activeCartProduct"></span></p>
                    </div>
                    <button type="button" @click="openCartSnModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-lg cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="'/admin/transactions/cart-item/' + activeCartItem + '/sn'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Masukkan Token / Kunci Akses / SN:
                        </label>
                        <textarea name="sn" rows="3" maxlength="1000" required class="w-full p-3 rounded-xl border border-gray-300 dark:border-gray-700 bg-slate-50 dark:bg-gray-900 text-emerald-600 dark:text-emerald-400 font-mono text-xs focus:ring-2 focus:ring-emerald-500" placeholder="Paste Token atau Serial Number barang ini di sini..."></textarea>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            Barang ini akan ditandai sukses dan SN-nya langsung tampil di invoice pembeli. Barang lain dalam keranjang yang sama tidak terpengaruh.
                        </p>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="openCartSnModal = false" class="px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-md transition flex items-center gap-1.5 text-xs cursor-pointer">
                            <i class="fas fa-paper-plane"></i> Simpan & Kirim ke Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // 1. Tab Switcher with LocalStorage Memory
        function filterAdminTrxTab(tabName) {
            localStorage.setItem('totap_admin_trx_tab', tabName);
            const sections = document.querySelectorAll('.admin-trx-section');
            const allBtns = document.querySelectorAll('.admin-tab-btn');
            
            allBtns.forEach(btn => {
                btn.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white flex items-center gap-2 cursor-pointer';
            });

            const secSoft = document.getElementById('admin-section-software');
            const secTop = document.getElementById('admin-section-topup');
            const secApp = document.getElementById('admin-section-app');
            const secCv = document.getElementById('admin-section-cv');
            const secDep = document.getElementById('admin-section-deposit');
            const secTf = document.getElementById('admin-section-transfer');
            const secCart = document.getElementById('admin-section-cart');

            if (tabName === 'all') {
                sections.forEach(s => s.classList.remove('hidden'));
                const b = document.getElementById('admin-tab-all');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-indigo-600 text-white shadow-md cursor-pointer';
            } else if (tabName === 'software') {
                if (secSoft) secSoft.classList.remove('hidden');
                if (secTop) secTop.classList.add('hidden');
                if (secApp) secApp.classList.add('hidden');
                if (secCv) secCv.classList.add('hidden');
                if (secDep) secDep.classList.add('hidden');
                if (secTf) secTf.classList.add('hidden');
                if (secCart) secCart.classList.add('hidden');
                const b = document.getElementById('admin-tab-software');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-blue-600 text-white shadow-md flex items-center gap-2 cursor-pointer';
            } else if (tabName === 'topup') {
                if (secSoft) secSoft.classList.add('hidden');
                if (secTop) secTop.classList.remove('hidden');
                if (secApp) secApp.classList.add('hidden');
                if (secCv) secCv.classList.add('hidden');
                if (secDep) secDep.classList.add('hidden');
                if (secTf) secTf.classList.add('hidden');
                if (secCart) secCart.classList.add('hidden');
                const b = document.getElementById('admin-tab-topup');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-purple-600 text-white shadow-md flex items-center gap-2 cursor-pointer';
            } else if (tabName === 'app') {
                if (secSoft) secSoft.classList.add('hidden');
                if (secTop) secTop.classList.add('hidden');
                if (secApp) secApp.classList.remove('hidden');
                if (secCv) secCv.classList.add('hidden');
                if (secDep) secDep.classList.add('hidden');
                if (secTf) secTf.classList.add('hidden');
                if (secCart) secCart.classList.add('hidden');
                const b = document.getElementById('admin-tab-app');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-amber-600 text-white shadow-md flex items-center gap-2 cursor-pointer';
            } else if (tabName === 'cart') {
                if (secSoft) secSoft.classList.add('hidden');
                if (secTop) secTop.classList.add('hidden');
                if (secApp) secApp.classList.add('hidden');
                if (secCv) secCv.classList.add('hidden');
                if (secDep) secDep.classList.add('hidden');
                if (secTf) secTf.classList.add('hidden');
                if (secCart) secCart.classList.remove('hidden');
                const b = document.getElementById('admin-tab-cart');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-indigo-600 text-white shadow-md flex items-center gap-2 cursor-pointer';
            } else if (tabName === 'cv') {
                if (secSoft) secSoft.classList.add('hidden');
                if (secTop) secTop.classList.add('hidden');
                if (secApp) secApp.classList.add('hidden');
                if (secCv) secCv.classList.remove('hidden');
                if (secDep) secDep.classList.add('hidden');
                if (secTf) secTf.classList.add('hidden');
                if (secCart) secCart.classList.add('hidden');
                const b = document.getElementById('admin-tab-cv');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-orange-600 text-white shadow-md flex items-center gap-2 cursor-pointer';
            } else if (tabName === 'transfer') {
                if (secSoft) secSoft.classList.add('hidden');
                if (secTop) secTop.classList.add('hidden');
                if (secApp) secApp.classList.add('hidden');
                if (secCv) secCv.classList.add('hidden');
                if (secDep) secDep.classList.add('hidden');
                if (secTf) secTf.classList.remove('hidden');
                if (secCart) secCart.classList.add('hidden');
                const b = document.getElementById('admin-tab-transfer');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-teal-600 text-white shadow-md flex items-center gap-2 cursor-pointer';
            } else if (tabName === 'deposit') {
                if (secSoft) secSoft.classList.add('hidden');
                if (secTop) secTop.classList.add('hidden');
                if (secApp) secApp.classList.add('hidden');
                if (secCv) secCv.classList.add('hidden');
                if (secDep) secDep.classList.remove('hidden');
                if (secCart) secCart.classList.add('hidden');
                const b = document.getElementById('admin-tab-deposit');
                if (b) b.className = 'admin-tab-btn px-5 py-2.5 rounded-xl font-bold text-sm transition bg-emerald-600 text-white shadow-md flex items-center gap-2 cursor-pointer';
            }
        }

        // Restore active tab on load
        document.addEventListener('DOMContentLoaded', () => {
            const savedTab = localStorage.getItem('totap_admin_trx_tab') || 'all';
            filterAdminTrxTab(savedTab);
        });

        // 2. Real-Time Auto-Refresh Engine (10 Seconds Interval)
        let autoRefreshEnabled = true;
        let countdown = 10;
        const countdownEl = document.getElementById('autorefresh-countdown');
        const textEl = document.getElementById('autorefresh-text');
        const dotEl = document.getElementById('autorefresh-dot');
        const btnEl = document.getElementById('toggle-autorefresh-btn');

        function updateBadge() {
            if (autoRefreshEnabled) {
                if (countdownEl) countdownEl.innerText = countdown;
                if (textEl) textEl.innerHTML = `Auto-Refresh: ON (<span id="autorefresh-countdown">${countdown}</span>s)`;
                if (dotEl) dotEl.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse';
                if (btnEl) btnEl.className = 'px-4 py-2.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/60 border border-emerald-200 dark:border-emerald-800 text-sm font-bold text-emerald-700 dark:text-emerald-300 shadow-sm flex items-center gap-2 cursor-pointer transition';
            } else {
                if (textEl) textEl.innerText = 'Auto-Refresh: PAUSED';
                if (dotEl) dotEl.className = 'w-2.5 h-2.5 rounded-full bg-gray-400';
                if (btnEl) btnEl.className = 'px-4 py-2.5 rounded-2xl bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-sm font-bold text-gray-500 dark:text-gray-400 shadow-sm flex items-center gap-2 cursor-pointer transition';
            }
        }

        function toggleAutoRefresh() {
            autoRefreshEnabled = !autoRefreshEnabled;
            countdown = 10;
            updateBadge();
        }

        setInterval(() => {
            if (!autoRefreshEnabled) return;
            
            // Check if user is actively typing in a search/filter input or modal is open
            const modalEl = document.getElementById('admin-sn-modal');
            if (modalEl && modalEl.offsetParent !== null) {
                return; // Pause reload while modal is open
            }

            const activeInput = document.activeElement;
            if (activeInput && (activeInput.tagName === 'INPUT' || activeInput.tagName === 'TEXTAREA')) {
                return; // Pause reload while typing
            }

            countdown--;
            if (countdown <= 0) {
                window.location.reload();
            } else {
                updateBadge();
            }
        }, 1000);
    </script>
</x-app-layout>
