<x-app-layout>
    <div class="max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-200 dark:border-gray-700 p-6 sm:p-10">
            <h1 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white mb-2">Pertanyaan yang Sering Diajukan (FAQ)</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-8">Terakhir diperbarui: 30 November 2026</p>

            <div class="space-y-7 text-sm sm:text-base text-gray-700 dark:text-gray-300 leading-relaxed">
                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Bagaimana cara membeli di ToTap Store?</h2>
                    <p>Buat akun atau masuk terlebih dahulu, pilih kategori dan layanan yang diinginkan, isi data tujuan dengan benar, pilih nominal, lalu selesaikan pembayaran. Pesanan diproses setelah pembayaran terkonfirmasi.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Data apa saja yang perlu saya isi untuk top up game?</h2>
                    <p>Cukup ID akun game Anda dan server atau zone ID bila diminta. ToTap Store tidak pernah meminta kata sandi, kode OTP, atau PIN akun Anda. Jangan berikan data tersebut kepada siapa pun yang mengatasnamakan ToTap Store.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Pembayaran apa saja yang diterima?</h2>
                    <p>Kami menerima QRIS yang dapat dibayar dari semua aplikasi e-wallet dan mobile banking, seperti GoPay, OVO, DANA, ShopeePay, BCA Mobile, Livin, dan BRImo, serta Saldo Akun ToTap Store.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Apa itu Biaya QRIS di rincian pembayaran?</h2>
                    <p>Biaya QRIS adalah biaya layanan pembayaran dari penyedia QRIS yang dibebankan pada transaksi QRIS dan ditampilkan terbuka di rincian sebelum Anda membayar. Pembayaran memakai Saldo Akun tidak dikenai biaya ini.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Berapa lama pesanan saya diproses?</h2>
                    <p>Top up game umumnya diproses otomatis dalam hitungan detik sampai beberapa menit setelah pembayaran terkonfirmasi. Layanan aplikasi premium dan transfer saldo yang diproses manual dapat memerlukan waktu lebih lama, dengan estimasi maksimal 1 x 24 jam pada hari kerja. Status pesanan dapat dilihat di halaman riwayat transaksi akun Anda.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">QR pembayaran saya kedaluwarsa, apa yang harus dilakukan?</h2>
                    <p>QR pembayaran berlaku 60 menit sejak dibuat, dan sisa waktunya ditampilkan di halaman invoice. Bila sudah kedaluwarsa, jangan membayar QR tersebut dan buat pesanan baru. Anda juga dapat menutup invoice yang tidak jadi dipakai dengan tombol Batalkan Pesanan di halaman invoice.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Bagaimana jika saya salah mengisi ID atau nomor tujuan?</h2>
                    <p>Periksa kembali data sebelum membayar, karena pesanan yang sudah terkirim ke ID atau nomor yang Anda isi tidak dapat ditarik kembali. Bila pesanan belum diproses, segera hubungi Admin melalui tombol WhatsApp di situs agar dapat dibantu.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Bagaimana kebijakan pengembalian dana (refund)?</h2>
                    <p>Bila pesanan gagal diproses dari sisi kami, misalnya stok habis atau gangguan penyedia, dana dikembalikan penuh ke Saldo Akun ToTap Store Anda dan dapat dipakai untuk pesanan lain atau ditarik sesuai ketentuan. Penjelasan lengkap ada di halaman <a href="{{ route('pages.terms') }}" class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">Syarat dan Ketentuan</a>.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Apa itu Saldo Akun dan bagaimana cara mengisinya?</h2>
                    <p>Saldo Akun adalah dompet internal ToTap Store untuk membayar pesanan tanpa QRIS satu per satu. Isi saldo melalui menu Isi Saldo dengan QRIS, minimal Rp5.000. Saldo yang sudah masuk tidak memiliki masa kedaluwarsa.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Bagaimana cara kerja Transfer Saldo?</h2>
                    <p>Pilih layanan tujuan, isi nomor tujuan dan nama penerima, ketik nominal yang ingin dikirim, lalu bayar. Setelah pembayaran terkonfirmasi, Admin mengirim saldo ke nomor tujuan dan bukti pengiriman dikirim ke email Anda. Setiap layanan memiliki batas minimal dan maksimal nominal serta biaya jasa yang ditampilkan di halaman layanan.</p>
                </div>

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white mb-1.5">Bagaimana cara menghubungi Admin?</h2>
                    <p>Gunakan tombol WhatsApp yang tersedia di situs atau tombol Konfirmasi di halaman invoice pesanan Anda. Siapkan nomor invoice agar proses bantuan lebih cepat.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
