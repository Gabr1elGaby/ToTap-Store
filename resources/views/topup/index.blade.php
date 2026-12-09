<x-app-layout>
    <x-slot name="pageTitle">Pusat Top Up Game Murah & Legal 24 Jam - ToTap Store</x-slot>
    <x-slot name="metaDescription">Pusat top up game online termurah dan tercepat di Indonesia. Beli Diamond Mobile Legends, Free Fire, Valorant, UC PUBG Mobile, Roblox otomatis 24 jam via QRIS di ToTap Store.</x-slot>
    <x-slot name="metaKeywords">top up game murah, top up mobile legends murah diamond, top up ff murah, voucher game murah, totap store</x-slot>
    <div class="py-12 bg-slate-50 dark:bg-gray-900 min-h-screen transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Back Button -->
            <div class="pt-2 sm:pt-4 mb-8">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white rounded-xl border border-gray-300 dark:border-gray-700 transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Kembali
                </a>
            </div>

            <div class="text-center mb-12">
                <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white mb-4" style="font-family: 'Righteous', cursive; letter-spacing: 2px;">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-indigo-600 dark:from-blue-400 dark:to-indigo-400">GAMING</span> CENTER
                </h1>
                <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">Top up otomatis 24 jam untuk berbagai game favorit Anda. Pilih game di bawah ini untuk melihat paket yang tersedia.</p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-6">
                @php
                    $activeGames = \App\Models\Game::where('is_active', true)
                        ->where(function($q) {
                            $q->whereNull('category')
                              ->orWhereNotIn('category', ['Aplikasi Premium', 'App & Entertainment', 'Transfer Saldo']);
                        })
                        ->orderBy('name', 'asc')
                        ->get();
                @endphp
                @php $sitePromoPct = (int) floor(\App\Helpers\PromoHelper::maxPromoPercentForCategory('games')); @endphp
                @foreach($activeGames as $game)
                @php
                    $itemCount = $game->products()->where('status', 'available')->count();
                    $isAvailable = $itemCount > 0;
                    $promoProduct = $isAvailable ? $game->products()->where('is_promo', true)->where('status', 'available')->where('price_normal', '>', 0)->orderByRaw('((price_normal - price_sell) / price_normal) DESC')->first() : null;
                    $maxDiscount = 0;
                    if ($promoProduct) {
                        $maxDiscount = floor((($promoProduct->price_normal - $promoProduct->price_sell) / $promoProduct->price_normal) * 100);
                    }
                    $maxDiscount = max($maxDiscount, $sitePromoPct);
                @endphp
                <a href="{{ route('topup.show', $game->slug) }}" class="relative block bg-white dark:bg-gray-800 border {{ $isAvailable ? 'border-gray-200 dark:border-gray-700 hover:border-blue-500' : 'border-red-500/40 dark:border-red-500/40' }} rounded-2xl shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden group">
                    @if(!$isAvailable)
                        <div class="absolute top-3 left-3 bg-red-600 text-white text-[10px] font-black px-2.5 py-1 rounded-lg uppercase tracking-wider z-20 shadow-md flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                            KOSONG
                        </div>
                    @elseif($maxDiscount > 0)
                        <!-- BADGE PROMO RIBBON -->
                        <div class="absolute top-5 -right-10 w-40 transform rotate-45 bg-gradient-to-r from-red-600 to-rose-500 text-white text-[10px] font-extrabold py-1 text-center shadow-md z-20 animate-pulse tracking-wider">
                            DISKON {{ $maxDiscount }}%
                        </div>
                    @endif
                    <div class="w-full h-48 relative overflow-hidden bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                        @if(!empty($game->thumbnail))
                            <img src="{{ $game->thumbnail }}" alt="{{ $game->name }}" @if($loop->first) loading="eager" fetchpriority="high" @else loading="lazy" @endif decoding="async" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-300 {{ !$isAvailable ? 'grayscale-[40%] opacity-80' : '' }}" onerror="this.classList.add('hidden')">
                        @endif
                        <div class="absolute inset-0 w-full h-full bg-gradient-to-br from-indigo-600 to-slate-900 flex flex-col items-center justify-center text-white p-4 shadow-inner {{ !empty($game->thumbnail) ? 'hidden' : '' }}">
                            <span class="text-3xl mb-1">🎮</span>
                            <span class="font-black text-sm tracking-wider uppercase text-center">{{ $game->name }}</span>
                        </div>
                        @if(!$isAvailable)
                            <div class="absolute inset-0 bg-black/40 backdrop-blur-[1px] flex items-center justify-center z-10">
                                <span class="px-3.5 py-1.5 bg-red-600/90 text-white text-xs font-black rounded-xl uppercase tracking-widest shadow-xl border border-white/20">
                                    STOK KOSONG
                                </span>
                            </div>
                        @endif
                    </div>
                    <div class="p-4 text-center bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700">
                        <h3 class="font-bold text-gray-900 dark:text-white truncate" style="font-family: 'Orbitron', sans-serif; font-size: 13px; letter-spacing: 0.5px; text-transform: uppercase;">{{ $game->name }}</h3>
                        @if($isAvailable)
                            <p class="text-xs text-blue-600 dark:text-blue-400 font-bold mt-1 tracking-wide">BELI SEKARANG</p>
                        @else
                            <p class="text-xs text-red-500 dark:text-red-400 font-black mt-1 tracking-wider uppercase">KOSONG</p>
                        @endif
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
