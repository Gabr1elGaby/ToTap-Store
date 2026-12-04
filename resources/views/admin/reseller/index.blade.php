<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-xl text-gray-800 dark:text-gray-200 leading-tight flex items-center gap-2">
                <span class="text-2xl">🤝</span> {{ __('Program Reseller') }}
            </h2>
            <a href="{{ route('reseller.index') }}" target="_blank" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Lihat Halaman Reseller →</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 px-5 py-3.5 text-sm font-semibold">{{ session('success') }}</div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                    <div class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-1">Total Reseller Terdaftar</div>
                    <div class="text-3xl font-black text-gray-800 dark:text-white">{{ $totalResellers }}</div>
                </div>
                <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5">
                    <div class="text-sm font-bold text-gray-500 dark:text-gray-400 mb-1">Total Komisi Sudah Dibagikan</div>
                    <div class="text-3xl font-black text-gray-800 dark:text-white">Rp {{ number_format($totalCommissionAll, 0, ',', '.') }}</div>
                </div>
            </div>

            {{-- Pengaturan Komisi --}}
            <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6">
                <h3 class="font-black text-gray-800 dark:text-white mb-1">Pengaturan Komisi Reseller</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">Komisi dihitung dari harga produk setelah promo (tidak termasuk Biaya QRIS) dan otomatis masuk ke Saldo Akun reseller saat pesanan pembeli berstatus sukses. Isi 0 untuk kategori yang tidak diberi komisi.</p>
                <form method="POST" action="{{ route('admin.reseller.settings') }}" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
                        @foreach($categories as $code => $label)
                            <div>
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5">{{ $label }} (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="percents[{{ $code }}]" value="{{ $settings['percents'][$code] ?? 0 }}" required
                                    class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                        @endforeach
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5">Link Grup WhatsApp Reseller (opsional)</label>
                        <input type="text" name="reseller_wa_group" value="{{ $settings['wa_group'] }}" placeholder="https://chat.whatsapp.com/..."
                            class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <p class="text-[11px] text-gray-400 mt-1">Tombol Join Grup di dasbor reseller hanya tampil bila link ini diisi.</p>
                    </div>
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="reseller_active" value="1" {{ $settings['active'] ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-200">Program reseller aktif</span>
                    </label>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-sm shadow-md transition cursor-pointer">Simpan Pengaturan</button>
                </form>
            </div>

            {{-- Daftar Reseller --}}
            <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6 overflow-x-auto">
                <h3 class="font-black text-gray-800 dark:text-white mb-4">Daftar Reseller</h3>
                <table class="w-full text-sm min-w-[720px]">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <th class="py-2.5 pr-3">Reseller</th>
                            <th class="py-2.5 pr-3">Kode Referral</th>
                            <th class="py-2.5 pr-3">Bergabung</th>
                            <th class="py-2.5 pr-3 text-right">Transaksi</th>
                            <th class="py-2.5 pr-3 text-right">Total Komisi</th>
                            <th class="py-2.5 pr-3">Status</th>
                            <th class="py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($resellers as $r)
                            <tr class="border-b border-gray-50 dark:border-gray-700/60">
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-gray-800 dark:text-gray-100">{{ $r->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $r->email }}</div>
                                </td>
                                <td class="py-3 pr-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ $r->referral_code }}</td>
                                <td class="py-3 pr-3 text-gray-500 dark:text-gray-400">{{ $r->reseller_joined_at ? $r->reseller_joined_at->format('d M Y') : '-' }}</td>
                                <td class="py-3 pr-3 text-right font-bold text-gray-700 dark:text-gray-200">{{ $r->attributed_transactions ?? 0 }}</td>
                                <td class="py-3 pr-3 text-right font-bold text-gray-700 dark:text-gray-200">Rp {{ number_format((int) ($r->total_commission ?? 0), 0, ',', '.') }}</td>
                                <td class="py-3 pr-3"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">Aktif</span></td>
                                <td class="py-3">
                                    <form method="POST" action="{{ route('admin.reseller.toggle', $r->id) }}" onsubmit="return confirm('Nonaktifkan reseller {{ $r->name }}? Komisinya berhenti, kode referralnya tidak lagi berlaku.');">
                                        @csrf
                                        <button type="submit" class="text-xs font-bold text-red-500 hover:text-red-600 cursor-pointer">Nonaktifkan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-6 text-center text-gray-400">Belum ada reseller terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $resellers->links() }}</div>
            </div>

            {{-- Komisi Terbaru --}}
            <div class="rounded-3xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 shadow-sm p-5 sm:p-6 overflow-x-auto">
                <h3 class="font-black text-gray-800 dark:text-white mb-4">Komisi Terbaru</h3>
                <table class="w-full text-sm min-w-[720px]">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <th class="py-2.5 pr-3">Tanggal</th>
                            <th class="py-2.5 pr-3">Reseller</th>
                            <th class="py-2.5 pr-3">Produk</th>
                            <th class="py-2.5 pr-3">Transaksi</th>
                            <th class="py-2.5 pr-3 text-right">Dasar</th>
                            <th class="py-2.5 pr-3 text-right">%</th>
                            <th class="py-2.5 text-right">Komisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentCommissions as $c)
                            <tr class="border-b border-gray-50 dark:border-gray-700/60">
                                <td class="py-3 pr-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $c->created_at->format('d M Y H:i') }}</td>
                                <td class="py-3 pr-3 font-bold text-gray-800 dark:text-gray-100">{{ $c->reseller->name ?? '-' }}</td>
                                <td class="py-3 pr-3 text-gray-600 dark:text-gray-300">{{ $c->product_name }}</td>
                                <td class="py-3 pr-3 text-xs text-gray-400">{{ $c->transaction_id }}</td>
                                <td class="py-3 pr-3 text-right text-gray-600 dark:text-gray-300">Rp {{ number_format($c->base_amount, 0, ',', '.') }}</td>
                                <td class="py-3 pr-3 text-right text-gray-600 dark:text-gray-300">{{ rtrim(rtrim(number_format((float) $c->percent, 2, ',', '.'), '0'), ',') }}%</td>
                                <td class="py-3 text-right font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($c->commission_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-6 text-center text-gray-400">Belum ada komisi yang dibagikan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</x-app-layout>
