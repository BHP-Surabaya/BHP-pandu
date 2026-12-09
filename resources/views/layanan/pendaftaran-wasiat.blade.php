<x-portal-layout>
    <x-slot name="title">Pendaftaran Wasiat Tercatat</x-slot>

    <main class="mx-auto max-w-5xl space-y-5 px-4 py-7 sm:px-6 lg:px-8" x-data="pendaftaranWasiat()">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-blue-700">
            <span aria-hidden="true">←</span> Kembali ke katalog layanan
        </a>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Layanan Pewarisan · Balai Harta Peninggalan</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pendaftaran Wasiat Tercatat</h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Pilih jalur pendaftaran sesuai riwayat akta wasiat Pewasiat. Lengkapi data, unggah dokumen persyaratan, lalu periksa kembali informasi sebelum diajukan.</p>
                </div>
                <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-950 lg:max-w-xs">
                    <p class="font-bold">Siapkan sebelum memulai</p>
                    <p class="mt-1 leading-relaxed">Data Pewasiat dan ahli waris, dokumen pendukung dalam PDF, serta kode voucher PNBP SIMPADHU.</p>
                </div>
            </div>

            <nav aria-label="Tahapan layanan" class="mt-7 grid grid-cols-2 gap-2 sm:grid-cols-5">
                <template x-for="(step, index) in steps" :key="step">
                    <button type="button" @click="if (index + 1 <= furthestStep) currentStep = index + 1" :disabled="index + 1 > furthestStep"
                        class="rounded-lg border px-3 py-2 text-left text-xs font-semibold transition"
                        :class="currentStep === index + 1 ? 'border-blue-600 bg-blue-600 text-white' : (index + 1 < furthestStep ? 'border-blue-200 bg-blue-50 text-blue-800' : 'border-slate-200 bg-white text-slate-400')">
                        <span class="block opacity-75" x-text="'Tahap ' + (index + 1)"></span><span x-text="step"></span>
                    </button>
                </template>
            </nav>
        </section>

        <section x-show="currentStep === 1" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-xs font-medium text-slate-500">Tahap 1 dari 5 · Jenis layanan</p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">Pilih jalur pendaftaran</h2>
            <p class="mt-2 text-sm text-slate-600">Pilih jenis jalur permohonan yang sesuai dengan riwayat akta wasiat Pewasiat.</p>
            <div class="mt-6 grid gap-4 md:grid-cols-2">
                <button type="button" @click="registrationType = 'tertutup'" class="rounded-xl border-2 p-5 text-left transition" :class="registrationType === 'tertutup' ? 'border-blue-600 bg-blue-50' : 'border-slate-200 hover:border-blue-300'">
                    <span class="text-xs font-bold uppercase tracking-wide text-blue-700">Wasiat tertutup/rahasia</span>
                    <span class="mt-2 block font-bold text-slate-900">Lanjutan layanan pembukaan dan pembacaan</span>
                    <span class="mt-1 block text-sm leading-relaxed text-slate-600">Untuk wasiat tertutup/rahasia yang telah diproses sebelumnya oleh BHP.</span>
                </button>
                <button type="button" @click="registrationType = 'baru'" class="rounded-xl border-2 p-5 text-left transition" :class="registrationType === 'baru' ? 'border-blue-600 bg-blue-50' : 'border-slate-200 hover:border-blue-300'">
                    <span class="text-xs font-bold uppercase tracking-wide text-blue-700">Wasiat terbuka/umum</span>
                    <span class="mt-2 block font-bold text-slate-900">Pendaftaran wasiat tercatat baru</span>
                    <span class="mt-1 block text-sm leading-relaxed text-slate-600">Untuk wasiat terbuka/umum yang tercatat pada Daftar Pusat Wasiat Ditjen AHU.</span>
                </button>
            </div>
            <div x-show="registrationType === 'tertutup'" x-transition class="mt-5 rounded-xl border border-slate-200 p-4">
                <label for="nomor-layanan" class="block text-sm font-semibold text-slate-800">Nomor layanan pembukaan dan pembacaan wasiat tertutup/rahasia</label>
                <p class="mt-1 text-xs text-slate-500">Masukkan nomor layanan yang telah diproses BHP untuk mengaitkan pendaftaran ini.</p>
                <input id="nomor-layanan" x-model="serviceNumber" type="text" placeholder="Masukkan nomor layanan" class="mt-3 w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600 sm:max-w-xl">
            </div>
            <div class="mt-6 flex justify-end">
                <button type="button" @click="nextStep()" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Lanjutkan</button>
            </div>
        </section>

        <section x-show="currentStep === 2" x-cloak class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-xs font-medium text-slate-500">Tahap 2 dari 5 · Input data layanan</p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">Data Pewasiat dan Wasiat</h2>
            <p class="mt-2 text-sm text-slate-600">Isi sesuai dokumen resmi. Pastikan nama, nomor identitas, dan tanggal sama dengan dokumen pendukung.</p>
            <h3 class="mt-6 border-b border-slate-100 pb-2 text-sm font-bold text-slate-900">Informasi Pewasiat</h3>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700">Nama lengkap Pewasiat<input x-model="form.nama" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">NIK Pewasiat<input x-model="form.nik" inputmode="numeric" maxlength="16" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Dahulu bernama (jika ada)<input x-model="form.dahuluBernama" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
                <label class="text-sm font-semibold text-slate-700">Alias (jika ada)<input x-model="form.alias" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
                <label class="text-sm font-semibold text-slate-700">Jenis kelamin<select x-model="form.jenisKelamin" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"><option value="">Pilih</option><option>Laki-laki</option><option>Perempuan</option></select></label>
                <label class="text-sm font-semibold text-slate-700">Tempat lahir<input x-model="form.tempatLahir" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
                <label class="text-sm font-semibold text-slate-700">Tanggal lahir<input x-model="form.tanggalLahir" type="date" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
                <label class="text-sm font-semibold text-slate-700">Alamat terakhir Pewasiat<input x-model="form.alamat" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
            </div>
            <h3 class="mt-7 border-b border-slate-100 pb-2 text-sm font-bold text-slate-900">Informasi kematian dan pencatatan wasiat</h3>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700">Tempat meninggal<input x-model="form.tempatKematian" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Tanggal meninggal<input x-model="form.tanggalKematian" type="date" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Nomor akta kematian<input x-model="form.aktaKematian" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Tanggal akta kematian<input x-model="form.tanggalAktaKematian" type="date" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Nomor surat keterangan DPW/AHU<input x-model="form.nomorDpw" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Tanggal surat DPW/AHU<input x-model="form.tanggalDpw" type="date" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Status pencatatan DPW/AHU<input x-model="form.statusPencatatan" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
                <label class="text-sm font-semibold text-slate-700">Nomor akta wasiat<input x-model="form.nomorAkta" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700">Tanggal akta wasiat<input x-model="form.tanggalAkta" type="date" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm" required></label>
                <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Notaris pembuat dan kedudukan<input x-model="form.notaris" type="text" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
            </div>
            <div class="mt-6 grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700">Status perkawinan<select x-model="form.statusPerkawinan" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"><option value="">Pilih status</option><option>Kawin</option><option>Tidak Kawin</option></select></label>
                <label class="text-sm font-semibold text-slate-700">Memiliki anak kandung?<select x-model="form.memilikiAnak" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"><option value="">Pilih</option><option>Ada</option><option>Tidak Ada</option></select></label>
            </div>
            <div class="mt-6 flex justify-between"><button type="button" @click="currentStep = 1" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Kembali</button><button type="button" @click="continueData()" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Lanjutkan</button></div>
        </section>

        <section x-show="currentStep === 3" x-cloak class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-xs font-medium text-slate-500">Tahap 3 dari 5 · Dokumen</p><h2 class="mt-1 text-xl font-bold text-slate-900">Unggah dokumen persyaratan</h2>
            <p class="mt-2 text-sm text-slate-600">Unggah dokumen resmi atau hasil pindai yang jelas dalam format PDF. Dokumen bertanda wajib perlu dilengkapi.</p>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <template x-for="doc in documents" :key="doc"><label class="rounded-xl border border-slate-200 p-4 text-sm font-semibold text-slate-800"><span x-text="doc"></span><input type="file" accept="application/pdf,.pdf" class="mt-3 block w-full text-xs text-slate-500 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700"></label></template>
            </div>
            <p class="mt-4 text-xs text-slate-500">Berkas PDF maksimal 5 MB per dokumen. Dokumen pasangan dan ahli waris dilengkapi sesuai data keluarga yang diisikan.</p>
            <div class="mt-6 flex justify-between"><button type="button" @click="currentStep = 2" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Kembali</button><button type="button" @click="currentStep = 4; furthestStep = Math.max(furthestStep, 4)" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Lanjutkan</button></div>
        </section>

        <section x-show="currentStep === 4" x-cloak class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-xs font-medium text-slate-500">Tahap 4 dari 5 · Pesan voucher PNBP SIMPADHU</p><h2 class="mt-1 text-xl font-bold text-slate-900">Petunjuk pemesanan voucher</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">Pesan satu voucher PNBP melalui laman resmi SIMPADHU Direktorat Jenderal Administrasi Hukum Umum menggunakan data akun Notaris PanduBHP.</p>
            <a href="https://ahu.go.id/billing/voucher/tambah" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Buka SIMPADHU AHU ↗</a>
            <div class="mt-5 rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm leading-relaxed text-blue-950">Isi layanan jasa hukum <strong>Balai Harta Peninggalan dan Kurator Negara – Pewarisan</strong>, pilih kantor BHP yang sesuai, lalu masukkan kode voucher di bawah ini.</div>
            <label class="mt-5 block text-sm font-semibold text-slate-700">Kode voucher PNBP<input x-model="form.voucher" inputmode="numeric" maxlength="16" class="mt-1.5 w-full rounded-lg border-slate-300 font-mono text-sm sm:max-w-md" placeholder="Masukkan kode voucher"></label>
            <div class="mt-6 flex justify-between"><button type="button" @click="currentStep = 3" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Kembali</button><button type="button" @click="currentStep = 5; furthestStep = 5" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Lihat pratinjau</button></div>
        </section>

        <section x-show="currentStep === 5" x-cloak class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-xs font-medium text-slate-500">Tahap 5 dari 5 · Pratinjau dan pengajuan</p><h2 class="mt-1 text-xl font-bold text-slate-900">Periksa kembali data layanan</h2>
            <dl class="mt-5 divide-y divide-slate-100 rounded-xl border border-slate-200 px-4">
                <template x-for="[label, value] in [['Jenis pendaftaran', registrationType === 'tertutup' ? 'Wasiat tertutup/rahasia' : 'Wasiat terbuka/umum'], ['Nomor layanan', serviceNumber || '-'], ['Nama Pewasiat', form.nama || '-'], ['Dahulu bernama', form.dahuluBernama || '-'], ['Alias', form.alias || '-'], ['NIK Pewasiat', form.nik || '-'], ['Jenis kelamin', form.jenisKelamin || '-'], ['Tempat/tanggal lahir', [form.tempatLahir, form.tanggalLahir].filter(Boolean).join(', ') || '-'], ['Alamat terakhir', form.alamat || '-'], ['Tempat meninggal', form.tempatKematian || '-'], ['Tanggal meninggal', form.tanggalKematian || '-'], ['Nomor akta kematian', form.aktaKematian || '-'], ['Tanggal akta kematian', form.tanggalAktaKematian || '-'], ['Nomor surat DPW/AHU', form.nomorDpw || '-'], ['Tanggal surat DPW/AHU', form.tanggalDpw || '-'], ['Status pencatatan', form.statusPencatatan || '-'], ['Nomor akta wasiat', form.nomorAkta || '-'], ['Tanggal akta wasiat', form.tanggalAkta || '-'], ['Notaris dan kedudukan', form.notaris || '-'], ['Status perkawinan', form.statusPerkawinan || '-'], ['Anak kandung', form.memilikiAnak || '-'], ['Kode voucher', form.voucher || '-']]" :key="label">
                    <div class="grid gap-1 py-3 sm:grid-cols-3"><dt class="text-xs font-semibold text-slate-500" x-text="label"></dt><dd class="text-sm font-medium text-slate-900 sm:col-span-2" x-text="value"></dd></div>
                </template>
            </dl>
            <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-950">Tampilan ini sudah terpasang pada menu layanan. Pengiriman dan penyimpanan pengajuan Pendaftaran Wasiat Tercatat belum tersedia pada backend portal.</p>
            <div class="mt-6 flex justify-between"><button type="button" @click="currentStep = 4" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Kembali</button><a href="{{ route('dashboard') }}" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Selesai</a></div>
        </section>
    </main>

    <script>
            function pendaftaranWasiat() {
                return {
                    currentStep: 1,
                    furthestStep: 1,
                    registrationType: '',
                    serviceNumber: '',
                    steps: ['Jenis layanan', 'Data layanan', 'Dokumen', 'Voucher PNBP', 'Pratinjau'],
                    documents: ['Akta Kematian Pewasiat', 'Surat Keterangan DPW Ditjen AHU', 'Salinan Akta Wasiat', 'Buku Nikah / Akta Perkawinan Pewasiat', 'Penetapan Ganti Nama Pewasiat (jika ada)', 'Kartu Keluarga pasangan/ahli waris', 'KTP / Paspor pasangan/ahli waris', 'Akta lahir pasangan/ahli waris', 'Penetapan Ganti Nama ahli waris (jika ada)'],
                    form: { nama: '', nik: '', dahuluBernama: '', alias: '', jenisKelamin: '', tempatLahir: '', tanggalLahir: '', alamat: '', tempatKematian: '', tanggalKematian: '', aktaKematian: '', tanggalAktaKematian: '', nomorDpw: '', tanggalDpw: '', statusPencatatan: '', nomorAkta: '', tanggalAkta: '', notaris: '', statusPerkawinan: '', memilikiAnak: '', voucher: '' },
                    nextStep() {
                        if (!this.registrationType) {
                            window.alert('Pilih jenis pendaftaran terlebih dahulu.');
                            return;
                        }
                        if (this.registrationType === 'tertutup' && !this.serviceNumber.trim()) {
                            window.alert('Masukkan nomor layanan pembukaan dan pembacaan wasiat tertutup/rahasia.');
                            return;
                        }
                        this.currentStep = 2;
                        this.furthestStep = Math.max(this.furthestStep, 2);
                    },
                    continueData() {
                        if (!this.form.nama.trim() || !/^\d{16}$/.test(this.form.nik) || !this.form.tempatKematian.trim() || !this.form.tanggalKematian || !this.form.aktaKematian.trim() || !this.form.tanggalAktaKematian || !this.form.nomorDpw.trim() || !this.form.tanggalDpw || !this.form.nomorAkta.trim() || !this.form.tanggalAkta) {
                            window.alert('Lengkapi data wajib. NIK Pewasiat harus terdiri dari 16 angka.');
                            return;
                        }
                        this.currentStep = 3;
                        this.furthestStep = Math.max(this.furthestStep, 3);
                    },
                };
            }
    </script>
</x-portal-layout>
