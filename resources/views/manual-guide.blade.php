<x-portal-layout>
    <x-slot name="title">
        {{ Auth::user()?->isMasterAdmin() ? 'Panduan Master Admin' : 'Manual Guide' }} - PanduBHP
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-[#0c2a55] tracking-tight">
                {{ Auth::user()?->isMasterAdmin() ? 'Panduan Master Admin' : 'Panduan Penggunaan Aplikasi' }}
            </h2>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                @if (Auth::user()?->isMasterAdmin())
                    Petunjuk ringkas untuk mengelola akun, memeriksa pengajuan profesi, dan menjaga akses admin.
                @else
                    Panduan dari pembuatan akun sampai pemantauan permohonan layanan BHP Surabaya.
                @endif
            </p>
        </div>

        @if (Auth::user()?->isMasterAdmin())
            <nav class="mb-5 flex flex-wrap gap-2 text-xs font-semibold">
                <a href="#mulai-admin" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Mulai</a>
                <a href="#kelola-akun" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Kelola akun</a>
                <a href="#tinjau-pengajuan" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Tinjau berkas</a>
                <a href="#status-akun" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Ubah status</a>
                <a href="#data-permohonan-admin" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Data permohonan</a>
                <a href="#keamanan-admin" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Profil &amp; keamanan</a>
            </nav>

            <div class="space-y-5">
                <section id="mulai-admin" class="scroll-mt-6 rounded-xl border border-blue-200 bg-blue-50 p-5 sm:p-6">
                    <h3 class="text-base font-bold text-[#0c2a55]">Selamat datang, Master Admin</h3>
                    <p class="mt-2 text-xs leading-relaxed text-blue-950 sm:text-sm">
                        Tugas utama Master Admin adalah meninjau dokumen legalitas akun Notaris/Pengacara dan mengelola status akun pengguna.
                        Setelah masuk, pilih <strong>Verifikasi Berkas Akun</strong> di sidebar. Angka pada menu menunjukkan jumlah pengajuan yang menunggu pemeriksaan.
                        Gunakan menu <strong>Data Permohonan</strong> untuk membuka histori yang terkait dengan akun yang sedang login.
                    </p>
                </section>

                <section id="kelola-akun" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-base font-bold text-[#0c2a55]">1. Menemukan akun yang perlu dikelola</h3>
                    <ol class="mt-4 list-decimal space-y-2 pl-5 text-xs leading-relaxed text-gray-600 sm:text-sm">
                        <li>Pilih <strong>Verifikasi Berkas Akun</strong>. Kartu ringkasan menunjukkan jumlah semua akun, akun Notaris, Pengacara, Perorangan, antrean verifikasi, dan pegawai. Pilih kartu atau tab untuk menyaring daftar.</li>
                        <li>Gunakan kotak pencarian untuk mencari nama, email, nomor telepon, pekerjaan, atau NIK. Pilih <strong>Cari</strong>; pilih <strong>Reset</strong> untuk menghapus pencarian.</li>
                        <li>Tab <strong>Semua Akun</strong>, <strong>Notaris</strong>, <strong>Pengacara</strong>, <strong>Perorangan</strong>, <strong>Menunggu Verifikasi</strong>, <strong>Ditolak</strong>, dan <strong>Pegawai</strong> membantu mempersempit hasil. Daftar ditampilkan per halaman.</li>
                        <li>Untuk melihat pengajuan profesi, buka bagian akun pengguna dan pilih <strong>Tinjau</strong> pada baris yang sesuai. Bagian pegawai hanya untuk melihat daftar pegawai; pengajuan profesi pegawai tidak diproses sebagai akun pemohon.</li>
                    </ol>
                </section>

                <section id="tinjau-pengajuan" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-base font-bold text-[#0c2a55]">2. Memeriksa dan memutuskan pengajuan</h3>
                    <ol class="mt-4 list-decimal space-y-2 pl-5 text-xs leading-relaxed text-gray-600 sm:text-sm">
                        <li>Pada halaman detail, cocokkan identitas pendaftar dengan dokumen yang diunggah. Buka dokumen dan pastikan nama, nomor, masa berlaku, serta keterbacaannya sesuai.</li>
                        <li>Jika persyaratan lengkap dan sesuai, pilih <strong>Setujui Pengajuan</strong>. Akun akan diaktifkan sesuai jenis profesi yang diajukan.</li>
                        <li>Jika berkas tidak sesuai atau belum lengkap, pilih <strong>Tolak Pengajuan</strong> dan tulis catatan yang jelas serta membantu. Catatan minimal 5 karakter dan akan menjadi informasi tindak lanjut.</li>
                        <li>Gunakan tombol kembali untuk kembali ke daftar. Pesan di bagian atas halaman memberi tahu apakah tindakan berhasil.</li>
                    </ol>
                    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-950 sm:text-sm">
                        Periksa dokumen dengan cermat sebelum menyetujui atau menolak. Persetujuan membuka status profesi pada akun; penolakan mengembalikan status akun ke Perorangan.
                    </div>
                </section>

                <section id="status-akun" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-base font-bold text-[#0c2a55]">3. Mengubah status akun atau menghapus akun</h3>
                    <ol class="mt-4 list-decimal space-y-2 pl-5 text-xs leading-relaxed text-gray-600 sm:text-sm">
                        <li>Pada daftar akun pengguna, pilih tindakan <strong>Ubah Status</strong>, tentukan Perorangan, Notaris, atau Pengacara, lalu konfirmasi. Gunakan ini jika ada dasar pemeriksaan untuk memperbaiki atau memindahkan status akun.</li>
                        <li>Tambahkan catatan bila perlu agar alasan perubahan tercatat. Perubahan ke Notaris/Pengacara menandai akun sebagai terverifikasi dan memperbarui jenis akun.</li>
                        <li>Pilih <strong>Hapus</strong> hanya jika akun memang harus dihapus. Periksa nama akun pada dialog konfirmasi sebelum melanjutkan. Akun Master Admin, termasuk akun yang sedang digunakan, tidak dapat dihapus.</li>
                    </ol>
                    <p class="mt-3 rounded-lg bg-red-50 p-3 text-xs leading-relaxed text-red-900 sm:text-sm">
                        Penghapusan akun bersifat permanen dan dokumen legalitas yang tersimpan ikut dibersihkan. Pastikan tindakan ini benar sebelum mengonfirmasi.
                    </p>
                </section>

                <section id="data-permohonan-admin" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-base font-bold text-[#0c2a55]">4. Data Permohonan</h3>
                    <p class="mt-2 text-xs leading-relaxed text-gray-600 sm:text-sm">
                        Menu ini membuka histori permohonan yang dibuat oleh akun yang sedang login, lengkap dengan informasi status dan bukti pembayaran yang terkait. Menu ini bukan daftar seluruh permohonan pengguna dan tidak menyediakan tindakan verifikasi permohonan untuk Master Admin.
                        Untuk memeriksa akun dan berkas profesi, gunakan <strong>Verifikasi Berkas Akun</strong>.
                    </p>
                </section>

                <section id="keamanan-admin" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-base font-bold text-[#0c2a55]">5. Profil dan keamanan</h3>
                    <p class="mt-2 text-xs leading-relaxed text-gray-600 sm:text-sm">
                        Buka <a href="{{ route('profile.edit') }}" class="font-semibold text-[#0066d6] underline">Profil Akun</a> untuk memperbarui informasi akun dan kata sandi atau mengelola Google Authenticator.
                        Jangan membagikan kata sandi, kode autentikasi, QR, atau kunci setup. Jika menggunakan perangkat bersama, pilih <strong>Keluar</strong> setelah selesai.
                    </p>
                </section>

                <a href="{{ route('admin.verifikasi.index') }}" class="inline-flex items-center justify-center rounded-xl bg-[#0066d6] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#0055b8] sm:text-sm">
                    Kembali ke Verifikasi Berkas Akun
                </a>
            </div>
        @else

        <nav class="mb-5 flex flex-wrap gap-2 text-xs font-semibold">
            <a href="#akun" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Akun &amp; akses</a>
            <a href="#pengajuan" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Ajukan layanan</a>
            <a href="#pembayaran" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">PNBP</a>
            <a href="#status" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Status &amp; tindak lanjut</a>
            <a href="#katalog" class="rounded-full border border-gray-200 bg-white px-3 py-2 text-[#0c2a55] hover:border-blue-300">Katalog layanan</a>
        </nav>

        <div class="space-y-5">
            <section class="rounded-xl border border-blue-200 bg-blue-50 p-5 sm:p-6">
                <h3 class="text-base font-bold text-[#0c2a55]">Cakupan panduan</h3>
                <p class="mt-2 text-xs sm:text-sm leading-relaxed text-blue-950">
                    Alur pengajuan online yang saat ini tersedia di portal adalah <strong>Pembukaan Wasiat Tertutup</strong>.
                    Beberapa layanan lain sudah tampil di katalog, tetapi halamannya masih berupa informasi/pengembangan dan belum menerima pengajuan melalui portal.
                    Rincian layanan yang bisa diajukan dan yang masih dikembangkan ada di bagian
                    <a href="#katalog" class="font-bold underline">Katalog Layanan</a>.
                </p>
            </section>

            <section id="akun" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-[0_2px_8px_rgba(0,0,0,0.02)] sm:p-6">
                <h3 class="text-base font-bold text-[#0c2a55]">1. Membuat akun dan mendapatkan akses</h3>
                <ol class="mt-4 list-decimal space-y-3 pl-5 text-xs leading-relaxed text-gray-600 sm:text-sm">
                    <li>
                        Pada halaman masuk, pilih <strong>Daftar</strong>. Isi nama, email aktif, NIK, nomor telepon, alamat, pekerjaan, dan kata sandi; setujui syarat yang ditampilkan.
                    </li>
                    <li>
                        Jika mendaftar sebagai <strong>Notaris</strong>, unggah SK Notaris dan Berita Acara Sumpah Notaris dalam format PDF serta isi alamat kantor.
                        Jika memilih <strong>Pengacara</strong>, unggah Berita Acara Sumpah Pengadilan Tinggi dan ID Card Pengacara dalam format PDF serta isi alamat kantor.
                        Ukuran maksimum setiap berkas legalitas adalah 25 MB.
                    </li>
                    <li>
                        Buka tautan verifikasi yang dikirim ke email. Periksa folder spam jika email belum terlihat.
                    </li>
                    <li>
                        Pengajuan akun Notaris/Pengacara akan ditinjau Master Admin. Selama masih menunggu, akun tetap berstatus Perorangan dan layanan profesi belum terbuka.
                        Periksa status akun dan catatan verifikasi melalui <a href="{{ route('profile.edit') }}" class="font-semibold text-[#0066d6] underline">Profil Akun</a>.
                    </li>
                    <li>
                        Saat login pertama kali, jika diminta mengaktifkan Google Authenticator, pindai QR dengan aplikasi Google Authenticator lalu masukkan kode 6 digit yang sedang berlaku.
                        Login berikutnya juga meminta kode 6 digit. Jangan membagikan QR code atau kunci setup kepada orang lain.
                    </li>
                </ol>
            </section>

            <section id="pengajuan" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-[0_2px_8px_rgba(0,0,0,0.02)] sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#0c2a55]">2. Mengajukan Pembukaan Wasiat Tertutup</h3>
                        <p class="mt-1 text-xs leading-relaxed text-gray-500 sm:text-sm">
                            Layanan ini memerlukan akun Notaris yang sudah disetujui. Dari Dashboard, pilih layanan Pembukaan Wasiat Tertutup lalu ikuti empat tahap berikut.
                        </p>
                    </div>
                    <a href="{{ route('permohonan.create') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-[#0066d6] px-3.5 py-2 text-xs font-bold text-white transition hover:bg-[#0055b8]">
                        Mulai Pengajuan
                    </a>
                </div>

                <div class="mt-5 space-y-4">
                    <article class="rounded-lg border border-gray-200 p-4">
                        <h4 class="text-sm font-bold text-gray-800">Tahap 1 — Data pewasiat dan keluarga</h4>
                        <p class="mt-1 text-xs leading-relaxed text-gray-600 sm:text-sm">
                            Isi identitas pewasiat, informasi kematian, pencatatan wasiat, akta penyimpanan wasiat, dan status perkawinan.
                            Isi data pasangan serta bukti perkawinan jika pewasiat berstatus kawin; isi data anak/ahli waris jika ada.
                            Periksa kembali ejaan nama, nomor identitas, tanggal, dan nomor dokumen sebelum menyimpan.
                        </p>
                    </article>

                    <article class="rounded-lg border border-gray-200 p-4">
                        <h4 class="text-sm font-bold text-gray-800">Tahap 2 — Unggah berkas persyaratan</h4>
                        <p class="mt-1 text-xs leading-relaxed text-gray-600 sm:text-sm">
                            Unggah dokumen yang sesuai dengan perkara: Surat Kuasa, Akta Kematian, Surat Keterangan Wasiat, Akta Penyimpanan Wasiat,
                            Akta Perkawinan/Buku Nikah, Akta Lahir serta KTP/KK pasangan dan anak, dan dokumen tambahan bila diperlukan.
                            Format yang diterima PDF, JPG, JPEG, atau PNG; maksimum 10 MB per berkas. Pastikan hasil pindai terbaca jelas.
                        </p>
                    </article>

                    <article class="rounded-lg border border-gray-200 p-4">
                        <h4 class="text-sm font-bold text-gray-800">Tahap 3 — Voucher dan pembayaran PNBP</h4>
                        <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-xs leading-relaxed text-gray-600 sm:text-sm">
                            <li>Buka portal SIMPADHU AHU dari tombol pada halaman ini, lalu ikuti petunjuk pemesanan untuk layanan BHP/Pewarisan.</li>
                            <li>Selesaikan pembayaran sesuai kode billing dan nominal yang diterbitkan portal resmi. Simpan bukti pembayaran dan kode/nomor voucher.</li>
                            <li>Kembali ke PanduBHP, masukkan kode/nomor voucher yang benar, lalu pilih <strong>Simpan &amp; Lanjut ke Tahap 4</strong>.</li>
                        </ol>
                        <p class="mt-3 rounded-md bg-amber-50 p-3 text-xs leading-relaxed text-amber-900">
                            Gunakan kode dari transaksi SIMPADHU yang sebenarnya. Tombol <strong>Acak Kode Dummy</strong> dan pilihan kode contoh hanya untuk data simulasi, bukan bukti pemesanan atau pembayaran.
                            Ikuti nominal resmi yang tampil di SIMPADHU; jangan mengandalkan angka contoh di halaman aplikasi.
                        </p>
                    </article>

                    <article class="rounded-lg border border-gray-200 p-4">
                        <h4 class="text-sm font-bold text-gray-800">Tahap 4 — Periksa dan kirim</h4>
                        <p class="mt-1 text-xs leading-relaxed text-gray-600 sm:text-sm">
                            Tinjau data pewasiat/keluarga, berkas yang diunggah, dan informasi voucher. Jika ada kesalahan, kembali ke tahap terkait sebelum mengirim.
                            Centang pernyataan kebenaran data dan keabsahan dokumen, lalu pilih <strong>Kirim Permohonan Sekarang</strong> dan konfirmasi.
                            Catat nomor permohonan yang tampil untuk keperluan pemantauan.
                        </p>
                        <p class="mt-2 text-xs leading-relaxed text-gray-500">
                            Permohonan yang belum dikirim berstatus Draft. Tombol <strong>Simpan Sebagai Draft</strong> kembali ke histori tanpa mengirim permohonan;
                            daftar histori saat ini belum menyediakan tombol untuk membuka kembali draft. Selesaikan tahap pengajuan sebelum meninggalkan formulir.
                        </p>
                    </article>
                </div>
            </section>

            <section id="pembayaran" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-[0_2px_8px_rgba(0,0,0,0.02)] sm:p-6">
                <h3 class="text-base font-bold text-[#0c2a55]">3. Mengunggah bukti bayar dan memantau PNBP</h3>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-xs leading-relaxed text-gray-600 sm:text-sm">
                    <li>Buka <a href="{{ route('permohonan.index') }}" class="font-semibold text-[#0066d6] underline">Histori Permohonan</a>, cari nomor permohonan, lalu pilih <strong>Upload Bukti Bayar</strong>.</li>
                    <li>Pilih bukti pembayaran resmi berformat JPG, JPEG, PNG, atau PDF dengan ukuran maksimum 5 MB, lalu simpan. Tombol akan berubah menjadi <strong>Ganti Bukti</strong> jika berkas sudah ada.</li>
                    <li>Bendahara memeriksa pembayaran. Status PNBP akan diperbarui setelah verifikasi; simpan nomor permohonan dan bukti pembayaran sampai proses selesai.</li>
                </ol>
                <p class="mt-3 text-xs leading-relaxed text-gray-500 sm:text-sm">
                    Kode voucher yang dimasukkan pada Tahap 3 tidak menggantikan pembayaran atau bukti bayar. Unggah hanya bukti dari transaksi yang benar-benar dilakukan.
                </p>
            </section>

            <section id="status" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-[0_2px_8px_rgba(0,0,0,0.02)] sm:p-6">
                <h3 class="text-base font-bold text-[#0c2a55]">4. Membaca status dan menindaklanjuti permohonan</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[560px] border-collapse text-left text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50 text-gray-700">
                                <th class="px-3 py-2.5 font-bold">Status di histori</th>
                                <th class="px-3 py-2.5 font-bold">Artinya</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-600">
                            <tr><td class="px-3 py-2.5 font-semibold text-gray-800">Draft</td><td class="px-3 py-2.5">Data pengajuan belum dikirim untuk diproses.</td></tr>
                            <tr><td class="px-3 py-2.5 font-semibold text-gray-800">Verifikasi PNBP</td><td class="px-3 py-2.5">Pembayaran menunggu pemeriksaan Bendahara.</td></tr>
                            <tr><td class="px-3 py-2.5 font-semibold text-gray-800">Verifikasi Berkas</td><td class="px-3 py-2.5">Permohonan berada dalam proses pemeriksaan berkas.</td></tr>
                            <tr><td class="px-3 py-2.5 font-semibold text-gray-800">Perlu Revisi</td><td class="px-3 py-2.5">Ada hal yang perlu ditindaklanjuti sebelum proses dapat dilanjutkan.</td></tr>
                            <tr><td class="px-3 py-2.5 font-semibold text-gray-800">Ditolak</td><td class="px-3 py-2.5">Permohonan tidak dapat diproses lebih lanjut.</td></tr>
                            <tr><td class="px-3 py-2.5 font-semibold text-gray-800">Selesai</td><td class="px-3 py-2.5">Proses permohonan telah ditandai selesai.</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-gray-500 sm:text-sm">
                    Histori menampilkan nomor, nama pewasiat, status, dan aksi bukti bayar. Jika status Perlu Revisi atau Ditolak, tetapi alasan atau langkah perbaikan tidak tampil,
                    hubungi petugas melalui kanal resmi BHP Surabaya dengan menyebutkan nomor permohonan. Hindari membuat pengajuan duplikat sebelum mendapat arahan.
                </p>
            </section>

            <section id="katalog" class="scroll-mt-6 rounded-xl border border-gray-200/80 bg-white p-5 shadow-[0_2px_8px_rgba(0,0,0,0.02)] sm:p-6">
                <h3 class="text-base font-bold text-[#0c2a55]">5. Layanan pada katalog</h3>
                <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-sm font-bold text-emerald-900">Dapat diajukan melalui formulir online</p>
                    <p class="mt-1 text-xs leading-relaxed text-emerald-900 sm:text-sm">
                        <strong>Pembukaan Wasiat Tertutup</strong> — tersedia melalui alur empat tahap pada panduan ini untuk akun Notaris yang telah disetujui.
                    </p>
                </div>
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm font-bold text-amber-950">Informasi tersedia, pengajuan online masih dalam pengembangan</p>
                    <p class="mt-1 text-xs leading-relaxed text-amber-950 sm:text-sm">
                        Pendaftaran Wasiat, Perwalian, Pengampuan, Surat Keterangan Hak Waris (SKHW), Afwezigheid,
                        Harta Peninggalan Tidak Terurus, Uang Pihak Ketiga/Konsinyasi, serta Kepailitan.
                        Halaman layanan ini menjelaskan informasi dan persyaratan, tetapi belum menjadi formulir pengajuan online di portal.
                        Khusus Pendaftaran Wasiat ditujukan untuk akun Notaris dan Kepailitan untuk akun Pengacara.
                    </p>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200/80 bg-white p-5 shadow-[0_2px_8px_rgba(0,0,0,0.02)] sm:p-6">
                <h3 class="text-base font-bold text-[#0c2a55]">6. Profil dan keamanan akun</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600 sm:text-sm">
                    Buka <a href="{{ route('profile.edit') }}" class="font-semibold text-[#0066d6] underline">Profil Akun</a> untuk memperbarui data kontak/alamat,
                    memeriksa status verifikasi profesi, memperbarui dokumen legalitas, mengubah kata sandi, atau mengelola Google Authenticator.
                    Keluar dari akun melalui menu pengguna, terutama jika memakai perangkat bersama.
                </p>
            </section>

            <div class="flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0066d6] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#0055b8] sm:text-sm">
                    Kembali ke Dashboard
                </a>
                <a href="{{ route('permohonan.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-[#0c2a55] transition hover:bg-gray-50 sm:text-sm">
                    Buka Histori Permohonan
                </a>
                <a href="{{ route('profile.edit') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-[#0c2a55] transition hover:bg-gray-50 sm:text-sm">
                    Buka Profil Akun
                </a>
            </div>
        </div>
        @endif
    </div>
</x-portal-layout>
