<x-app-layout>
    <div class="py-16 px-4">
        <div class="max-w-2xl mx-auto text-center">
            <img src="{{ asset('images/logo-totap-v2.png') }}" alt="ToTap Store" class="h-24 w-auto object-contain mx-auto drop-shadow-md">

            <div class="mt-6 text-7xl md:text-8xl font-black tracking-tight text-gray-900 dark:text-white" style="font-family: 'Orbitron', sans-serif;">
                4<span class="text-blue-500">0</span>4
            </div>

            <h1 class="mt-4 text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">
                Halaman Tidak Ditemukan
            </h1>

            <p class="mt-3 text-gray-600 dark:text-gray-400">
                Maaf, halaman yang kamu cari tidak ada, sudah dipindahkan, atau alamatnya salah ketik.
                Tenang, kamu bisa kembali ke beranda atau lanjut dari menu di atas.
            </p>

            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold shadow-lg transition">
                    <i class="fas fa-home"></i>
                    Kembali ke Beranda
                </a>
                <a href="{{ route('articles.index') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 font-semibold hover:border-blue-400 transition">
                    <i class="fas fa-newspaper"></i>
                    Baca Artikel &amp; Panduan
                </a>
            </div>

            <p class="mt-8 text-sm text-gray-500 dark:text-gray-500">
                Masih butuh bantuan? Chat admin resmi kami lewat tombol WhatsApp di halaman beranda.
            </p>
        </div>
    </div>
</x-app-layout>
