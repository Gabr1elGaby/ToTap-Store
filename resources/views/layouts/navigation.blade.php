<style>
    .nav-item-glow {
        border-bottom: 2px solid transparent;
        transition: all 0.3s ease;
    }
    .nav-item-glow:hover {
        color: #3B82F6 !important;
        border-bottom-color: #3B82F6 !important;
    }
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }
    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    /* Sidebar kiri untuk superadmin di semua halaman, layar desktop saja
       (lg ke atas). Di bawah lg tidak tampil sama sekali, navbar atas
       tetap seperti semula. Pelanggan dan pengunjung tidak terpengaruh. */
    .admin-sidebar { display: none; }
    @media (min-width: 1024px) {
        .admin-sidebar {
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 240px;
            z-index: 40;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            padding: 20px 12px;
            overflow-y: auto;
        }
        .admin-sidebar-logo {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 12px 16px;
            text-decoration: none;
        }
        .admin-sidebar-logo img {
            height: 44px;
            width: auto;
            object-fit: contain;
        }
        .admin-sidebar-logo-text {
            font-family: 'Righteous', cursive;
            font-size: 17px;
            letter-spacing: 0.08em;
            white-space: nowrap;
            color: #111827;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        .admin-sidebar-title {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #9ca3af;
            padding: 0 12px 12px;
        }
        .admin-sidebar-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .admin-sidebar-link:hover {
            background: #eef2ff;
            color: #4f46e5;
        }
        .admin-sidebar-link.active {
            background: #4f46e5;
            color: #ffffff;
        }
        .admin-sidebar-link.active i { color: #ffffff !important; }
        .admin-sidebar-link i { width: 18px; text-align: center; flex-shrink: 0; }
        /* Untuk superadmin desktop logo dan tautan menu atas disembunyikan
           di semua halaman (sudah pindah ke sidebar), bar atas tinggal
           ramping berisi keranjang dan menu akun. */
        .admin-hide-lg { display: none !important; }
        .admin-topbar-inner { max-width: none !important; }
    }
</style>
@php
    $isSuperAdmin = Auth::check() && Auth::user()->role === 'superadmin';
@endphp

@if($isSuperAdmin)
    {{-- Konten semua halaman bergeser ke kanan selebar sidebar untuk
         superadmin desktop, termasuk halaman mandiri (beranda, artikel,
         produk) yang tidak memakai layout app. Sidebar-nya sendiri
         position:fixed di kiri, jadi tidak ikut bergeser. --}}
    <style>
        @media (min-width: 1024px) {
            body { padding-left: 240px; }
        }
    </style>

    {{-- Sidebar kiri superadmin desktop (lg ke atas) di semua halaman.
         Di layar kecil tidak tampil; menu tetap lewat navbar atas. --}}
    <aside class="admin-sidebar">
        <a href="/" class="admin-sidebar-logo">
            <picture>@if(file_exists(base_path('images/logo-totap-v2.webp')))<source srcset="{{ asset('images/logo-totap-v2.webp') }}" type="image/webp">@endif<img src="{{ asset('images/logo-totap-v2.png') }}" width="189" height="204" alt="Logo ToTap Store"></picture>
            <span class="admin-sidebar-logo-text">TOTAP STORE</span>
        </a>
        <div class="admin-sidebar-title">Panel Admin</div>
        @php
            $adminMenuItems = [
                ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-line', 'color' => '#6366f1'],
                ['route' => 'admin.products.index', 'pattern' => 'admin.products.*', 'label' => 'Products', 'icon' => 'fa-boxes', 'color' => '#3b82f6'],
                ['route' => 'admin.games.index', 'pattern' => 'admin.games.*', 'label' => 'Top Up & App', 'icon' => 'fa-gamepad', 'color' => '#a855f7'],
                ['route' => 'admin.plans.index', 'pattern' => 'admin.plans.*', 'label' => 'Plans', 'icon' => 'fa-tags', 'color' => '#22c55e'],
                ['route' => 'admin.transactions.index', 'pattern' => 'admin.transactions.*', 'label' => 'Transaksi', 'icon' => 'fa-receipt', 'color' => '#eab308'],
                ['route' => 'admin.promos.index', 'pattern' => 'admin.promos.*', 'label' => 'Diskon & Promo', 'icon' => 'fa-gift', 'color' => '#ec4899'],
                ['route' => 'admin.reviews.index', 'pattern' => 'admin.reviews.*', 'label' => 'Ulasan', 'icon' => 'fa-star', 'color' => '#f59e0b'],
                ['route' => 'admin.reseller.index', 'pattern' => 'admin.reseller.*', 'label' => 'Reseller', 'icon' => 'fa-handshake', 'color' => '#0ea5e9'],
                ['route' => 'admin.broadcast.index', 'pattern' => 'admin.broadcast.*', 'label' => 'Broadcast Email', 'icon' => 'fa-bullhorn', 'color' => '#6366f1'],
                ['route' => 'admin.articles.index', 'pattern' => 'admin.articles.*', 'label' => 'Artikel', 'icon' => 'fa-newspaper', 'color' => '#10b981'],
            ];
        @endphp
        @foreach($adminMenuItems as $item)
            <a href="{{ route($item['route']) }}"
               class="admin-sidebar-link {{ request()->routeIs($item['pattern']) ? 'active' : '' }}">
                <i class="fas {{ $item['icon'] }}" style="color: {{ $item['color'] }};"></i>
                <span>{{ __($item['label']) }}</span>
            </a>
        @endforeach
    </aside>
@endif

<nav x-data="{ open: false }"
     class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 sticky top-0 z-50 transition-colors duration-200">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 {{ $isSuperAdmin ? 'admin-topbar-inner' : '' }}">
        <div class="flex justify-between h-16">
            <div class="flex items-center min-w-0">
                <!-- Logo -->
                <div class="shrink-0 flex items-center {{ $isSuperAdmin ? 'admin-hide-lg' : '' }}">
                    <a href="/" class="no-underline">
                        <div class="flex items-center gap-2">
                            <picture>@if(file_exists(base_path('images/logo-totap-v2.webp')))<source srcset="{{ asset('images/logo-totap-v2.webp') }}" type="image/webp">@elseif(file_exists(base_path('images/logo-totap-v2-mobile.webp')))<source media="(max-width: 767px)" srcset="{{ asset('images/logo-totap-v2-mobile.webp') }}" type="image/webp">@endif<img src="{{ asset('images/logo-totap-v2.png') }}" width="189" height="204" class="h-10 w-auto object-contain drop-shadow-md" alt="Logo"></picture>
                            <span class="hidden xl:inline text-xl text-gray-900 dark:text-white tracking-widest whitespace-nowrap" style="font-family: 'Righteous', cursive; text-shadow: 1px 1px 2px rgba(0,0,0,0.2);">TOTAP STORE</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Links (Super Admin Only) -->
                @if(Auth::check() && Auth::user()->role === 'superadmin')
                <div class="hidden space-x-3 xl:space-x-5 sm:-my-px sm:ms-6 sm:flex overflow-x-auto min-w-0 no-scrollbar {{ $isSuperAdmin ? 'admin-hide-lg' : '' }}">
                    <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.products.index')" :active="request()->routeIs('admin.products.*')">
                        {{ __('Products') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.games.index')" :active="request()->routeIs('admin.games.*')">
                        {{ __('Top Up & App') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.plans.index')" :active="request()->routeIs('admin.plans.*')">
                        {{ __('Plans') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.transactions.index')" :active="request()->routeIs('admin.transactions.*')">
                        {{ __('Transaksi') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.promos.index')" :active="request()->routeIs('admin.promos.*')">
                        <span class="mr-1 text-pink-500">🎁</span> {{ __('Diskon & Promo') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.reviews.index')" :active="request()->routeIs('admin.reviews.*')">
                        <span class="mr-1 text-amber-400">⭐</span> {{ __('Ulasan') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.reseller.index')" :active="request()->routeIs('admin.reseller.*')">
                        <span class="mr-1 text-sky-500">🤝</span> {{ __('Reseller') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.broadcast.index')" :active="request()->routeIs('admin.broadcast.*')">
                        <span class="mr-1 text-indigo-500">📣</span> {{ __('Broadcast Email') }}
                    </x-nav-link>
                    <x-nav-link :href="route('admin.articles.index')" :active="request()->routeIs('admin.articles.*')">
                        <span class="mr-1 text-emerald-400">📝</span> {{ __('Artikel') }}
                    </x-nav-link>
                </div>
                @endif
            </div>

            <!-- Desktop Right Actions (Auth Dropdown/Buttons) -->
            <div class="hidden sm:flex sm:items-center sm:gap-4 sm:ms-6 shrink-0">
                {{-- Keranjang belanja (sesi browser) --}}
                <a href="{{ route('cart.index') }}" title="Keranjang Belanja"
                   style="position:relative;display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:12px;border:1px solid #d1d5db;color:#374151;text-decoration:none;">
                    <i class="fas fa-cart-shopping"></i>
                    @php $cartCount = count(session('cart_items', [])); @endphp
                    @if($cartCount > 0)
                        <span style="position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;padding:0 4px;border-radius:9999px;background:#4f46e5;color:#ffffff;font-size:10px;font-weight:800;display:flex;align-items:center;justify-content:center;">{{ $cartCount }}</span>
                    @endif
                </a>
                

                @auth
                <div class="relative ml-2" id="user-menu-dropdown-wrapper">
                    <button type="button" 
                            onclick="toggleUserDropdownMenu(event)" 
                            class="inline-flex items-center px-3.5 py-2 border border-gray-300 dark:border-gray-700 text-sm leading-4 font-bold rounded-xl text-gray-800 dark:text-white bg-white dark:bg-gray-800 hover:text-indigo-600 dark:hover:text-blue-400 focus:outline-none transition ease-in-out duration-150 shadow-sm cursor-pointer">
                        <div>{{ Auth::user()->name }}</div>

                        <div class="ms-1.5">
                            <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </button>

                    <div id="user-menu-dropdown-menu" 
                         class="hidden absolute right-0 z-[100] mt-2 w-64 bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden py-1 animate-in fade-in zoom-in-95 duration-100">
                        <div class="px-4 py-3 bg-gray-100 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700">
                            <div class="text-xs font-bold text-gray-900 dark:text-white truncate">{{ Auth::user()->name }}</div>
                            <div class="text-[11px] text-gray-600 dark:text-gray-300 truncate">{{ Auth::user()->email }}</div>
                        </div>

                        <div class="py-1">
                            <a href="{{ route('profile.edit') }}" class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-indigo-600 dark:hover:text-white flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Edit Profil
                            </a>

                            <a href="{{ route('reseller.index') }}" class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-indigo-600 dark:hover:text-white flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 011-2.16M15 7a4 4 0 11-8 0 4 4 0 018 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                Program Reseller
                            </a>

                            @if(Auth::user()->role === 'superadmin')
                            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2.5 text-xs font-semibold text-purple-600 dark:text-purple-400 hover:bg-purple-50 dark:hover:bg-purple-950/50 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-purple-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Panel Super Admin
                            </a>
                            @endif
                        </div>

                        <div class="border-t border-gray-200 dark:border-gray-700 my-1"></div>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-start px-4 py-2.5 text-xs font-semibold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition cursor-pointer">
                                <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                {{ __('Log Out') }}
                            </button>
                        </form>
                    </div>
                </div>
                @else
                <div class="space-x-3 flex items-center">
                    <button type="button" onclick="openLoginModal()" class="font-semibold text-sm text-gray-700 hover:text-indigo-600 dark:text-gray-200 dark:hover:text-white px-3 py-2 rounded-lg transition cursor-pointer">Login</button>
                    <button type="button" onclick="openRegisterModal()" class="font-semibold text-sm text-white bg-indigo-600 hover:bg-indigo-700 px-4 py-2 rounded-xl shadow-md transition cursor-pointer">Register</button>
                </div>
                @endauth
            </div>

            <!-- Mobile Action Buttons (Hamburger 3 Lines) -->
            <div class="-me-2 flex items-center gap-1 sm:hidden">
                {{-- Keranjang belanja (sesi browser) --}}
                <a href="{{ route('cart.index') }}" title="Keranjang Belanja"
                   style="position:relative;display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:12px;color:#4b5563;text-decoration:none;">
                    <i class="fas fa-cart-shopping"></i>
                    @php $cartCountMobile = count(session('cart_items', [])); @endphp
                    @if($cartCountMobile > 0)
                        <span style="position:absolute;top:0;right:0;min-width:18px;height:18px;padding:0 4px;border-radius:9999px;background:#4f46e5;color:#ffffff;font-size:10px;font-weight:800;display:flex;align-items:center;justify-content:center;">{{ $cartCountMobile }}</span>
                    @endif
                </a>


                <!-- Hamburger Button (Mobile 3 Lines) -->
                <button type="button" onclick="toggleMobileMenu()" class="inline-flex items-center justify-center p-2 rounded-xl text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none transition duration-150 ease-in-out cursor-pointer">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path id="hamburger-bars" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path id="hamburger-close" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Mobile Navigation Drawer -->
    <div id="mobile-menu-drawer" class="hidden sm:hidden bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 pb-3 transition-colors duration-200">
        @if(Auth::check() && Auth::user()->role === 'superadmin')
            <!-- Khusus Super Admin: Menu Dashboard Lengkap -->
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                    <i class="fas fa-chart-line mr-2 text-indigo-500"></i> {{ __('Dashboard') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.products.index')" :active="request()->routeIs('admin.products.*')">
                    <i class="fas fa-boxes mr-2 text-blue-500"></i> {{ __('Products') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.games.index')" :active="request()->routeIs('admin.games.*')">
                    <i class="fas fa-gamepad mr-2 text-purple-500"></i> {{ __('Top Up & App') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.plans.index')" :active="request()->routeIs('admin.plans.*')">
                    <i class="fas fa-tags mr-2 text-green-500"></i> {{ __('Plans') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.transactions.index')" :active="request()->routeIs('admin.transactions.*')">
                    <i class="fas fa-receipt mr-2 text-yellow-500"></i> {{ __('Kelola Transaksi') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.promos.index')" :active="request()->routeIs('admin.promos.*')">
                    <i class="fas fa-gift mr-2 text-pink-500"></i> {{ __('Diskon & Promo') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.reviews.index')" :active="request()->routeIs('admin.reviews.*')">
                    <i class="fas fa-star mr-2 text-amber-500"></i> {{ __('Ulasan') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.reseller.index')" :active="request()->routeIs('admin.reseller.*')">
                    <i class="fas fa-handshake mr-2 text-sky-500"></i> {{ __('Reseller') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.broadcast.index')" :active="request()->routeIs('admin.broadcast.*')">
                    <i class="fas fa-bullhorn mr-2 text-indigo-500"></i> {{ __('Broadcast Email') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.articles.index')" :active="request()->routeIs('admin.articles.*')">
                    <i class="fas fa-newspaper mr-2 text-emerald-500"></i> {{ __('Artikel SEO') }}
                </x-responsive-nav-link>
            </div>
            <div class="pt-4 pb-2 border-t border-gray-200 dark:border-gray-700 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    <i class="fas fa-user-cog mr-2 text-gray-400"></i> {{ __('Profile') }}
                </x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        <i class="fas fa-sign-out-alt mr-2 text-red-500"></i> {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        @else
            <!-- Khusus Customer: Profile, Riwayat Transaksi & Invoice, dan Log Out -->
            @auth
            <div class="pt-3 pb-2 space-y-1">
                <div class="px-4 mb-3 space-y-2">
                    <div>
                        <div class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fas fa-user-circle text-indigo-500"></i> {{ Auth::user()->name }}
                        </div>
                        <div class="font-medium text-xs text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</div>
                    </div>
                </div>

                <x-responsive-nav-link :href="route('profile.edit')">
                    <i class="fas fa-user mr-2 text-gray-400"></i> {{ __('Profile') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('reseller.index')">
                    <i class="fas fa-handshake mr-2 text-sky-500"></i> {{ __('Program Reseller') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        <i class="fas fa-sign-out-alt mr-2 text-red-500"></i> {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
            @else
            <div class="px-4 pt-4 pb-2 space-y-2">
                <button type="button" onclick="openLoginModal(); toggleMobileMenu();" class="w-full text-center py-2.5 rounded-xl font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition block cursor-pointer">
                    Masuk (Login)
                </button>
                <button type="button" onclick="openRegisterModal(); toggleMobileMenu();" class="w-full text-center py-2.5 rounded-xl font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition block cursor-pointer">
                    Daftar Akun Baru
                </button>
            </div>
            @endauth
        @endif
    </div>
</nav>

<script>
    function toggleUserDropdownMenu(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('user-menu-dropdown-menu');
        if (menu) {
            menu.classList.toggle('hidden');
        }
    }

    document.addEventListener('click', function(e) {
        const menu = document.getElementById('user-menu-dropdown-menu');
        const wrapper = document.getElementById('user-menu-dropdown-wrapper');
        if (menu && wrapper && !wrapper.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });

    function toggleMobileMenu() {
        const drawer = document.getElementById('mobile-menu-drawer');
        const bars = document.getElementById('hamburger-bars');
        const close = document.getElementById('hamburger-close');
        if (drawer) {
            drawer.classList.toggle('hidden');
            if (bars && close) {
                bars.classList.toggle('hidden');
                close.classList.toggle('hidden');
            }
        }
    }
</script>

@include('components.system-heartbeat')
