{{-- Popup ajakan reseller: hanya untuk pengguna yang sudah login dan
     belum jadi reseller, tidak muncul di halaman admin dan halaman
     reseller. Halaman di belakangnya tidak bisa digulir selama popup
     terbuka; menutupnya hanya lewat tombol X atau mengklik gambarnya
     (menuju halaman reseller). Muncul lagi paling cepat 24 jam
     setelah ditutup, dihitung per peramban. --}}
@auth
    @if(!auth()->user()->is_reseller && !request()->is('admin*') && !request()->routeIs('reseller.index'))
        <div id="resellerPopup" class="fixed inset-0 z-[9999] hidden items-center justify-center p-4"
             style="background: rgba(15,23,42,.55); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);">
            <div class="relative w-full max-w-sm">
                <button type="button" id="resellerPopupClose" aria-label="Tutup"
                    class="absolute -top-3 -right-3 z-10 w-9 h-9 rounded-full bg-white shadow-lg text-rose-500 hover:text-rose-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
                <a href="{{ route('reseller.index') }}" id="resellerPopupLink" class="block">
                    <img id="resellerPopupImg" src="{{ asset('images/popup-reseller.webp') }}"
                         alt="Yuk, Jadi Reseller ToTap Store!"
                         class="w-full h-auto max-h-[85vh] object-contain rounded-3xl shadow-2xl">
                </a>
            </div>
        </div>
        <script>
            (function () {
                var KEY = 'totap_reseller_popup_last';
                var last = parseInt(localStorage.getItem(KEY) || '0', 10);
                if (Date.now() - last < 24 * 3600 * 1000) return;
                var el = document.getElementById('resellerPopup');
                var img = document.getElementById('resellerPopupImg');
                if (!el || !img) return;
                var imgOk = false;
                img.addEventListener('load', function () { imgOk = true; });
                img.addEventListener('error', function () { imgOk = false; });
                if (img.complete && img.naturalWidth > 0) imgOk = true;
                function markSeen() { try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {} }
                function close() {
                    el.classList.add('hidden');
                    el.classList.remove('flex');
                    document.documentElement.style.overflow = '';
                    document.body.style.overflow = '';
                    markSeen();
                }
                setTimeout(function () {
                    if (!imgOk) return; // Gambar belum terpasang: jangan tampilkan popup kosong.
                    el.classList.remove('hidden');
                    el.classList.add('flex');
                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';
                }, 700);
                document.getElementById('resellerPopupClose').addEventListener('click', close);
                document.getElementById('resellerPopupLink').addEventListener('click', markSeen);
            })();
        </script>
    @endif
@endauth
