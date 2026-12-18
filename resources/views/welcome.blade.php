<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="canonical" href="https://totapstore.com/">
        <meta name="google-site-verification" content="oxfKQl2rW_hSKMa0neoDOXt1oeVRlOwxuADP8NE4fkg" />
        <!-- Google Tag Manager dan GA4 dimuat TERTUNDA: skrip analitik
             (sekitar 297 KiB) tidak lagi ikut muatan awal halaman, supaya
             tidak menahan LCP dan thread utama di HP. Keduanya baru dimuat
             pada interaksi pertama pengunjung (gulir, klik, sentuh, gerak
             tetikus, ketik) atau 4 detik setelah halaman selesai dimuat,
             mana yang lebih dulu. Pageview tetap tercatat, hanya menyusul
             beberapa detik. -->
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          (function () {
              var analyticsLoaded = false;
              function loadAnalytics() {
                  if (analyticsLoaded) return;
                  analyticsLoaded = true;
                  window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
                  var gtmScript = document.createElement('script');
                  gtmScript.async = true;
                  gtmScript.src = 'https://www.googletagmanager.com/gtm.js?id=GTM-NVR2XKKS';
                  document.head.appendChild(gtmScript);
                  // GA4 (G-JN1N5Z9NFH) sudah dimuat oleh kontainer GTM,
                  // jadi gtag.js tidak dimuat lagi secara langsung di sini
                  // agar tidak termuat dua kali (terlihat di laporan
                  // PageSpeed desktop 10 Des 2026).
              }
              ['scroll', 'click', 'touchstart', 'mousemove', 'keydown'].forEach(function (evt) {
                  window.addEventListener(evt, loadAnalytics, { once: true, passive: true });
              });
              window.addEventListener('load', function () {
                  setTimeout(loadAnalytics, 4000);
              });
          })();
        </script>
        <title>ToTap Store - Pusat Top Up Game Murah & Layanan Digital Terpercaya</title>
        <meta name="description" content="ToTap Store adalah platform resmi & terpercaya untuk Top Up Game murah 24 jam (Mobile Legends, Free Fire, Valorant, Roblox, PUBG), Aplikasi Premium, dan Solusi Software digital terlengkap.">
        <meta name="keywords" content="top up mobile legends murah diamond, top up ff murah, diamond ml murah, top up game murah, totap store, aplikasi premium murah, top up valorant, roblox indonesia">
        <meta property="og:title" content="ToTap Store - Pusat Top Up Game Murah & Layanan Digital">
        <meta property="og:description" content="Top Up Game 24 jam otomatis termurah dan terpercaya di Indonesia via QRIS & Saldo Akun.">
        <meta property="og:image" content="{{ asset('images/logo-totap-v2.png') }}">
        <meta property="og:url" content="{{ url('/') }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="ToTap Store">

        <!-- Schema.org JSON-LD: nama situs dan identitas organisasi
             beserta akun resminya, agar Google mengenali brand
             ToTap Store dan tidak mengoreksinya menjadi kata lain.
             WebSite adalah sinyal nama situs yang dibaca Google
             bersama og:site_name, judul, dan H1 beranda. -->
        <script type="application/ld+json">
        {!! json_encode([
            chr(64) . 'context' => 'https://schema.org',
            chr(64) . 'graph' => [
                [
                    chr(64) . 'type' => 'WebSite',
                    chr(64) . 'id' => url('/') . '#website',
                    'name' => 'ToTap Store',
                    'alternateName' => ['TotapStore', 'totapstore.com'],
                    'url' => url('/'),
                    'publisher' => [chr(64) . 'id' => url('/') . '#organization'],
                ],
                [
                    chr(64) . 'type' => 'Organization',
                    chr(64) . 'id' => url('/') . '#organization',
                    'name' => 'ToTap Store',
                    'alternateName' => 'TotapStore',
                    'url' => url('/'),
                    'logo' => asset('images/logo-totap-v2.png'),
                    'sameAs' => [
                        'https://www.youtube.com/@totapstore',
                        'https://www.tiktok.com/@totap.store',
                    ],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
        </script>

        <!-- Early Theme Initialization to prevent flicker -->
        <script>
            localStorage.setItem('totap_theme', 'light');
            document.documentElement.classList.remove('dark');
            document.documentElement.style.backgroundColor = '#f8fafc';
        </script>

        {{-- CSS pihak ketiga dimuat tidak memblokir render (preload + tukar
             menjadi stylesheet saat selesai dimuat, dengan cadangan noscript):
             halaman bisa tampil dulu, font dan ikon menyusul begitu CSS-nya
             tiba. CSS utama aplikasi dari Vite tetap dimuat seperti biasa
             karena mengatur tata letak halaman. --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
        <link rel="preconnect" href="https://unpkg.com" crossorigin>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;900&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;900&display=swap" rel="stylesheet"></noscript>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Righteous&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=Righteous&display=swap" rel="stylesheet"></noscript>
        <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="preload" as="style" href="https://unpkg.com/aos@2.3.1/dist/aos.css" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet"></noscript>
        <style>
            html { scroll-behavior: smooth; }
            body { font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif; }
            /* SVG Safety fallback to prevent unstyled icon overflow */
            svg { max-width: 100%; }
            svg.w-4 { width: 1rem !important; height: 1rem !important; }
            svg.w-5 { width: 1.25rem !important; height: 1.25rem !important; }
            svg.w-6 { width: 1.5rem !important; height: 1.5rem !important; }
            svg.w-8 { width: 2rem !important; height: 2rem !important; }
            svg.w-10 { width: 2.5rem !important; height: 2.5rem !important; }
            svg.w-12 { width: 3rem !important; height: 3rem !important; }
            .bg-grid-pattern {
                background-image: linear-gradient(to right, rgba(0,0,0,0.04) 1px, transparent 1px),
                                  linear-gradient(to bottom, rgba(0,0,0,0.04) 1px, transparent 1px);
                background-size: 40px 40px;
            }
            .dark .bg-grid-pattern {
                background-image: linear-gradient(to right, rgba(255,255,255,0.05) 1px, transparent 1px),
                                  linear-gradient(to bottom, rgba(255,255,255,0.05) 1px, transparent 1px);
            }
        </style>
        <link rel="icon" href="{{ asset('images/logo-totap-v2.png') }}" type="image/png">
        <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
        <link rel="shortcut icon" href="{{ asset('images/logo-totap-v2.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/logo-totap-v2.png') }}">
        <link rel="apple-touch-icon-precomposed" href="{{ asset('images/logo-totap-v2.png') }}">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <style>
            .nav-item-glow {
                border-bottom: 2px solid transparent;
                transition: all 0.3s ease;
            }
            .nav-item-glow:hover {
                color: #3B82F6 !important;
                border-bottom-color: #3B82F6 !important;
            }
            .category-card-glow {
                transition: all 0.3s ease;
            }
            .category-card-glow:hover {
                border-color: #3B82F6 !important;
                box-shadow: 0 0 20px rgba(59, 130, 246, 0.4) !important;
            }
            @keyframes promoFloat {
                0%, 100% { transform: translateY(0px) rotate(0deg); }
                50% { transform: translateY(-10px) rotate(4deg); }
            }
            @keyframes promoFloatReverse {
                0%, 100% { transform: translateY(0px) rotate(0deg); }
                50% { transform: translateY(8px) rotate(-4deg); }
            }
            @keyframes pulseGlow {
                0%, 100% { opacity: 0.6; transform: scale(1); }
                50% { opacity: 1; transform: scale(1.08); }
            }
            .animate-promo-float { animation: promoFloat 3.5s ease-in-out infinite; }
            .animate-promo-float-rev { animation: promoFloatReverse 4s ease-in-out infinite; }
            .animate-pulse-glow { animation: pulseGlow 2.5s ease-in-out infinite; }
            .promo-ticket-notch {
                position: relative;
            }
            .promo-ticket-notch::before, .promo-ticket-notch::after {
                content: '';
                position: absolute;
                width: 20px;
                height: 20px;
                background-color: #0f172a;
                border-radius: 50%;
                top: 50%;
                transform: translateY(-50%);
                z-index: 10;
            }
            .promo-ticket-notch::before { left: -10px; }
            .promo-ticket-notch::after { right: -10px; }
        </style>
    </head>
    <body class="antialiased text-gray-900 dark:text-white bg-slate-50 dark:bg-gray-900 transition-colors duration-200" x-data="{ showLogin: false, showRegister: false }" @open-login.window="showLogin = true" @open-register.window="showRegister = true" :class="{ 'overflow-hidden': showLogin || showRegister }">
        <!-- Google Tag Manager (noscript) -->
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-NVR2XKKS"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        <!-- End Google Tag Manager (noscript) -->
        
        <!-- Navbar -->
        @include('layouts.navigation')

        @php
            $promoSettings = \App\Helpers\PromoHelper::getSettings();
            $dayPromoCheck = \App\Helpers\PromoHelper::isDayPromoActiveToday();
            $datePromoCheck = \App\Helpers\PromoHelper::isDatePromoActiveToday();
            $showFirstUserPromo = !empty($promoSettings['first_user_active']);
            $showDayPromo = !empty($promoSettings['day_promo_active']) && !empty($dayPromoCheck['active']);
            $showDatePromo = !empty($datePromoCheck['active']) && !empty($promoSettings['date_promo_banner']);
            $promoCount = ($showFirstUserPromo ? 1 : 0) + ($showDayPromo ? 1 : 0) + ($showDatePromo ? 1 : 0);
        @endphp

        @if($promoCount > 0)
        <!-- Promo Banner Section (Full Width Edge-to-Edge Directly Below Navbar) -->
        <section id="promo-spesial" class="w-full bg-slate-900 border-b border-gray-200 dark:border-gray-800 transition-colors duration-200 overflow-hidden">
            <div class="w-full">
                
                <div x-data="{
                    currentSlide: 0,
                    totalSlides: {{ $promoCount }},
                    timer: null,
                    init() {
                        if (this.totalSlides > 1) {
                            this.startAutoPlay();
                        }
                    },
                    startAutoPlay() {
                        this.timer = setInterval(() => {
                            this.next();
                        }, 5000);
                    },
                    stopAutoPlay() {
                        if (this.timer) clearInterval(this.timer);
                    },
                    next() {
                        this.currentSlide = (this.currentSlide + 1) % this.totalSlides;
                    },
                    prev() {
                        this.currentSlide = (this.currentSlide - 1 + this.totalSlides) % this.totalSlides;
                    }
                }" 
                @mouseenter="stopAutoPlay()" 
                @mouseleave="if(totalSlides > 1) startAutoPlay()"
                class="relative w-full overflow-hidden shadow-2xl">

                    <!-- Slides Wrapper -->
                    <div class="relative w-full">
                        @php $slideIndex = 0; @endphp

                        <!-- SLIDE: PROMO PENGGUNA PERTAMA (Custom Banner Image Full Width Slim) -->
                        @if($showFirstUserPromo)
                        @php $firstIdx = $slideIndex++; @endphp
                        <div x-show="currentSlide === {{ $firstIdx }}" 
                             x-transition:enter="transition ease-out duration-400"
                             x-transition:enter-start="opacity-0 scale-98"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-200 absolute inset-0"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-98"
                             class="w-full relative group overflow-hidden bg-slate-950 flex items-center justify-center">
                            <a href="#kategori" class="block relative w-full overflow-hidden cursor-pointer">
                                <img src="{{ asset($promoSettings['first_user_banner'] ?? 'images/banner-promo-pengguna-baru.jpg') }}" 
                                     alt="Promo Spesial Pengguna Pertama - ToTap Store" 
                                     class="w-full h-auto object-cover object-center max-h-[160px] sm:max-h-[220px] md:max-h-[270px] lg:max-h-[300px] transition-transform duration-500 group-hover:scale-[1.008]">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                            </a>
                        </div>
                        @endif

                        <!-- SLIDE: PROMO HARI SPESIAL -->
                        @if($showDayPromo)
                        @php 
                            $dayIdx = $slideIndex++; 
                            $dayBannerImg = asset($promoSettings['day_promo_banner'] ?: 'images/banner-promo-hari-minggu.png');
                        @endphp

                        <!-- Poster Banner Image (Sama Persis seperti Banner Pengguna Pertama) -->
                        <div x-show="currentSlide === {{ $dayIdx }}" 
                             x-transition:enter="transition ease-out duration-400"
                             x-transition:enter-start="opacity-0 scale-98"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-200 absolute inset-0"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-98"
                             class="w-full relative group overflow-hidden bg-slate-950 flex items-center justify-center">
                            <a href="#kategori" class="block relative w-full overflow-hidden cursor-pointer">
                                <img src="{{ $dayBannerImg }}" 
                                     alt="Promo Spesial Hari {{ $dayPromoCheck['day_name'] }} - ToTap Store" 
                                     class="w-full h-auto object-cover object-center max-h-[160px] sm:max-h-[220px] md:max-h-[270px] lg:max-h-[300px] transition-transform duration-500 group-hover:scale-[1.008]">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                            </a>
                        </div>
                        @endif

                        <!-- SLIDE: PROMO TANGGAL KHUSUS -->
                        @if($showDatePromo)
                        @php
                            $dateIdx = $slideIndex++;
                            $dateBannerImg = asset($promoSettings['date_promo_banner']);
                        @endphp
                        <div x-show="currentSlide === {{ $dateIdx }}"
                             x-transition:enter="transition ease-out duration-400"
                             x-transition:enter-start="opacity-0 scale-98"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-200 absolute inset-0"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-98"
                             class="w-full relative group overflow-hidden bg-slate-950 flex items-center justify-center">
                            <a href="#kategori" class="block relative w-full overflow-hidden cursor-pointer">
                                <img src="{{ $dateBannerImg }}"
                                     alt="{{ $promoSettings['promo_date_title'] }} - ToTap Store"
                                     class="w-full h-auto object-cover object-center max-h-[160px] sm:max-h-[220px] md:max-h-[270px] lg:max-h-[300px] transition-transform duration-500 group-hover:scale-[1.008]">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                            </a>
                        </div>
                        @endif

                    </div>

                    <!-- Navigation Controls if multiple slides -->
                    @if($promoCount > 1)
                    <button type="button" @click="prev()" aria-label="Promo Sebelumnya"
                            class="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 text-white backdrop-blur-md flex items-center justify-center transition border border-white/30 shadow-2xl z-20 cursor-pointer hover:scale-110">
                        <i class="fas fa-chevron-left text-base"></i>
                    </button>
                    
                    <button type="button" @click="next()" aria-label="Promo Berikutnya"
                            class="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 text-white backdrop-blur-md flex items-center justify-center transition border border-white/30 shadow-2xl z-20 cursor-pointer hover:scale-110">
                        <i class="fas fa-chevron-right text-base"></i>
                    </button>

                    <div class="absolute bottom-4 left-1/2 -translate-x-1/2 flex items-center gap-2.5 z-20 bg-black/50 px-4 py-2 rounded-full backdrop-blur-md border border-white/20">
                        @for($i = 0; $i < $promoCount; $i++)
                        <button type="button" @click="currentSlide = {{ $i }}"
                                :class="currentSlide === {{ $i }} ? 'w-8 bg-amber-300 ring-2 ring-amber-200' : 'w-2.5 bg-white/50 hover:bg-white/90'"
                                class="h-2.5 rounded-full transition-all cursor-pointer"
                                aria-label="Ke Slide {{ $i + 1 }}"></button>
                        @endfor
                    </div>
                    @endif

                </div>

            </div>
        </section>
        @endif

        <!-- Wallet & Quick Action Dashboard (Dashboard Saldo Beranda) -->
        <x-home-wallet-card />

        <!-- Hero Section -->
        <section class="relative bg-slate-100 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 pt-10 pb-20 overflow-hidden transition-colors duration-200" id="beranda" 
            x-data="{ scrollY: 0 }" 
            @scroll.window="scrollY = window.scrollY">
            
            <!-- Parallax Background -->
            <div class="absolute inset-0 bg-grid-pattern opacity-30 dark:opacity-20" 
                 :style="`transform: translateY(${scrollY * 0.5}px);`"></div>
            
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10" 
                 :style="`transform: translateY(${scrollY * 0.3}px); opacity: ${1 - (scrollY / 400)};`">
                <div class="text-center max-w-4xl mx-auto">
                    <h1 class="text-4xl md:text-6xl font-extrabold text-gray-900 dark:text-white leading-tight mb-6 tracking-tight">
                        ToTap Store, Pusat Layanan Digital <br>
                        <span class="text-blue-600 dark:text-blue-500">& Top Up Terlengkap.</span>
                    </h1>
                    <p class="text-lg text-gray-600 dark:text-gray-400 mb-10 leading-relaxed max-w-2xl mx-auto">
                        Platform terpercaya untuk kebutuhan top up game instant dan solusi software profesional. Transaksi otomatis, harga bersahabat, dan aman 100%.
                    </p>
                    <div class="flex justify-center items-center gap-4">
                        <a href="#kategori" class="px-8 py-3 bg-blue-600 text-white rounded-xl font-bold text-sm uppercase tracking-wider hover:bg-blue-700 transition shadow-lg shadow-blue-500/20">
                            Pilih Kategori
                        </a>
                        @auth
                            <a href="/profile" class="px-8 py-3 bg-white dark:bg-transparent text-gray-800 dark:text-white border border-gray-300 dark:border-gray-600 rounded-xl font-bold text-sm uppercase tracking-wider hover:bg-gray-100 dark:hover:bg-gray-800 transition shadow-sm">
                                Profil Saya
                            </a>
                        @else
                            <button type="button" onclick="openRegisterModal()" class="px-8 py-3 bg-white dark:bg-transparent text-gray-800 dark:text-white border border-gray-300 dark:border-gray-600 rounded-xl font-bold text-sm uppercase tracking-wider hover:bg-gray-100 dark:hover:bg-gray-800 transition shadow-sm cursor-pointer">
                                Daftar Sekarang
                            </button>
                        @endauth
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats Section -->
        <section class="border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 py-12 relative z-20 shadow-sm dark:shadow-xl transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
                    <div class="p-4" data-aos="fade-up" data-aos-delay="100">
                        <p class="text-4xl font-extrabold text-gray-900 dark:text-white mb-2" style="font-family: 'Orbitron', sans-serif;">{{ number_format($totalUsers) }}<span class="text-blue-500"></span></p>
                        <p class="text-gray-500 dark:text-gray-400 text-sm font-semibold tracking-wider uppercase">Total Pengguna</p>
                    </div>
                    <div class="p-4" data-aos="fade-up" data-aos-delay="200">
                        <p class="text-4xl font-extrabold text-gray-900 dark:text-white mb-2" style="font-family: 'Orbitron', sans-serif;">{{ number_format($totalTransactions) }}<span class="text-blue-500"></span></p>
                        <p class="text-gray-500 dark:text-gray-400 text-sm font-semibold tracking-wider uppercase">Total Transaksi Berhasil</p>
                    </div>
                    <div class="p-4" data-aos="fade-up" data-aos-delay="300">
                        @if($totalReviews > 0)
                            <p class="text-4xl font-extrabold text-gray-900 dark:text-white mb-2 flex items-center justify-center gap-2" style="font-family: 'Orbitron', sans-serif;">
                                <span class="text-amber-400 text-3xl">⭐</span> {{ number_format($avgRating, 1) }}<span class="text-blue-500 text-2xl font-normal">/5.0</span>
                            </p>
                            <p class="text-gray-500 dark:text-gray-400 text-sm font-semibold tracking-wider uppercase">Rating Kepuasan ({{ $totalReviews }} Ulasan)</p>
                        @else
                            <p class="text-4xl font-extrabold text-gray-900 dark:text-white mb-2 flex items-center justify-center gap-2" style="font-family: 'Orbitron', sans-serif;">
                                <span class="text-amber-400 text-3xl">⭐</span> -<span class="text-blue-500 text-2xl font-normal">/5.0</span>
                            </p>
                            <p class="text-gray-500 dark:text-gray-400 text-sm font-semibold tracking-wider uppercase">Belum Ada Ulasan</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if(isset($customerReviews) && $customerReviews->count() > 0)
        <!-- Running Customer Reviews Slider: Tepat 2 Ulasan (1 Atas & 1 Bawah) Full 100% Layar per Slide -->
        <section class="py-8 bg-slate-900 border-b border-gray-800 overflow-hidden relative z-20 transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-4 flex items-center justify-between">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 uppercase tracking-widest">
                        <span class="text-amber-400">★</span> Ulasan Pembeli Real-Time
                    </span>
                </div>
                <!-- Navigation Buttons (Manual) -->
                <div class="flex items-center gap-2">
                    <button type="button" id="review-prev" class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 hover:border-amber-400 text-slate-300 hover:text-amber-400 flex items-center justify-center transition text-xs shadow" aria-label="Ulasan Sebelumnya">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" id="review-next" class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 hover:border-amber-400 text-slate-300 hover:text-amber-400 flex items-center justify-center transition text-xs shadow" aria-label="Ulasan Selanjutnya">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
            
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative overflow-hidden">
                <!-- 2 Ulasan per Slide: 100% Full Container Width, Tidak Ada yang Muncul di Kanan -->
                <div id="reviews-slider" class="w-full overflow-hidden select-none" style="cursor: grab;">
                    <div id="reviews-track" class="flex transition-transform duration-500 ease-out w-full">
                        @php
                            $reviewPairs = $customerReviews->chunk(2);
                        @endphp

                        @foreach($reviewPairs as $pair)
                        <div class="review-slide flex-shrink-0 w-full flex flex-col gap-3 box-border">
                            @foreach($pair as $rev)
                            <div class="w-full bg-slate-800/90 border border-slate-700/80 rounded-2xl p-4 sm:p-5 flex flex-col justify-between shadow-md transition hover:border-amber-500/50 box-border">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-1">
                                        @for($i = 1; $i <= 5; $i++)
                                            @if($i <= (int)$rev->rating)
                                                <span class="text-amber-400 text-sm">★</span>
                                            @else
                                                <span class="text-slate-600 text-sm">★</span>
                                            @endif
                                        @endfor
                                        <span class="text-xs font-bold text-amber-400 ml-1.5">{{ number_format($rev->rating, 1) }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-900/90 border border-slate-700 text-[11px] font-mono">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                                        <span class="text-emerald-400 font-semibold">{{ $rev->masked_contact }}</span>
                                    </div>
                                </div>
                                <p class="text-gray-200 text-xs sm:text-sm leading-relaxed italic m-0">
                                    "{{ $rev->review_text }}"
                                </p>
                                @if(!empty($rev->product_name) && $rev->product_name !== 'Layanan ToTap Store')
                                <div class="mt-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-400/30 text-[11px] font-semibold text-indigo-300">
                                        <i class="fas fa-shopping-bag text-[10px]"></i>
                                        {{ $rev->product_name }}
                                    </span>
                                </div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const slider = document.getElementById('reviews-slider');
                const track = document.getElementById('reviews-track');
                const btnPrev = document.getElementById('review-prev');
                const btnNext = document.getElementById('review-next');

                if (!slider || !track) return;

                const slides = track.querySelectorAll('.review-slide');
                const totalSlides = slides.length;
                if (totalSlides <= 1) return;

                let currentIndex = 0;
                let autoSlideInterval = null;

                const updateSlidePosition = () => {
                    track.style.transform = `translateX(-${currentIndex * 100}%)`;
                };

                const nextSlide = () => {
                    currentIndex = (currentIndex + 1) % totalSlides;
                    updateSlidePosition();
                };

                const prevSlide = () => {
                    currentIndex = (currentIndex - 1 + totalSlides) % totalSlides;
                    updateSlidePosition();
                };

                const startAutoSlide = () => {
                    stopAutoSlide();
                    autoSlideInterval = setInterval(nextSlide, 5000);
                };

                const stopAutoSlide = () => {
                    if (autoSlideInterval) {
                        clearInterval(autoSlideInterval);
                        autoSlideInterval = null;
                    }
                };

                startAutoSlide();

                if (btnNext) {
                    btnNext.addEventListener('click', () => {
                        nextSlide();
                        startAutoSlide();
                    });
                }

                if (btnPrev) {
                    btnPrev.addEventListener('click', () => {
                        prevSlide();
                        startAutoSlide();
                    });
                }

                // Pause on hover
                slider.addEventListener('mouseenter', stopAutoSlide);
                slider.addEventListener('mouseleave', startAutoSlide);

                // Swipe Touch Support
                let touchStartX = 0;
                let touchEndX = 0;

                slider.addEventListener('touchstart', (e) => {
                    touchStartX = e.changedTouches[0].screenX;
                    stopAutoSlide();
                }, { passive: true });

                slider.addEventListener('touchend', (e) => {
                    touchEndX = e.changedTouches[0].screenX;
                    handleSwipe();
                    startAutoSlide();
                }, { passive: true });

                // Mouse Drag Support
                let isMouseDown = false;
                let mouseStartX = 0;

                slider.addEventListener('mousedown', (e) => {
                    isMouseDown = true;
                    mouseStartX = e.clientX;
                    stopAutoSlide();
                });

                slider.addEventListener('mouseup', (e) => {
                    if (!isMouseDown) return;
                    isMouseDown = false;
                    const diff = e.clientX - mouseStartX;
                    if (diff < -50) nextSlide();
                    else if (diff > 50) prevSlide();
                    startAutoSlide();
                });

                slider.addEventListener('mouseleave', () => {
                    if (isMouseDown) {
                        isMouseDown = false;
                        startAutoSlide();
                    }
                });

                const handleSwipe = () => {
                    const diff = touchEndX - touchStartX;
                    if (diff < -50) nextSlide();
                    else if (diff > 50) prevSlide();
                };
            });
        </script>
        @endif

        <!-- Kenapa ToTap Store Section -->
        <section id="keunggulan" class="py-20 bg-slate-100 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-16" data-aos="fade-right">
                    <h3 class="text-3xl font-extrabold text-gray-900 dark:text-white">Kenapa ToTap Store?</h3>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
                    <div class="p-6 border border-gray-200 dark:border-gray-700 rounded-2xl hover:border-blue-500 transition shadow-sm bg-white dark:bg-gray-800" data-aos="fade-up">
                        <div class="w-12 h-12 bg-blue-50 dark:bg-gray-900 rounded-xl flex items-center justify-center text-blue-600 dark:text-white mb-6 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Proses Instan 24/7</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed">Semua pesanan mulai dari top up game hingga lisensi software diproses secara otomatis dalam hitungan detik tanpa perlu menunggu.</p>
                    </div>
                    
                    <div class="p-6 border border-gray-200 dark:border-gray-700 rounded-2xl hover:border-blue-500 transition shadow-sm bg-white dark:bg-gray-800" data-aos="fade-up">
                        <div class="w-12 h-12 bg-blue-50 dark:bg-gray-900 rounded-xl flex items-center justify-center text-blue-600 dark:text-white mb-6 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Aman & Terpercaya</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed">Sistem pembayaran kami menggunakan enkripsi tingkat tinggi untuk menjamin keamanan setiap transaksi dan privasi data Anda.</p>
                    </div>
                    
                    <div class="p-6 border border-gray-200 dark:border-gray-700 rounded-2xl hover:border-blue-500 transition shadow-sm bg-white dark:bg-gray-800" data-aos="fade-up">
                        <div class="w-12 h-12 bg-blue-50 dark:bg-gray-900 rounded-xl flex items-center justify-center text-blue-600 dark:text-white mb-6 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Harga Termurah</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed">Dapatkan harga paling kompetitif untuk seluruh layanan digital kami. Hemat lebih banyak untuk semua kebutuhan harian Anda.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tutorial Section -->
        <section id="tutorial" class="py-20 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-16 text-center" data-aos="fade-up">
                    <h2 class="text-blue-600 dark:text-blue-500 font-bold uppercase tracking-widest text-xs mb-2">Cara Kerja</h2>
                    <h3 class="text-3xl font-extrabold text-gray-900 dark:text-white">Panduan Menggunakan ToTap Store</h3>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8 relative">
                    <!-- Connector Line for Desktop -->
                    <div class="hidden md:block absolute top-12 left-1/8 right-1/8 h-0.5 bg-gray-200 dark:bg-gray-800" style="width: 75%; left: 12.5%;"></div>

                    <!-- Step 1 -->
                    <div class="relative text-center" data-aos="fade-up" data-aos-delay="0">
                        <div class="w-24 h-24 mx-auto bg-slate-100 dark:bg-gray-800 border-4 border-white dark:border-gray-900 rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg shadow-blue-500/10 dark:shadow-blue-900/20">
                            <svg class="w-10 h-10 text-blue-600 dark:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-3"><span class="text-blue-600 dark:text-blue-500 mr-2">1.</span>Buat Akun</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-base leading-relaxed">Daftar dan buat akun ToTap Store Anda secara gratis untuk mempermudah transaksi.</p>
                    </div>

                    <!-- Step 2 -->
                    <div class="relative text-center" data-aos="fade-up" data-aos-delay="100">
                        <div class="w-24 h-24 mx-auto bg-slate-100 dark:bg-gray-800 border-4 border-white dark:border-gray-900 rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg shadow-blue-500/10 dark:shadow-blue-900/20">
                            <svg class="w-10 h-10 text-blue-600 dark:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-3"><span class="text-blue-600 dark:text-blue-500 mr-2">2.</span>Pilih Kategori</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-base leading-relaxed">Pilih layanan yang Anda butuhkan: Top Up Game instant atau lisensi Software bisnis.</p>
                    </div>

                    <!-- Step 3 -->
                    <div class="relative text-center" data-aos="fade-up" data-aos-delay="200">
                        <div class="w-24 h-24 mx-auto bg-slate-100 dark:bg-gray-800 border-4 border-white dark:border-gray-900 rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg shadow-blue-500/10 dark:shadow-blue-900/20">
                            <svg class="w-10 h-10 text-blue-600 dark:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-3"><span class="text-blue-600 dark:text-blue-500 mr-2">3.</span>Pembayaran</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-base leading-relaxed">Selesaikan pesanan Anda menggunakan metode pembayaran terenkripsi yang aman & otomatis.</p>
                    </div>

                    <!-- Step 4 -->
                    <div class="relative text-center" data-aos="fade-up" data-aos-delay="300">
                        <div class="w-24 h-24 mx-auto bg-slate-100 dark:bg-gray-800 border-4 border-white dark:border-gray-900 rounded-full flex items-center justify-center mb-6 relative z-10 shadow-lg shadow-blue-500/10 dark:shadow-blue-900/20">
                            <svg class="w-10 h-10 text-blue-600 dark:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-3"><span class="text-blue-600 dark:text-blue-500 mr-2">4.</span>Selesai</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-base leading-relaxed">Layanan langsung aktif dan pesanan otomatis masuk ke akun Anda dalam hitungan detik!</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section: Keamanan & Kebijakan Transaksi (Dedicated Section) -->
        <section id="keamanan" class="py-20 bg-slate-100 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-14 text-center" data-aos="fade-up">
                    <h2 class="text-blue-600 dark:text-blue-400 font-bold uppercase tracking-widest text-xs mb-2">KEAMANAN & KEBIJAKAN</h2>
                    <h3 class="text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">Jaminan Transaksi Aman & Terpercaya</h3>
                    <p class="mt-2 text-base text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
                        Kenyamanan dan keamanan data Anda adalah prioritas utama kami. Harap perhatikan ketentuan resmi berikut sebelum bertransaksi.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Card 1: Nomor Admin Resmi -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 transition-all shadow-sm hover:shadow-lg flex flex-col justify-between group" data-aos="fade-up" data-aos-delay="0">
                        <div>
                            <div class="w-12 h-12 bg-emerald-500/10 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 rounded-2xl flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform">
                                <i class="fab fa-whatsapp"></i>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Nomor Admin Resmi</h4>
                            <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed">
                                Hanya nomor WhatsApp resmi: <a href="https://wa.me/6285198503253" target="_blank" class="font-mono font-bold text-emerald-600 dark:text-emerald-400 hover:underline">0851-9850-3253</a> yang digunakan untuk menghubungi Customer Service & Admin ToTap Store.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] font-bold text-emerald-600 dark:text-emerald-400 flex items-center justify-between">
                            <span class="flex items-center gap-1.5"><i class="fas fa-check-circle"></i> CS Resmi 24 Jam</span>
                            <a href="https://wa.me/6285198503253" target="_blank" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[10px] font-bold transition shadow flex items-center gap-1">
                                <i class="fab fa-whatsapp"></i> Chat Admin
                            </a>
                        </div>
                    </div>

                    <!-- Card 2: Pembayaran Resmi -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 hover:border-blue-500 transition-all shadow-sm hover:shadow-lg flex flex-col justify-between group" data-aos="fade-up" data-aos-delay="100">
                        <div>
                            <div class="w-12 h-12 bg-blue-500/10 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 rounded-2xl flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform">
                                <i class="fas fa-qrcode"></i>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Pembayaran Resmi</h4>
                            <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed">
                                Pembayaran hanya melalui metode yang tersedia resmi di website (QRIS & Saldo Akun). Jangan pernah transfer ke rekening luar.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] font-bold text-blue-600 dark:text-blue-400 flex items-center gap-1.5">
                            <i class="fas fa-lock"></i> Otomatis & Terenkripsi
                        </div>
                    </div>

                    <!-- Card 3: Peringatan Penipuan -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 hover:border-amber-500 transition-all shadow-sm hover:shadow-lg flex flex-col justify-between group" data-aos="fade-up" data-aos-delay="200">
                        <div>
                            <div class="w-12 h-12 bg-amber-500/10 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 rounded-2xl flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Peringatan Penipuan</h4>
                            <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed">
                                Admin ToTap Store <strong class="text-amber-600 dark:text-amber-400">tidak pernah</strong> meminta kode OTP, PIN, atau Password akun Anda untuk alasan apapun.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] font-bold text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                            <i class="fas fa-shield-alt"></i> Jaga Kerahasiaan Data
                        </div>
                    </div>

                    <!-- Card 4: Kebijakan Refund -->
                    <div class="p-6 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 hover:border-purple-500 transition-all shadow-sm hover:shadow-lg flex flex-col justify-between group" data-aos="fade-up" data-aos-delay="300">
                        <div>
                            <div class="w-12 h-12 bg-purple-500/10 dark:bg-purple-500/20 text-purple-600 dark:text-purple-400 rounded-2xl flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform">
                                <i class="fas fa-undo-alt"></i>
                            </div>
                            <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Kebijakan Refund</h4>
                            <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed">
                                Ketentuan pengembalian dana sesuai jenis transaksi, dana refund akan dikembalikan utuh langsung ke <strong class="text-purple-600 dark:text-purple-400">Saldo Akun ToTap Store</strong> Anda.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] font-bold text-purple-600 dark:text-purple-400 flex items-center gap-1.5">
                            <i class="fas fa-wallet"></i> Saldo Langsung Kembali
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Kategori Utama Section -->
        <section id="kategori" class="py-16 bg-slate-100 dark:bg-gray-800 transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <div class="mb-10 text-center" data-aos="fade-up">
                    <h2 class="text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">Pilih Kategori</h2>
                    <p class="mt-2 text-base text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">Silakan pilih layanan yang Anda butuhkan di bawah ini.</p>
                </div>

                <!-- Wrapper Centered -->
                <div class="flex flex-wrap justify-center items-center gap-8">
                    
                    <!-- KATEGORI: TOP UP GAME -->
                    <a href="{{ route('topup.index') }}" 
                       class="relative shadow-lg hover:shadow-2xl transition-all duration-300 flex flex-col items-center justify-center group border border-gray-300 dark:border-gray-700 category-card-glow bg-white dark:bg-gray-900" 
                       style="width: 180px; height: 200px; text-decoration: none; border-radius: 24px;"
                       data-aos="zoom-in">
                        @if(isset($maxGameDiscount) && $maxGameDiscount > 0)
                        <div class="absolute top-0 right-0 bg-red-600 text-white font-black text-[10px] px-3 py-1 uppercase tracking-wider z-20" style="border-top-right-radius: 24px; border-bottom-left-radius: 12px; box-shadow: -2px 2px 5px rgba(0,0,0,0.3);">
                            Diskon s/d {{ $maxGameDiscount }}%
                        </div>
                        @endif
                        
                        <!-- Icon -->
                        <div class="relative flex items-center justify-center mb-2 group-hover:-translate-y-2 transition-transform duration-300" style="width: 130px; height: 130px;">
                            <picture>@if(file_exists(base_path('images/kategori-game-4-mobile.webp')))<source srcset="{{ asset('images/kategori-game-4-mobile.webp') }}" type="image/webp">@endif<img src="{{ asset('images/kategori-game-4.png') }}" alt="Top Up Game" class="w-full h-full object-contain" style="filter: drop-shadow(0px 8px 10px rgba(0,0,0,0.1));" loading="lazy" decoding="async"></picture>
                        </div>
                        
                        <h3 class="text-gray-900 dark:text-white group-hover:text-blue-600 transition-colors" style="font-family: 'Orbitron', sans-serif; font-weight: 900; font-size: 14px; letter-spacing: 0.5px;">TOP UP GAME</h3>
                    </a>

                    <!-- KATEGORI: SOFTWARE ENTERPRISE -->
                    <a href="/software" 
                       class="relative shadow-lg hover:shadow-2xl transition-all duration-300 flex flex-col items-center justify-center group border border-gray-300 dark:border-gray-700 category-card-glow bg-white dark:bg-gray-900" 
                       style="width: 180px; height: 200px; text-decoration: none; border-radius: 24px;"
                       data-aos="zoom-in" data-aos-delay="100">
                        @if(isset($maxSoftwareDiscount) && $maxSoftwareDiscount > 0)
                        <div class="absolute top-0 right-0 bg-red-600 text-white font-black text-[10px] px-3 py-1 uppercase tracking-wider z-20" style="border-top-right-radius: 24px; border-bottom-left-radius: 12px; box-shadow: -2px 2px 5px rgba(0,0,0,0.3);">
                            Diskon s/d {{ $maxSoftwareDiscount }}%
                        </div>
                        @endif
                        
                        <!-- Icon -->
                        <div class="relative flex items-center justify-center mb-2 group-hover:-translate-y-2 transition-transform duration-300" style="width: 130px; height: 130px;">
                            <picture>@if(file_exists(base_path('images/software-logo-mobile.webp')))<source srcset="{{ asset('images/software-logo-mobile.webp') }}" type="image/webp">@endif<img src="{{ asset('images/software-logo.png') }}" alt="Software" class="w-full h-full object-contain" style="filter: drop-shadow(0px 8px 10px rgba(0,0,0,0.1));" loading="lazy" decoding="async"></picture>
                        </div>
                        
                        <h3 class="text-gray-900 dark:text-white group-hover:text-blue-600 transition-colors" style="font-family: 'Orbitron', sans-serif; font-weight: 900; font-size: 14px; letter-spacing: 0.5px;">SOFTWARE</h3>
                    </a>

                    <!-- KATEGORI: APLIKASI PREMIUM -->
                    <a href="{{ url('/aplikasi-premium') }}" 
                       class="relative shadow-lg hover:shadow-2xl transition-all duration-300 flex flex-col items-center justify-center group border border-gray-300 dark:border-gray-700 category-card-glow bg-white dark:bg-gray-900" 
                       style="width: 180px; height: 200px; text-decoration: none; border-radius: 24px;"
                       data-aos="zoom-in" data-aos-delay="200">
                        @if(isset($maxAppDiscount) && $maxAppDiscount > 0)
                        <div class="absolute top-0 right-0 bg-red-600 text-white font-black text-[10px] px-3 py-1 uppercase tracking-wider z-20" style="border-top-right-radius: 24px; border-bottom-left-radius: 12px; box-shadow: -2px 2px 5px rgba(0,0,0,0.3);">
                            Diskon s/d {{ $maxAppDiscount }}%
                        </div>
                        @endif
                        
                        <!-- Icon -->
                        <div class="relative flex items-center justify-center mb-2 group-hover:-translate-y-2 transition-transform duration-300" style="width: 130px; height: 130px;">
                            <picture>@if(file_exists(base_path('images/aplikasi-premium-logo-mobile.webp')))<source srcset="{{ asset('images/aplikasi-premium-logo-mobile.webp') }}" type="image/webp">@endif<img src="{{ asset('images/aplikasi-premium-logo.png') }}" alt="Aplikasi Premium" class="w-full h-full object-contain" style="filter: drop-shadow(0px 8px 10px rgba(0,0,0,0.1));" onerror="this.onerror=null; this.src='{{ asset('images/aplikasi-premium-logo.jpg') }}';" loading="lazy" decoding="async"></picture>
                        </div>
                        
                        <h3 class="text-gray-900 dark:text-white group-hover:text-blue-600 transition-colors text-center" style="font-family: 'Orbitron', sans-serif; font-weight: 900; font-size: 13px; letter-spacing: 0.5px;">APLIKASI PREMIUM</h3>
                    </a>

                    <!-- KATEGORI: TRANSFER SALDO -->
                    <a href="{{ route('transfer-saldo.index') }}"
                       class="relative shadow-lg hover:shadow-2xl transition-all duration-300 flex flex-col items-center justify-center group border border-gray-300 dark:border-gray-700 category-card-glow bg-white dark:bg-gray-900"
                       style="width: 180px; height: 200px; text-decoration: none; border-radius: 24px;"
                       data-aos="zoom-in" data-aos-delay="300">

                        <!-- Icon -->
                        <div class="relative flex items-center justify-center mb-2 group-hover:-translate-y-2 transition-transform duration-300" style="width: 130px; height: 130px;">
                            <picture>@if(file_exists(base_path('images/transfer-saldo-logo-mobile.webp')))<source srcset="{{ asset('images/transfer-saldo-logo-mobile.webp') }}" type="image/webp">@endif<img src="{{ asset('images/transfer-saldo-logo.png') }}" alt="Transfer Saldo" class="w-full h-full object-contain" style="filter: drop-shadow(0px 8px 10px rgba(0,0,0,0.1));" onerror="this.onerror=null; this.src='{{ asset('images/transfer-saldo-logo.jpg') }}';" loading="lazy" decoding="async"></picture>
                        </div>

                        <h3 class="text-gray-900 dark:text-white group-hover:text-emerald-500 transition-colors text-center" style="font-family: 'Orbitron', sans-serif; font-weight: 900; font-size: 13px; letter-spacing: 0.5px;">TRANSFER SALDO</h3>
                    </a>

                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 pt-8 pb-24 md:pb-8 border-t border-gray-200 dark:border-gray-800 transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center" data-aos="fade-in">
                <div class="flex items-center gap-1 mb-4 md:mb-0">
                    <picture>@if(file_exists(base_path('images/logo-totap-v2.webp')))<source srcset="{{ asset('images/logo-totap-v2.webp') }}" type="image/webp">@elseif(file_exists(base_path('images/logo-totap-v2-mobile.webp')))<source media="(max-width: 767px)" srcset="{{ asset('images/logo-totap-v2-mobile.webp') }}" type="image/webp">@endif<img src="{{ asset('images/logo-totap-v2.png') }}" width="189" height="204" alt="ToTap Store" class="h-16 w-auto object-contain drop-shadow-md"></picture>
                    <span class="ml-3 text-2xl text-gray-900 dark:text-white tracking-widest whitespace-nowrap" style="font-family: 'Righteous', cursive; text-shadow: 1px 1px 2px rgba(0,0,0,0.2);">TOTAP STORE</span>
                </div>
                <div class="flex flex-col md:flex-row items-center gap-2 md:gap-4 text-sm">
                    <a href="{{ route('articles.index') }}" class="text-xs text-gray-500 hover:text-emerald-500 transition">Artikel & Panduan</a>
                    <span class="hidden md:inline text-gray-400">•</span>
                    <a href="https://www.youtube.com/@totapstore" target="_blank" rel="noopener" class="text-xs text-gray-500 hover:text-emerald-500 transition"><i class="fa-brands fa-youtube"></i> totapstore</a>
                    <span class="hidden md:inline text-gray-400">•</span>
                    <div>&copy; {{ date('Y') }} ToTap Store. Hak Cipta Dilindungi.</div>
                </div>
            </div>
        </footer>

        <x-auth-modals />
        <x-mobile-bottom-nav />
            <x-reseller-popup />
        <x-promo-popup />
    </body>
</html>
