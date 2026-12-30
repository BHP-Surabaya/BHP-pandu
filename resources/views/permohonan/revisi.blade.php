<x-portal-layout>
    <x-slot name="title">
        Revisi Permohonan {{ $permohonan->nomor_permohonan }}
    </x-slot>

    @php
        $pewasiat = $permohonan->pewasiat;
        $firstPasangan = $pewasiat?->pasangans?->first();

        $initialPasangans = old('pasangans');
        if ($initialPasangans === null) {
            $initialPasangans = $pewasiat?->pasangans?->map(fn ($p): array => [
                'nama_lengkap' => $p->nama_lengkap ?? '',
                'status_kehidupan' => $p->status_kehidupan ?? 'hidup',
                'nik' => $p->isMeninggal() ? '' : ($p->nik ?? ''),
                'jenis_kelamin' => $p->isMeninggal() ? '' : ($p->jenis_kelamin ?? ''),
            ])->values()->all() ?: [['nama_lengkap' => '', 'status_kehidupan' => 'hidup', 'nik' => '', 'jenis_kelamin' => '']];
        }

        $initialAnaks = old('anak');
        if ($initialAnaks === null) {
            $initialAnaks = $pewasiat?->ahliWaris?->map(fn ($a): array => [
                'nama_lengkap' => $a->nama_lengkap ?? '',
                'status_kehidupan' => $a->status_kehidupan ?? 'hidup',
                'nik' => $a->isMeninggal() ? '' : ($a->nik ?? ''),
                'jenis_kelamin' => $a->isMeninggal() ? '' : ($a->jenis_kelamin ?? ''),
                'tempat_tanggal_lahir' => $a->isMeninggal() ? '' : ($a->tempat_lahir ?? ''),
                'alamat' => $a->isMeninggal() ? '' : ($a->alamat ?? ''),
            ])->values()->all() ?: [['nama_lengkap' => '', 'status_kehidupan' => 'hidup', 'nik' => '', 'jenis_kelamin' => '', 'tempat_tanggal_lahir' => '', 'alamat' => '']];
        }

        $initialMemilikiAnak = old('memiliki_anak', ($pewasiat?->ahliWaris?->isNotEmpty() ?? false) ? 'ada' : 'tidak_ada');
        $initialFiles = collect(array_keys($documentLabels))->mapWithKeys(fn (string $k): array => [$k => null])->all();
        $initialErrors = collect(array_keys($documentLabels))->mapWithKeys(fn (string $k): array => [$k => ''])->all();
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6" x-data="{
        statusKawin: @js(old('status_kawin', $pewasiat?->status_kawin ?? 'tidak_kawin')),
        memilikiAnak: @js($initialMemilikiAnak),
        pasangans: @js($initialPasangans),
        anakList: @js($initialAnaks),
        files: @js($initialFiles),
        localPreviewUrls: @js($initialFiles),
        fileErrors: @js($initialErrors),
        tambahPasangan() {
            this.pasangans.push({ nama_lengkap: '', status_kehidupan: 'hidup', nik: '', jenis_kelamin: '' });
        },
        hapusPasangan(index) {
            if (this.pasangans.length > 1) {
                this.pasangans.splice(index, 1);
            }
        },
        tambahAnak() {
            this.anakList.push({ nama_lengkap: '', status_kehidupan: 'hidup', nik: '', jenis_kelamin: '', tempat_tanggal_lahir: '', alamat: '' });
        },
        hapusAnak(index) {
            if (this.anakList.length > 1) {
                this.anakList.splice(index, 1);
            }
        },
        handleFileChange(event, key) {
            this.fileErrors[key] = '';
            if (this.localPreviewUrls[key]) {
                URL.revokeObjectURL(this.localPreviewUrls[key]);
                this.localPreviewUrls[key] = null;
            }
            const file = event.target.files[0];
            if (!file) {
                this.files[key] = null;
                return;
            }
            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
            if (!isPdf) {
                this.fileErrors[key] = 'Format berkas revisi wajib berupa PDF (.pdf).';
                event.target.value = '';
                this.files[key] = null;
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                this.fileErrors[key] = 'Ukuran berkas melebihi batas maksimal 10 MB.';
                event.target.value = '';
                this.files[key] = null;
                return;
            }
            this.files[key] = {
                name: file.name,
                size: (file.size / 1024 / 1024).toFixed(2) + ' MB'
            };
            this.localPreviewUrls[key] = URL.createObjectURL(file);
        },
        openPreview(title, url, subtitle = '') {
            if (!url) return;
            window.dispatchEvent(new CustomEvent('open-document-preview', {
                detail: { title, subtitle, url, mime: 'application/pdf' }
            }));
        }
    }">
        <!-- Back -->
        <div>
            <a href="{{ route('permohonan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-gray-900 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Histori Permohonan</span>
            </a>
        </div>

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                        Perlu Revisi
                    </span>
                    <span class="font-mono text-xs font-bold text-[#0c2a55]">
                        {{ $permohonan->nomor_permohonan }}
                    </span>
                </div>
                <h1 class="text-2xl font-extrabold text-[#0c2a55] tracking-tight mt-1">
                    Perbaikan Data &amp; Dokumen Revisi
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                    Lengkapi data atau unggah dokumen perbaikan sesuai catatan verifikator. Data dan dokumen sebelum revisi tetap tersimpan pada riwayat dan tidak ditimpa.
                </p>
            </div>
        </div>

        <!-- BANNER ALASAN REVISI (PROMINENT) -->
        <div class="rounded-2xl border-2 border-rose-300 bg-gradient-to-br from-rose-50 via-white to-amber-50/40 p-5 sm:p-6 shadow-sm space-y-3">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm sm:text-base font-extrabold text-rose-950">
                            Alasan &amp; Catatan Revisi dari Verifikator
                        </h2>
                        @if ($permohonan->diverifikasi_oleh || $permohonan->tanggal_diverifikasi)
                            <span class="text-[11px] font-semibold text-rose-700 bg-rose-100/80 px-2.5 py-0.5 rounded-full">
                                {{ $permohonan->diverifikasi_oleh ?? 'Tim Verifikator BHP' }}
                                @if ($permohonan->tanggal_diverifikasi)
                                    &middot; {{ $permohonan->tanggal_diverifikasi->translatedFormat('d M Y, H:i') }} WIB
                                @endif
                            </span>
                        @endif
                    </div>
                    <div class="p-3.5 rounded-xl bg-white border border-rose-200 text-xs sm:text-sm text-gray-800 whitespace-pre-line leading-relaxed">
                        {{ $permohonan->catatan_revisi ?: 'Verifikator meminta perbaikan kelengkapan data dan/atau dokumen persyaratan.' }}
                    </div>
                    <p class="text-[11px] text-rose-800/90 font-medium">
                        Catatan: Anda cukup memperbaiki kolom data atau mengunggah ulang dokumen yang diminta. Data &amp; berkas lama tetap tersimpan utuh sebagai arsip sebelum revisi.
                    </p>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <div class="font-bold mb-1">Periksa kembali isian revisi Anda:</div>
                <ul class="list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('permohonan.revisi.store', $permohonan->id) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <!-- BAGIAN 1: REVISI DATA PEWASIAT & KELUARGA (PRE-FILLED) -->
            @if ($pewasiat)
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                    <div class="bg-[#faf7fd] px-6 py-4 border-b border-purple-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-full bg-[#4a1d84] text-white font-bold text-xs flex items-center justify-center">1</span>
                            <div>
                                <h3 class="text-base font-bold text-[#2e1065]">Perbaikan Data Pewasiat, Pasangan &amp; Anak</h3>
                                <p class="text-xs text-gray-500">Seluruh data sebelumnya sudah dimuat. Ubah hanya bagian yang perlu diperbaiki.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label for="nama_lengkap" class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap Pewasiat</label>
                                <input id="nama_lengkap" name="nama_lengkap" type="text" value="{{ old('nama_lengkap', $pewasiat->nama_lengkap) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#4a1d84]/20 focus:border-[#4a1d84]" />
                            </div>
                            <div>
                                <label for="ganti_nama" class="block text-xs font-semibold text-gray-700 mb-1">Ganti Nama</label>
                                <input id="ganti_nama" name="ganti_nama" type="text" value="{{ old('ganti_nama', $pewasiat->ganti_nama ?: $pewasiat->dahulu_bernama) }}"
                                       placeholder="Nama sebelum ganti nama (opsional)"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#4a1d84]/20 focus:border-[#4a1d84]" />
                            </div>
                            <div>
                                <label for="beda_nama" class="block text-xs font-semibold text-gray-700 mb-1">Beda Nama</label>
                                <input id="beda_nama" name="beda_nama" type="text" value="{{ old('beda_nama', $pewasiat->beda_nama ?: $pewasiat->alias) }}"
                                       placeholder="Perbedaan nama pada dokumen (opsional)"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#4a1d84]/20 focus:border-[#4a1d84]" />
                            </div>
                            <div>
                                <label for="nik" class="block text-xs font-semibold text-gray-700 mb-1">NIK Pewasiat</label>
                                <input id="nik" name="nik" type="text" maxlength="16" value="{{ old('nik', $pewasiat->nik) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#4a1d84]/20 focus:border-[#4a1d84]" />
                            </div>
                            <div>
                                <label for="jenis_kelamin" class="block text-xs font-semibold text-gray-700 mb-1">Jenis Kelamin</label>
                                <select id="jenis_kelamin" name="jenis_kelamin" class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800">
                                    <option value="L" {{ old('jenis_kelamin', $pewasiat->jenis_kelamin) === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="P" {{ old('jenis_kelamin', $pewasiat->jenis_kelamin) === 'P' ? 'selected' : '' }}>Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label for="tempat_lahir" class="block text-xs font-semibold text-gray-700 mb-1">Tempat Lahir</label>
                                <input id="tempat_lahir" name="tempat_lahir" type="text" value="{{ old('tempat_lahir', $pewasiat->tempat_lahir) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                            <div>
                                <label for="tanggal_lahir" class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Lahir</label>
                                <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir', $pewasiat->tanggal_lahir?->format('Y-m-d')) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="tempat_tinggal_terakhir" class="block text-xs font-semibold text-gray-700 mb-1">Tempat Tinggal Terakhir</label>
                                <textarea id="tempat_tinggal_terakhir" name="tempat_tinggal_terakhir" rows="2"
                                          class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800">{{ old('tempat_tinggal_terakhir', $pewasiat->tempat_tinggal_terakhir) }}</textarea>
                            </div>
                            <div>
                                <label for="tempat_kematian" class="block text-xs font-semibold text-gray-700 mb-1">Tempat Kematian</label>
                                <input id="tempat_kematian" name="tempat_kematian" type="text" value="{{ old('tempat_kematian', $pewasiat->tempat_kematian) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                            <div>
                                <label for="tanggal_kematian" class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Kematian</label>
                                <input id="tanggal_kematian" name="tanggal_kematian" type="date" value="{{ old('tanggal_kematian', $pewasiat->tanggal_kematian?->format('Y-m-d')) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                            <div>
                                <label for="nomor_akta_kematian" class="block text-xs font-semibold text-gray-700 mb-1">Nomor Akta Kematian</label>
                                <input id="nomor_akta_kematian" name="nomor_akta_kematian" type="text" value="{{ old('nomor_akta_kematian', $pewasiat->nomor_akta_kematian) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                            <div>
                                <label for="tanggal_akta_kematian" class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Akta Kematian</label>
                                <input id="tanggal_akta_kematian" name="tanggal_akta_kematian" type="date" value="{{ old('tanggal_akta_kematian', $pewasiat->tanggal_akta_kematian?->format('Y-m-d')) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                            <div>
                                <label for="nomor_surat_dpw" class="block text-xs font-semibold text-gray-700 mb-1">Nomor Surat DPW AHU</label>
                                <input id="nomor_surat_dpw" name="nomor_surat_dpw" type="text" value="{{ old('nomor_surat_dpw', $pewasiat->nomor_surat_dpw) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                            <div>
                                <label for="nomor_akta_penyimpanan" class="block text-xs font-semibold text-gray-700 mb-1">Nomor Akta Penyimpanan</label>
                                <input id="nomor_akta_penyimpanan" name="nomor_akta_penyimpanan" type="text" value="{{ old('nomor_akta_penyimpanan', $pewasiat->nomor_akta_penyimpanan) }}"
                                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm text-gray-800" />
                            </div>
                        </div>

                        <!-- Data Pasangan -->
                        <div class="pt-4 border-t border-gray-100 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-[#2e1065]">Data Perkawinan &amp; Pasangan</h4>
                                <div class="flex items-center gap-4 text-xs">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="status_kawin" value="tidak_kawin" x-model="statusKawin" class="text-[#4a1d84]" />
                                        <span>Tidak Kawin</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="status_kawin" value="kawin" x-model="statusKawin" class="text-[#4a1d84]" />
                                        <span>Kawin</span>
                                    </label>
                                </div>
                            </div>

                            <div x-show="statusKawin === 'kawin'" x-cloak class="space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-gray-50 p-4 rounded-xl border border-gray-200">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-1">Jenis Dokumen Perkawinan</label>
                                        <input type="text" name="jenis_dokumen_perkawinan" value="{{ old('jenis_dokumen_perkawinan', $firstPasangan?->bukti_perkawinan) }}" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-1">Nomor Dokumen Perkawinan</label>
                                        <input type="text" name="nomor_dokumen_perkawinan" value="{{ old('nomor_dokumen_perkawinan', $firstPasangan?->nomor_bukti_perkawinan) }}" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tanggal Perkawinan</label>
                                        <input type="date" name="tanggal_perkawinan" value="{{ old('tanggal_perkawinan', $firstPasangan?->tanggal_kawin?->format('Y-m-d')) }}" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                    </div>
                                </div>

                                <template x-for="(pasangan, index) in pasangans" :key="index">
                                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-4 text-xs">
                                                <span class="font-bold text-gray-700" x-text="'Pasangan ' + (index + 1)"></span>
                                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                                    <input type="radio" :name="'pasangans[' + index + '][status_kehidupan]'" value="hidup" x-model="pasangan.status_kehidupan" class="text-[#4a1d84]" />
                                                    <span>Masih Hidup</span>
                                                </label>
                                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                                    <input type="radio" :name="'pasangans[' + index + '][status_kehidupan]'" value="meninggal" x-model="pasangan.status_kehidupan" @change="pasangan.nik=''; pasangan.jenis_kelamin='';" class="text-[#4a1d84]" />
                                                    <span>Sudah Meninggal</span>
                                                </label>
                                            </div>
                                            <button type="button" x-show="pasangans.length > 1" @click="hapusPasangan(index)" class="text-xs text-rose-600 font-semibold cursor-pointer">Hapus</button>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div :class="pasangan.status_kehidupan === 'meninggal' ? 'sm:col-span-3' : ''">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Nama Lengkap Pasangan</label>
                                                <input type="text" :name="'pasangans[' + index + '][nama_lengkap]'" x-model="pasangan.nama_lengkap" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                            </div>
                                            <div x-show="pasangan.status_kehidupan !== 'meninggal'">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">NIK Pasangan</label>
                                                <input type="text" maxlength="16" :name="'pasangans[' + index + '][nik]'" x-model="pasangan.nik" :disabled="pasangan.status_kehidupan === 'meninggal'" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                            </div>
                                            <div x-show="pasangan.status_kehidupan !== 'meninggal'">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Jenis Kelamin</label>
                                                <select :name="'pasangans[' + index + '][jenis_kelamin]'" x-model="pasangan.jenis_kelamin" :disabled="pasangan.status_kehidupan === 'meninggal'" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs">
                                                    <option value="">Pilih</option>
                                                    <option value="L">Laki-laki</option>
                                                    <option value="P">Perempuan</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <button type="button" @click="tambahPasangan()" class="text-xs font-bold text-[#4a1d84] hover:underline cursor-pointer">+ Tambah Pasangan</button>
                            </div>
                        </div>

                        <!-- Data Anak -->
                        <div class="pt-4 border-t border-gray-100 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-[#2e1065]">Data Anak Pewasiat</h4>
                                <div class="flex items-center gap-4 text-xs">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="memiliki_anak" value="tidak_ada" x-model="memilikiAnak" class="text-[#4a1d84]" />
                                        <span>Tidak Ada</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" name="memiliki_anak" value="ada" x-model="memilikiAnak" class="text-[#4a1d84]" />
                                        <span>Ada</span>
                                    </label>
                                </div>
                            </div>

                            <div x-show="memilikiAnak === 'ada'" x-cloak class="space-y-3">
                                <template x-for="(anak, index) in anakList" :key="index">
                                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-4 text-xs">
                                                <span class="font-bold text-gray-700" x-text="'Anak ' + (index + 1)"></span>
                                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                                    <input type="radio" :name="'anak[' + index + '][status_kehidupan]'" value="hidup" x-model="anak.status_kehidupan" class="text-[#4a1d84]" />
                                                    <span>Masih Hidup</span>
                                                </label>
                                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                                    <input type="radio" :name="'anak[' + index + '][status_kehidupan]'" value="meninggal" x-model="anak.status_kehidupan" @change="anak.nik=''; anak.jenis_kelamin=''; anak.tempat_tanggal_lahir=''; anak.alamat='';" class="text-[#4a1d84]" />
                                                    <span>Sudah Meninggal</span>
                                                </label>
                                            </div>
                                            <button type="button" x-show="anakList.length > 1" @click="hapusAnak(index)" class="text-xs text-rose-600 font-semibold cursor-pointer">Hapus</button>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div :class="anak.status_kehidupan === 'meninggal' ? 'sm:col-span-2' : ''">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Nama Lengkap Anak</label>
                                                <input type="text" :name="'anak[' + index + '][nama_lengkap]'" x-model="anak.nama_lengkap" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                            </div>
                                            <div x-show="anak.status_kehidupan !== 'meninggal'">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">NIK Anak</label>
                                                <input type="text" maxlength="16" :name="'anak[' + index + '][nik]'" x-model="anak.nik" :disabled="anak.status_kehidupan === 'meninggal'" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                            </div>
                                            <div x-show="anak.status_kehidupan !== 'meninggal'">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Jenis Kelamin</label>
                                                <select :name="'anak[' + index + '][jenis_kelamin]'" x-model="anak.jenis_kelamin" :disabled="anak.status_kehidupan === 'meninggal'" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs">
                                                    <option value="">Pilih</option>
                                                    <option value="L">Laki-laki</option>
                                                    <option value="P">Perempuan</option>
                                                </select>
                                            </div>
                                            <div x-show="anak.status_kehidupan !== 'meninggal'">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tempat / Tanggal Lahir</label>
                                                <input type="text" :name="'anak[' + index + '][tempat_tanggal_lahir]'" x-model="anak.tempat_tanggal_lahir" :disabled="anak.status_kehidupan === 'meninggal'" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs" />
                                            </div>
                                            <div x-show="anak.status_kehidupan !== 'meninggal'" class="sm:col-span-2">
                                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Alamat Anak</label>
                                                <textarea :name="'anak[' + index + '][alamat]'" x-model="anak.alamat" :disabled="anak.status_kehidupan === 'meninggal'" rows="2" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <button type="button" @click="tambahAnak()" class="text-xs font-bold text-[#4a1d84] hover:underline cursor-pointer">+ Tambah Anak</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- BAGIAN 2: UPLOAD DOKUMEN REVISI (ARSIP SEBELUM REVISI TETAP TERSIMPAN) -->
            <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                <div class="bg-[#f0f6fc] px-6 py-4 border-b border-blue-100 flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-[#0066cc] text-white font-bold text-xs flex items-center justify-center">2</span>
                    <div>
                        <h3 class="text-base font-bold text-[#071d40]">Unggah Dokumen Revisi (Opsional Per Dokumen)</h3>
                        <p class="text-xs text-gray-500">Unggah hanya berkas PDF yang perlu diperbaiki. Berkas sebelumnya tetap tersimpan di riwayat dokumen dan tidak akan terhapus.</p>
                    </div>
                </div>

                <div class="p-6 divide-y divide-gray-100">
                    @foreach ($documentLabels as $key => $label)
                        @php
                            $currentDoc = $activeDokumens->get($key);
                            $archivedDocs = ($dokumenHistory->get($key) ?? collect())->where('is_active', false);
                        @endphp
                        <div class="py-4 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1.5 min-w-0">
                                <h4 class="text-sm font-bold text-gray-900">{{ $label }}</h4>

                                @if ($currentDoc)
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ $currentDoc->revisi_ke > 0 ? "Versi Revisi #{$currentDoc->revisi_ke}" : 'Dokumen Awal (Sebelum Revisi)' }}
                                        </span>
                                        <button type="button"
                                                @click="openPreview(@js($label), @js(route('secure.dokumen.show', $currentDoc->id)), 'Dokumen tersimpan saat ini')"
                                                class="text-[#0066cc] hover:underline font-bold cursor-pointer">
                                            Preview Dokumen Saat Ini
                                        </button>
                                    </div>
                                @else
                                    <p class="text-xs text-gray-400 italic">Belum ada dokumen pada kategori ini.</p>
                                @endif

                                @if ($archivedDocs->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-gray-500">
                                        <span class="font-semibold">Arsip sebelumnya:</span>
                                        @foreach ($archivedDocs as $oldDoc)
                                            <button type="button"
                                                    @click="openPreview(@js($label . ' (Arsip Sebelum Revisi)'), @js(route('secure.dokumen.show', $oldDoc->id)), 'Dokumen tersimpan sebelum revisi')"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold cursor-pointer">
                                                <span>{{ $oldDoc->revisi_ke > 0 ? "Revisi #{$oldDoc->revisi_ke}" : 'Awal' }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                <template x-if="files.{{ $key }}">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-rose-700 font-semibold">
                                        <span>File revisi baru: <strong x-text="files.{{ $key }}.name"></strong> (<span x-text="files.{{ $key }}.size"></span>)</span>
                                        <button type="button"
                                                @click="openPreview(@js($label . ' (Baru Dipilih)'), localPreviewUrls.{{ $key }}, files.{{ $key }}.name)"
                                                class="underline text-[#0066cc] cursor-pointer">
                                            Preview Baru
                                        </button>
                                    </div>
                                </template>
                                <p x-show="fileErrors.{{ $key }}" x-text="fileErrors.{{ $key }}" x-cloak class="text-xs text-red-600 font-medium"></p>
                            </div>

                            <div class="shrink-0">
                                <input type="file"
                                       name="{{ $key }}"
                                       x-ref="rev_input_{{ $key }}"
                                       @change="handleFileChange($event, '{{ $key }}')"
                                       accept=".pdf,application/pdf"
                                       class="hidden" />
                                <button type="button"
                                        @click="$refs.rev_input_{{ $key }}.click()"
                                        class="px-4 py-2 rounded-lg bg-[#0066cc] hover:bg-[#0052a3] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-xs transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                    </svg>
                                    <span x-text="files.{{ $key }} ? 'Ganti PDF Revisi' : 'Upload Revisi PDF'"></span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- BAGIAN 3: CATATAN PERBAIKAN PEMOHON -->
            <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6 space-y-3">
                <label for="catatan_pemohon" class="block text-sm font-bold text-[#0c2a55]">
                    Catatan Perbaikan dari Pemohon (Opsional)
                </label>
                <textarea id="catatan_pemohon"
                          name="catatan_pemohon"
                          rows="3"
                          placeholder="Jelaskan secara singkat data atau dokumen yang telah Anda perbaiki agar memudahkan verifikator..."
                          class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-[#0066cc]/20 focus:border-[#0066cc]">{{ old('catatan_pemohon') }}</textarea>
            </div>

            <!-- RIWAYAT REVISI SEBELUMNYA (JIKA SUDAH PERNAH REVISI) -->
            @if ($permohonan->revisis->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6 space-y-3">
                    <h3 class="text-sm font-bold text-[#0c2a55]">Riwayat Revisi Sebelumnya (Arsip Terjaga)</h3>
                    <div class="space-y-3">
                        @foreach ($permohonan->revisis as $rev)
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold text-[#0c2a55]">Revisi ke-{{ $rev->revisi_ke }}</span>
                                    <span class="text-gray-500">{{ $rev->submitted_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                                </div>
                                @if ($rev->alasan_revisi)
                                    <p class="text-gray-700"><span class="font-semibold">Alasan revisi:</span> {{ $rev->alasan_revisi }}</p>
                                @endif
                                @if ($rev->catatan_pemohon)
                                    <p class="text-gray-700"><span class="font-semibold">Catatan pemohon:</span> {{ $rev->catatan_pemohon }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- TOMBOL KIRIM -->
            <div class="flex items-center justify-end gap-3 pt-2 pb-12">
                <a href="{{ route('permohonan.index') }}"
                   class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                    Kirim Hasil Revisi
                </button>
            </div>
        </form>
    </div>

    <x-document-preview-modal />
</x-portal-layout>
