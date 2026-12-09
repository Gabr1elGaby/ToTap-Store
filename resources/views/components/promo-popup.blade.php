{{-- Popup promo untuk SEMUA pengunjung, tamu maupun yang sudah login,
     tanpa syarat apa pun. Daftar posternya (boleh lebih dari satu, tampil
     sebagai slider yang bergeser otomatis), status aktifnya, dan link
     tiap poster diatur dari Admin > Diskon & Promo (kartu Popup Promo),
     jadi poster bisa ditambah, diganti, atau dihapus kapan saja tanpa
     mengubah kode. Muncul sekali pada setiap sesi kunjungan (ditandai
     dengan cookie sesi yang dipasang hanya saat popup benar-benar
     tampil); halaman di
     belakangnya tidak bisa digulir selama popup terbuka; menutupnya
     lewat tombol X atau mengklik poster yang tidak punya link. Bila
     popup reseller sedang tampil, popup ini menunggu sampai popup
     reseller ditutup agar keduanya tidak bertumpuk. --}}
@php
    $promoPopupSettings = \App\Helpers\PromoHelper::getSettings();
    $promoPopupSlides = $promoPopupSettings['popup_slides'] ?? [];
@endphp
@if(($promoPopupSettings['popup_active'] ?? false) && !empty($promoPopupSlides) && !request()->is('admin*') && !request()->cookie('promo_popup_seen'))
    <div id="promoPopup"
         style="position: fixed; inset: 0; z-index: 99990; display: none; align-items: center; justify-content: center; padding: 1rem; background: rgba(15,23,42,.62); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);">
        <div style="position: relative; width: 100%; max-width: 24rem;">
            <button type="button" id="promoPopupClose" aria-label="Tutup"
                style="position: absolute; top: -14px; right: -14px; z-index: 99991; width: 40px; height: 40px; border-radius: 9999px; background: #ffffff; color: #e11d48; border: none; box-shadow: 0 10px 25px rgba(0,0,0,.35); display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px;">
                <i class="fas fa-times"></i>
            </button>
            <div style="overflow: hidden; border-radius: 1.5rem; box-shadow: 0 25px 50px rgba(0,0,0,.4); background: #ffffff;">
                <div id="promoPopupTrack" style="display: flex; transition: transform .45s ease;">
                    @foreach($promoPopupSlides as $promoSlide)
                        <div style="flex: 0 0 100%; width: 100%;">
                            @if(!empty($promoSlide['link']))
                            <a href="{{ $promoSlide['link'] }}" style="display: block;">
                            @endif
                                <img class="promoPopupImg" data-src="{{ asset($promoSlide['image']) }}"
                                     alt="Promo ToTap Store"
                                     style="display: block; width: 100%; height: auto; max-height: 85vh; object-fit: contain; background: #ffffff;">
                            @if(!empty($promoSlide['link']))
                            </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            @if(count($promoPopupSlides) > 1)
                <button type="button" id="promoPopupPrev" aria-label="Poster sebelumnya"
                    style="position: absolute; top: 50%; left: -14px; transform: translateY(-50%); z-index: 99991; width: 36px; height: 36px; border-radius: 9999px; background: #ffffff; color: #334155; border: none; box-shadow: 0 10px 25px rgba(0,0,0,.35); display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px;">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" id="promoPopupNext" aria-label="Poster berikutnya"
                    style="position: absolute; top: 50%; right: -14px; transform: translateY(-50%); z-index: 99991; width: 36px; height: 36px; border-radius: 9999px; background: #ffffff; color: #334155; border: none; box-shadow: 0 10px 25px rgba(0,0,0,.35); display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px;">
                    <i class="fas fa-chevron-right"></i>
                </button>
                <div id="promoPopupDots" style="position: absolute; left: 0; right: 0; bottom: -26px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    @foreach($promoPopupSlides as $promoDotIdx => $promoSlide)
                        <button type="button" class="promoPopupDot" data-slide="{{ $promoDotIdx }}" aria-label="Ke poster {{ $promoDotIdx + 1 }}"
                            style="height: 8px; border-radius: 9999px; border: none; cursor: pointer; padding: 0; transition: all .3s ease; width: {{ $promoDotIdx === 0 ? '22px' : '8px' }}; background: {{ $promoDotIdx === 0 ? '#ffffff' : 'rgba(255,255,255,.45)' }};"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    <script>
        (function () {
            var el = document.getElementById('promoPopup');
            var track = document.getElementById('promoPopupTrack');
            if (!el || !track) return;
            var slides = track.children.length;
            var imgs = el.querySelectorAll('.promoPopupImg');
            var firstImg = imgs.length ? imgs[0] : null;
            var imgOk = false;
            var shown = false;
            var current = 0;
            var autoTimer = null;

            function resellerVisible() {
                var rp = document.getElementById('resellerPopup');
                return rp && rp.style.display === 'flex';
            }
            var showStartedAt = Date.now();
            var resellerSeen = false;
            function tryShow() {
                if (shown || !imgOk) return;
                // Penjaga sisi peramban: bila penanda tampil sudah ada
                // (misalnya halaman ini tersaji dari tembolok), jangan
                // tampilkan lagi walau gambarnya sudah digambar server.
                if (document.cookie.indexOf('promo_popup_seen=') !== -1) { shown = true; return; }
                // Urutan tampil yang pasti: popup reseller selalu lebih
                // dulu. Popup reseller butuh waktu sebentar untuk muncul,
                // jadi ketidakhadirannya pada milidetik awal tidak boleh
                // langsung dianggap tidak akan muncul (itu yang kemarin
                // membuat kedua popup tampil bersamaan). Aturannya:
                // selama popup reseller terlihat, tunggu; bila ia pernah
                // terlihat lalu tertutup, tampilkan promo; bila sampai
                // masa tenggang lewat ia tidak pernah terlihat (tamu,
                // akun reseller, atau halamannya memang tanpa popup
                // reseller), tampilkan promo setelah tenggang itu.
                if (resellerVisible()) { resellerSeen = true; setTimeout(tryShow, 400); return; }
                if (!resellerSeen && (Date.now() - showStartedAt) < 2200) { setTimeout(tryShow, 400); return; }
                shown = true;
                // Tandai sudah tampil hanya sekarang, saat popup benar-benar
                // tampil. Bila pengunjung pindah halaman sebelum popup ini
                // tampil (misalnya mengklik gambar popup reseller), popup
                // tetap dicoba lagi pada halaman berikutnya.
                document.cookie = 'promo_popup_seen=1; path=/';
                el.style.display = 'flex';
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
                startAuto();
            }
            // Poster ditunda pemuatannya di semua perangkat: gambar
            // awalnya hanya disimpan di data-src (tanpa src), supaya
            // poster tidak masuk muatan awal halaman dan tidak menjadi
            // LCP. Awalnya penundaan ini hanya berlaku di HP, tetapi
            // laporan PageSpeed desktop 9 Des 2026 menunjukkan poster
            // PNG 2 MB ini menjadi LCP desktop juga (skor turun ke 72),
            // jadi src sekarang dipasang setelah window load di desktop
            // maupun HP. Popup tetap tampil begitu poster siap, sama
            // seperti sebelumnya.
            var srcAssigned = false;
            function assignSrcs() {
                if (srcAssigned) return;
                srcAssigned = true;
                for (var i = 0; i < imgs.length; i++) {
                    var ds = imgs[i].getAttribute('data-src');
                    if (ds && !imgs[i].getAttribute('src')) {
                        imgs[i].setAttribute('src', ds);
                    }
                }
                // Bila gambar pertama ternyata sudah selesai dimuat dari
                // tembolok begitu src dipasang (kejadian load bisa sudah
                // lewat sebelum pendengar sempat bereaksi), deteksi manual:
                if (firstImg && firstImg.complete && firstImg.naturalWidth > 0) {
                    imgOk = true;
                    tryShow();
                }
            }
            // Pemicu tampil dipasang pada kejadian gambar selesai dimuat juga,
            // bukan hanya pada satu hitungan waktu: poster yang besar atau
            // koneksi lambat tetap membuat popup muncul begitu gambar siap.
            // Pendengar dipasang sebelum src diisi (untuk slide pertama
            // maupun semua slide) supaya tidak ada kejadian load yang
            // terlewat setelah src dipasang.
            for (var j = 0; j < imgs.length; j++) {
                (function (img, isFirst) {
                    img.addEventListener('load', function () {
                        if (isFirst) { imgOk = true; tryShow(); }
                    });
                    img.addEventListener('error', function () {
                        if (isFirst) { imgOk = false; }
                    });
                })(imgs[j], imgs[j] === firstImg);
            }
            if (document.readyState === 'complete') {
                assignSrcs();
            } else {
                window.addEventListener('load', assignSrcs);
            }
            setTimeout(tryShow, 900);

            function close() {
                el.style.display = 'none';
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
                stopAuto();
            }
            document.getElementById('promoPopupClose').addEventListener('click', close);
            // Poster tanpa link: klik gambar menutup popup.
            for (var i = 0; i < imgs.length; i++) {
                (function (img) {
                    if (!img.closest('a')) {
                        img.style.cursor = 'pointer';
                        img.addEventListener('click', close);
                    }
                })(imgs[i]);
            }

            function goTo(idx) {
                current = ((idx % slides) + slides) % slides;
                track.style.transform = 'translateX(-' + (current * 100) + '%)';
                var dots = el.querySelectorAll('.promoPopupDot');
                for (var d = 0; d < dots.length; d++) {
                    dots[d].style.width = d === current ? '22px' : '8px';
                    dots[d].style.background = d === current ? '#ffffff' : 'rgba(255,255,255,.45)';
                }
            }
            function startAuto() {
                if (slides <= 1 || autoTimer) return;
                autoTimer = setInterval(function () { goTo(current + 1); }, 4500);
            }
            function stopAuto() {
                if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
            }
            if (slides > 1) {
                document.getElementById('promoPopupPrev').addEventListener('click', function () { stopAuto(); goTo(current - 1); });
                document.getElementById('promoPopupNext').addEventListener('click', function () { stopAuto(); goTo(current + 1); });
                var dots = el.querySelectorAll('.promoPopupDot');
                for (var d = 0; d < dots.length; d++) {
                    (function (dot) {
                        dot.addEventListener('click', function () { stopAuto(); goTo(parseInt(dot.getAttribute('data-slide'), 10) || 0); });
                    })(dots[d]);
                }
            }
        })();
    </script>
@endif
