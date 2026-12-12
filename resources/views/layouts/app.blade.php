<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="canonical" href="{{ url()->current() }}">
        <meta name="google-site-verification" content="oxfKQl2rW_hSKMa0neoDOXt1oeVRlOwxuADP8NE4fkg" />
        <!-- Google Tag Manager dan GA4 dimuat TERTUNDA (pola sama seperti
             homepage sejak PR #65): skrip analitik tidak ikut muatan awal,
             baru dimuat pada interaksi pertama pengunjung atau 4 detik
             setelah halaman selesai dimuat. Pageview tetap tercatat. -->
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
                  var gaScript = document.createElement('script');
                  gaScript.async = true;
                  gaScript.src = 'https://www.googletagmanager.com/gtag/js?id=G-JN1N5Z9NFH';
                  document.head.appendChild(gaScript);
                  gtag('js', new Date());
                  gtag('config', 'G-JN1N5Z9NFH');
              }
              ['scroll', 'click', 'touchstart', 'mousemove', 'keydown'].forEach(function (evt) {
                  window.addEventListener(evt, loadAnalytics, { once: true, passive: true });
              });
              window.addEventListener('load', function () {
                  setTimeout(loadAnalytics, 4000);
              });
          })();
        </script>
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $pageTitle ?? ($title ?? config('app.name', 'ToTap Store') . ' - Top Up Game & Aplikasi Premium Murah Terpercaya') }}</title>
        <meta name="description" content="{{ $metaDescription ?? 'ToTap Store: Layanan Top Up Game Murah (Mobile Legends, Free Fire, Valorant, Roblox) dan Aplikasi Premium 24 Jam Otomatis & Terpercaya di Indonesia.' }}">
        <meta name="keywords" content="{{ $metaKeywords ?? 'top up mobile legends murah diamond, top up ff murah, diamond mlbb, top up game murah, totap store, beli voucher game, aplikasi premium' }}">
        <meta property="og:title" content="{{ $pageTitle ?? ($title ?? 'ToTap Store - Top Up Game & Aplikasi Premium Murah') }}">
        <meta property="og:description" content="{{ $metaDescription ?? 'Top up game murah dan cepat 24 jam otomatis via QRIS di ToTap Store.' }}">
        <meta property="og:image" content="{{ asset('images/logo-totap-v2.png') }}">
        <meta property="og:type" content="website">

        <!-- Early Theme Initialization to prevent flicker -->
        <script>
            localStorage.setItem('totap_theme', 'light');
            document.documentElement.classList.remove('dark');
            document.documentElement.style.backgroundColor = '#f8fafc';
        </script>

        {{-- CSS pihak ketiga tidak memblokir render (preload lalu ditukar
             menjadi stylesheet, cadangan noscript), pola homepage PR #64.
             CSS Vite di bawah tetap dimuat normal. --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Righteous&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=Righteous&display=swap" rel="stylesheet"></noscript>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;900&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;900&display=swap" rel="stylesheet"></noscript>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link rel="preload" as="style" href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" onload="this.onload=null;this.rel='stylesheet'" />
        <noscript><link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" /></noscript>
        <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="icon" href="{{ asset('images/logo-totap-v2.png') }}" type="image/png">
        <link rel="shortcut icon" href="{{ asset('images/logo-totap-v2.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/logo-totap-v2.png') }}">
        <link rel="apple-touch-icon-precomposed" href="{{ asset('images/logo-totap-v2.png') }}">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
    <style>
        /* SVG Safety fallback to prevent unstyled icon overflow */
        svg { max-width: 100%; }
        svg.w-4 { width: 1rem !important; height: 1rem !important; }
        svg.w-5 { width: 1.25rem !important; height: 1.25rem !important; }
        svg.w-6 { width: 1.5rem !important; height: 1.5rem !important; }
        svg.w-8 { width: 2rem !important; height: 2rem !important; }
        svg.w-10 { width: 2.5rem !important; height: 2.5rem !important; }
        svg.w-12 { width: 3rem !important; height: 3rem !important; }
        .nav-item-glow {
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
        }
        .nav-item-glow:hover {
            color: #60A5FA !important;
            border-bottom-color: #60A5FA !important;
        }

        /* Konten bergeser ke kanan selebar sidebar admin (desktop saja) */
        @media (min-width: 1024px) {
            .admin-sidebar-layout { padding-left: 240px; }
        }
    </style>
</head>
    <body class="font-sans antialiased text-gray-900 dark:text-white bg-slate-50 dark:bg-gray-900 transition-colors duration-200" x-data="{ showLogin: false, showRegister: false }" @open-login.window="showLogin = true" @open-register.window="showRegister = true" :class="{ 'overflow-hidden': showLogin || showRegister }">
        <!-- Google Tag Manager (noscript) -->
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-NVR2XKKS"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        <!-- End Google Tag Manager (noscript) -->
        <div class="min-h-screen bg-slate-50 dark:bg-gray-900 transition-colors duration-200 {{ (Auth::check() && Auth::user()->role === 'superadmin' && request()->routeIs('admin.*')) ? 'admin-sidebar-layout' : '' }}">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white dark:bg-gray-800 shadow border-b border-gray-200 dark:border-gray-700">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="pb-16 md:pb-0">
                {{ $slot }}
            </main>

            <!-- Global Footer -->
            <footer class="bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 pt-8 pb-24 md:pb-8 border-t border-gray-200 dark:border-gray-800 transition-colors duration-200">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center">
                    <div class="flex items-center gap-1 mb-4 md:mb-0">
                        <picture>@if(file_exists(base_path('images/logo-totap-v2.webp')))<source srcset="{{ asset('images/logo-totap-v2.webp') }}" type="image/webp">@elseif(file_exists(base_path('images/logo-totap-v2-mobile.webp')))<source media="(max-width: 767px)" srcset="{{ asset('images/logo-totap-v2-mobile.webp') }}" type="image/webp">@endif<img src="{{ asset('images/logo-totap-v2.png') }}" width="189" height="204" alt="ToTap Store" class="h-14 w-auto object-contain drop-shadow-md"></picture>
                        <span class="ml-3 text-2xl text-gray-900 dark:text-white tracking-widest whitespace-nowrap" style="font-family: 'Righteous', cursive; text-shadow: 1px 1px 2px rgba(0,0,0,0.2);">TOTAP STORE</span>
                    </div>
                    <div class="flex flex-col md:flex-row items-center gap-2 md:gap-4 text-sm">
                        <a href="{{ route('articles.index') }}" class="text-xs text-gray-500 hover:text-emerald-500 transition">Artikel & Panduan</a>
                        <span class="hidden md:inline text-gray-400">•</span>
                        <a href="{{ route('pages.faq') }}" class="text-xs text-gray-500 hover:text-emerald-500 transition">FAQ</a>
                        <span class="hidden md:inline text-gray-400">•</span>
                        <a href="{{ route('pages.terms') }}" class="text-xs text-gray-500 hover:text-emerald-500 transition">Syarat & Ketentuan</a>
                        <span class="hidden md:inline text-gray-400">•</span>
                        <a href="{{ route('pages.privacy') }}" class="text-xs text-gray-500 hover:text-emerald-500 transition">Kebijakan Privasi</a>
                        <span class="hidden md:inline text-gray-400">•</span>
                        <a href="https://www.youtube.com/@totapstore" target="_blank" rel="noopener" class="text-xs text-gray-500 hover:text-emerald-500 transition"><i class="fa-brands fa-youtube"></i> totapstore</a>
                        <span class="hidden md:inline text-gray-400">•</span>
                        <div>&copy; {{ date('Y') }} ToTap Store. Hak Cipta Dilindungi.</div>
                    </div>
                </div>
            </footer>
        </div>
        <x-auth-modals />
        <x-mobile-bottom-nav />

        <x-reseller-popup />
        <x-promo-popup />
</body>
</html>
