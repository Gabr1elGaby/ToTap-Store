{{-- Popup promo untuk SEMUA pengunjung, tamu maupun yang sudah login,
     tanpa syarat apa pun. Gambar, status aktif, dan link tujuannya diatur
     dari Admin > Diskon & Promo (kartu Popup Promo), jadi posternya bisa
     diganti kapan saja tanpa mengubah kode. Muncul sekali pada setiap
     sesi kunjungan; halaman di belakangnya tidak bisa digulir selama
     popup terbuka; menutupnya lewat tombol X atau mengklik gambarnya
     (bila admin mengisi link tujuan, klik gambar membuka link itu).
     Bila popup reseller sedang tampil, popup ini menunggu sampai popup
     reseller ditutup agar keduanya tidak bertumpuk. --}}
@php
    $promoPopupSettings = \App\Helpers\PromoHelper::getSettings();
    $promoPopupImage = $promoPopupSettings['popup_image'] ?? '';
    $promoPopupLink = trim((string) ($promoPopupSettings['popup_link'] ?? ''));
@endphp
@if(($promoPopupSettings['popup_active'] ?? false) && !empty($promoPopupImage) && !request()->is('admin*') && !session('promo_popup_shown'))
    @php(session(['promo_popup_shown' => true]))
    <div id="promoPopup"
         style="position: fixed; inset: 0; z-index: 99990; display: none; align-items: center; justify-content: center; padding: 1rem; background: rgba(15,23,42,.62); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);">
        <div style="position: relative; width: 100%; max-width: 24rem;">
            <button type="button" id="promoPopupClose" aria-label="Tutup"
                style="position: absolute; top: -14px; right: -14px; z-index: 99991; width: 40px; height: 40px; border-radius: 9999px; background: #ffffff; color: #e11d48; border: none; box-shadow: 0 10px 25px rgba(0,0,0,.35); display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px;">
                <i class="fas fa-times"></i>
            </button>
            @if(!empty($promoPopupLink))
            <a href="{{ $promoPopupLink }}" style="display: block;">
            @endif
                <img id="promoPopupImg" src="{{ asset($promoPopupImage) }}"
                     alt="Promo ToTap Store"
                     style="display: block; width: 100%; height: auto; max-height: 85vh; object-fit: contain; border-radius: 1.5rem; box-shadow: 0 25px 50px rgba(0,0,0,.4); background: #ffffff;">
            @if(!empty($promoPopupLink))
            </a>
            @endif
        </div>
    </div>
    <script>
        (function () {
            var el = document.getElementById('promoPopup');
            var img = document.getElementById('promoPopupImg');
            if (!el || !img) return;
            var imgOk = false;
            img.addEventListener('load', function () { imgOk = true; });
            img.addEventListener('error', function () { imgOk = false; });
            if (img.complete && img.naturalWidth > 0) imgOk = true;
            function close() {
                el.style.display = 'none';
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            }
            function resellerVisible() {
                var rp = document.getElementById('resellerPopup');
                return rp && rp.style.display === 'flex';
            }
            var tries = 0;
            function tryShow() {
                if (!imgOk) return; // Gambar gagal dimuat: jangan tampilkan popup kosong.
                // Tunggu popup reseller ditutup dulu agar tidak bertumpuk.
                if (resellerVisible() && tries < 240) { tries++; setTimeout(tryShow, 500); return; }
                el.style.display = 'flex';
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            }
            setTimeout(tryShow, 900);
            document.getElementById('promoPopupClose').addEventListener('click', close);
            @if(empty($promoPopupLink))
            img.addEventListener('click', close);
            @endif
        })();
    </script>
@endif
