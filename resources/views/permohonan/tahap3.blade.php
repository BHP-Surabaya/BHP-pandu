<x-portal-layout>
    <x-slot name="title">
        Form Pengajuan Wasiat Tertutup - Tahap 3
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header: Pembukaan Wasiat Tertutup -->
        <div class="mb-2">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                Pembukaan Wasiat Tertutup
            </span>
        </div>

        <!-- Breadcrumb / Back button -->
        <div class="mb-3">
            <a href="{{ route('permohonan.tahap2', $permohonan->id) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-gray-900 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali</span>
            </a>
        </div>

        <!-- Header Title -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl sm:text-[28px] font-bold text-[#0f172a] tracking-tight">
                    Form Pengajuan Wasiat Tertutup
                </h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Lengkapi data di bawah ini untuk memulai proses pengajuan wasiat tertutup.
                </p>
            </div>
            <div>
                <button type="button" 
                        onclick="const input = document.getElementById('nomor_voucher'); if(input) { input.value = 'AHU-001008002-{{ $permohonan->id }}' + Math.floor(1000000 + Math.random() * 9000000); input.dispatchEvent(new Event('input')); }" 
                        class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-lg border border-purple-200 bg-purple-50 hover:bg-purple-100 text-[#4a1d84] shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4 text-[#4a1d84]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Isi Kode Voucher Dummy</span>
                </button>
            </div>
        </div>

        <!-- Stepper Progress Bar (Tahap 1, 2, 3, 4) -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-4 sm:p-5 mb-8 shadow-[0_2px_8px_rgba(0,0,0,0.02)]">
            <div class="flex items-center justify-between gap-2" style="display: flex; flex-direction: row; width: 100%;">
                <!-- Tahap 1 (Selesai/Link) -->
                <a href="{{ route('permohonan.create') }}" class="flex-1 flex items-center gap-3 group" style="flex: 1;">
                    <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center font-bold text-xs flex-shrink-0 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-gray-700 group-hover:text-purple-700 leading-tight transition">Tahap 1</div>
                        <div class="text-[11px] text-gray-500 hidden sm:block">Data Pewasiat</div>
                    </div>
                </a>

                <!-- Tahap 2 (Selesai/Link) -->
                <a href="{{ route('permohonan.tahap2', $permohonan->id) }}" class="flex-1 flex items-center gap-3 border-l border-gray-100 pl-3 sm:pl-6 group" style="flex: 1; border-left: 1px solid #f3f4f6; padding-left: 1rem;">
                    <div class="w-8 h-8 rounded-full bg-emerald-50 group-hover:bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center font-bold text-xs flex-shrink-0 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-gray-700 group-hover:text-purple-700 leading-tight transition">Tahap 2</div>
                        <div class="text-[11px] text-gray-500 hidden sm:block">Upload Berkas</div>
                    </div>
                </a>

                <!-- Tahap 3 (Active) -->
                <div class="flex-1 flex items-center gap-3 border-l border-gray-100 pl-3 sm:pl-6" style="flex: 1; border-left: 1px solid #f3f4f6; padding-left: 1rem;">
                    <div class="w-8 h-8 rounded-full bg-[#0b2942] text-white flex items-center justify-center font-bold text-xs flex-shrink-0 shadow-sm">
                        3
                    </div>
                    <div>
                        <div class="text-xs font-bold text-[#0b2942] leading-tight">Tahap 3</div>
                        <div class="text-[11px] text-gray-600 font-medium hidden sm:block">Voucher PNBP</div>
                    </div>
                </div>

                <!-- Tahap 4 (Link) -->
                <a href="{{ route('permohonan.tahap4', $permohonan->id) }}" class="flex-1 flex items-center gap-3 border-l border-gray-100 pl-3 sm:pl-6 group" style="flex: 1; border-left: 1px solid #f3f4f6; padding-left: 1rem;">
                    <div class="w-8 h-8 rounded-full bg-gray-100 group-hover:bg-purple-50 border border-gray-200 group-hover:border-purple-300 text-gray-400 group-hover:text-purple-700 flex items-center justify-center font-bold text-xs flex-shrink-0 transition">
                        4
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-gray-400 group-hover:text-purple-700 leading-tight transition">Tahap 4</div>
                        <div class="text-[11px] text-gray-400 hidden sm:block">Preview Data</div>
                    </div>
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-sm text-green-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <div class="font-bold flex items-center gap-2 mb-1">
                    <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Terdapat kesalahan pada data Tahap 3:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 ml-6">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $existingNomorVoucher = $permohonan->voucher?->nomor_voucher;
            $displayNomorVoucher = ($existingNomorVoucher && ! str_starts_with($existingNomorVoucher, 'PENDING-'))
                ? $existingNomorVoucher
                : '';
            $hasExistingBuktiBayar = ! empty($permohonan->voucher?->file_voucher);
        @endphp

        <form action="{{ route('permohonan.tahap3.store', $permohonan->id) }}"
              method="POST"
              enctype="multipart/form-data"
              x-data="{
                  hasExistingBuktiBayar: @js($hasExistingBuktiBayar),
                  fileName: '',
                  fileSize: '',
                  previewUrl: null,
                  clientError: '',
                  handleProofChange(event) {
                      this.clientError = '';
                      if (this.previewUrl) {
                          URL.revokeObjectURL(this.previewUrl);
                          this.previewUrl = null;
                      }

                      const file = event.target.files[0];
                      if (!file) {
                          this.fileName = '';
                          this.fileSize = '';
                          return;
                      }

                      const ext = file.name.split('.').pop()?.toLowerCase() || '';
                      const allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
                      const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
                      if (!allowedExts.includes(ext) && !allowedTypes.includes(file.type)) {
                          this.clientError = 'Format bukti bayar harus berupa JPG, JPEG, PNG, atau PDF.';
                          event.target.value = '';
                          this.fileName = '';
                          this.fileSize = '';
                          return;
                      }

                      if (file.size > 5 * 1024 * 1024) {
                          this.clientError = 'Ukuran file bukti bayar maksimal 5 MB.';
                          event.target.value = '';
                          this.fileName = '';
                          this.fileSize = '';
                          return;
                      }

                      this.fileName = file.name;
                      this.fileSize = (file.size / 1024 / 1024).toFixed(2) + ' MB';

                      if (['jpg', 'jpeg', 'png'].includes(ext) || file.type.startsWith('image/')) {
                          this.previewUrl = URL.createObjectURL(file);
                      }
                  },
                  clearSelection() {
                      if (this.previewUrl) {
                          URL.revokeObjectURL(this.previewUrl);
                          this.previewUrl = null;
                      }
                      if (this.$refs.buktiInput) {
                          this.$refs.buktiInput.value = '';
                      }
                      this.fileName = '';
                      this.fileSize = '';
                      this.clientError = '';
                  },
                  handleSubmit(event) {
                      const hasSelectedFile = Boolean(this.fileName) || Boolean(this.$refs.buktiInput?.files?.length);
                      if (!this.hasExistingBuktiBayar && !hasSelectedFile) {
                          event.preventDefault();
                          this.clientError = 'Bukti sudah bayar wajib diunggah (JPG, JPEG, PNG, atau PDF) sebelum melanjutkan ke Tahap 4.';
                          this.$refs.card_bukti_bayar?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                      }
                  }
              }"
              @submit="handleSubmit($event)">
            @csrf

            <!-- Card Utama: Panduan Pemesanan di SIMPADHU AHU -->
            <div class="bg-white rounded-xl border border-purple-100/90 shadow-[0_2px_12px_rgba(0,0,0,0.03)] overflow-hidden">
                <!-- Header Card -->
                <div class="bg-[#faf7fd] px-6 py-4 border-b border-purple-100/80 flex items-center gap-3">
                    <div class="w-6 h-6 rounded-full border border-purple-600 text-purple-700 flex items-center justify-center font-bold text-xs flex-shrink-0">
                        i
                    </div>
                    <h3 class="text-base font-bold text-[#2e1065]">
                        Panduan Pemesanan di SIMPADHU AHU
                    </h3>
                </div>

                <!-- Body Card -->
                <div class="p-6 sm:p-7 space-y-6">
                    <!-- Tombol Buka Portal SIMPADHU AHU -->
                    <div>
                        <a href="https://ahu.go.id/billing/voucher/tambah/id/001008/sub/001008002" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#facc15] hover:bg-[#eab308] text-gray-900 font-bold text-xs rounded-lg shadow-sm transition duration-150 cursor-pointer">
                            <span>Buka Portal SIMPADHU AHU</span>
                            <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </a>
                    </div>

                    <!-- List Panduan Berurutan -->
                    <div class="space-y-4">
                        <!-- Langkah 1 -->
                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-full bg-purple-100 text-[#4a1d84] font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5">
                                1
                            </div>
                            <p class="text-sm text-gray-700 font-medium leading-relaxed pt-0.5">
                                Klik tombol <strong>Buka Portal SIMPADHU AHU</strong> di atas. Halaman akan otomatis mengarahkan ke formulir pemesanan voucher layanan <em>Balai Harta Peninggalan &bull; Pewarisan</em>.
                            </p>
                        </div>

                        <!-- Langkah 2 -->
                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-full bg-purple-100 text-[#4a1d84] font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5">
                                2
                            </div>
                            <div class="space-y-3 flex-1">
                                <p class="text-sm text-gray-700 font-medium leading-relaxed pt-0.5">
                                    Pada formulir SIMPADHU AHU yang terbuka, silakan pilih opsi berikut:
                                </p>

                                <!-- Box Pilihan Layanan AHU -->
                                <div class="bg-amber-50/70 border border-amber-200/90 rounded-xl p-4 sm:p-5 space-y-3 text-xs sm:text-sm text-gray-800">
                                    <div class="flex items-center gap-2 text-amber-900 font-bold text-xs uppercase tracking-wider">
                                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                        </svg>
                                        <span>Pilihan Yang Harus Dipilih di Portal AHU</span>
                                    </div>

                                    <div class="space-y-2.5 pt-1">
                                        <div class="grid grid-cols-1 sm:grid-cols-[290px_minmax(0,1fr)] items-start sm:items-center gap-2 sm:gap-4 p-3 rounded-lg bg-white border border-amber-200/60 shadow-2xs">
                                            <div class="flex items-center gap-2.5">
                                                <span class="w-5 h-5 rounded-md bg-blue-100 text-[#0b2e66] font-bold text-[10px] flex items-center justify-center shrink-0">A</span>
                                                <span class="font-semibold text-gray-700">Pelayanan Jasa Hukum</span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 pl-7 sm:pl-0 text-xs">
                                                <span class="font-bold text-[#0b2e66]">Balai Harta Peninggalan &bull; Pewarisan</span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">Sudah Otomatis Terpilih</span>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-[290px_minmax(0,1fr)] items-start sm:items-center gap-2 sm:gap-4 p-3 rounded-lg bg-white border border-amber-300 shadow-2xs">
                                            <div class="flex items-center gap-2.5">
                                                <span class="w-5 h-5 rounded-md bg-amber-100 text-amber-900 font-bold text-[10px] flex items-center justify-center shrink-0">B</span>
                                                <span class="font-semibold text-gray-700">Kolom "Kantor BHP"</span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 pl-7 sm:pl-0 text-xs">
                                                <span class="text-slate-500 font-semibold">Pilih &rarr;</span>
                                                <span class="px-2.5 py-1 rounded-md bg-blue-50 border border-blue-200 font-extrabold text-[#1d68d8]">BHP SURABAYA</span>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-[290px_minmax(0,1fr)] items-start sm:items-center gap-2 sm:gap-4 p-3 rounded-lg bg-white border border-amber-300 shadow-2xs">
                                            <div class="flex items-center gap-2.5">
                                                <span class="w-5 h-5 rounded-md bg-amber-100 text-amber-900 font-bold text-[10px] flex items-center justify-center shrink-0">C</span>
                                                <span class="font-semibold text-gray-700">Kolom "Jenis Layanan / Sub-Transaksi"</span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 pl-7 sm:pl-0 text-xs">
                                                <span class="text-slate-500 font-semibold">Pilih &rarr;</span>
                                                <span class="px-2.5 py-1 rounded-md bg-blue-50 border border-blue-200 font-extrabold text-[#1d68d8]">Pembukaan Wasiat Tertutup/Rahasia</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @php
                                    $ahuApplicantFields = [
                                        [
                                            'key' => 'name',
                                            'label' => 'Nama Pemohon',
                                            'display' => $user->name,
                                            'copy' => $user->name,
                                            'mono' => false,
                                            'title' => 'Salin Nama',
                                        ],
                                        [
                                            'key' => 'nik',
                                            'label' => 'NIK / NPWP 16 Digit',
                                            'display' => $user->nik ?? '3171XXXXXXXXXXXX',
                                            'copy' => $user->nik ?? '',
                                            'mono' => true,
                                            'title' => 'Salin NIK',
                                        ],
                                        [
                                            'key' => 'email',
                                            'label' => 'Email Pemohon',
                                            'display' => $user->email,
                                            'copy' => $user->email,
                                            'mono' => false,
                                            'title' => 'Salin Email',
                                        ],
                                        [
                                            'key' => 'phone',
                                            'label' => 'Nomor HP',
                                            'display' => $user->phone ?? '0812XXXXXXXX',
                                            'copy' => $user->phone ?? '',
                                            'mono' => true,
                                            'title' => 'Salin No HP',
                                        ],
                                    ];
                                @endphp

                                <!-- Box Detail Formulir Data Pemohon -->
                                <div class="bg-gray-50/70 border border-gray-200/90 rounded-xl p-5 space-y-3 text-xs sm:text-sm text-gray-800" x-data="{ copied: '' }">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-gray-200/80">
                                        <div>
                                            <span class="font-bold text-gray-800 text-sm">Data Pemohon untuk Formulir AHU</span>
                                            <p class="text-[11px] text-slate-500 mt-0.5">Gunakan tombol salin untuk mempermudah pengisian di portal SIMPADHU</p>
                                        </div>
                                        <span class="self-start sm:self-auto px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#facc15] text-[#1e1b4b] shadow-xs shrink-0">
                                            DATA AKUN ANDA
                                        </span>
                                    </div>

                                    <div class="divide-y divide-gray-200/60">
                                        @foreach ($ahuApplicantFields as $field)
                                            <div class="grid grid-cols-1 sm:grid-cols-[200px_minmax(0,1fr)] items-start sm:items-center gap-1 sm:gap-4 px-2.5 py-2.5 rounded-lg hover:bg-white transition">
                                                <span class="text-gray-600 font-medium">{{ $field['label'] }}</span>
                                                <div class="flex flex-wrap items-center gap-2 min-w-0">
                                                    <span class="font-bold text-gray-900 break-all {{ $field['mono'] ? 'font-mono' : '' }}">{{ $field['display'] }}</span>
                                                    <button type="button"
                                                            @click="navigator.clipboard.writeText(@js($field['copy'])); copied = @js($field['key']); setTimeout(() => { if (copied === @js($field['key'])) copied = ''; }, 2000)"
                                                            class="inline-flex items-center gap-1 px-1.5 py-1 rounded-md hover:bg-slate-200/80 text-slate-500 hover:text-slate-800 transition cursor-pointer shrink-0"
                                                            title="{{ $field['title'] }}">
                                                        <svg x-show="copied !== @js($field['key'])" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184" />
                                                        </svg>
                                                        <span x-show="copied === @js($field['key'])" x-cloak class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                                            Tersalin
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach

                                        <div class="grid grid-cols-1 sm:grid-cols-[200px_minmax(0,1fr)] items-start sm:items-center gap-1 sm:gap-4 px-2.5 py-2.5 rounded-lg hover:bg-white transition">
                                            <span class="text-gray-600 font-medium">Jumlah Pembelian</span>
                                            <span class="font-bold text-gray-900">1</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Langkah 3 -->
                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-full bg-purple-100 text-[#4a1d84] font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5">
                                3
                            </div>
                            <p class="text-sm text-gray-700 font-medium leading-relaxed pt-0.5">
                                Centang kotak persetujuan Syarat &amp; Ketentuan.
                            </p>
                        </div>

                        <!-- Langkah 4 -->
                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-full bg-purple-100 text-[#4a1d84] font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5">
                                4
                            </div>
                            <p class="text-sm text-gray-700 font-medium leading-relaxed pt-0.5">
                                Klik tombol Simpan.
                            </p>
                        </div>

                        <!-- Langkah 5 -->
                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-full bg-purple-100 text-[#4a1d84] font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5">
                                5
                            </div>
                            <p class="text-sm text-gray-700 font-medium leading-relaxed pt-0.5">
                                Setelah berhasil disimpan, klik <strong>Download</strong> untuk mengunduh bukti pemesanan voucher Anda (berisi Kode Voucher &amp; Kode Billing).
                            </p>
                        </div>

                        <!-- Langkah 6: Input Kode Voucher Hasil dari AHU -->
                        <div class="flex items-start gap-3 pt-2">
                            <div class="w-6 h-6 rounded-full bg-[#0b2e66] text-white font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
                                6
                            </div>
                            <div class="space-y-3 flex-1">
                                <p class="text-sm text-gray-900 font-bold leading-relaxed pt-0.5">
                                    Masukkan Kode / Nomor Voucher yang Anda peroleh dari SIMPADHU AHU:
                                </p>

                                <div class="bg-blue-50/70 border border-blue-200/90 rounded-2xl p-5 space-y-3"
                                     x-data="{ 
                                         voucherVal: @js(old('nomor_voucher', $displayNomorVoucher)),
                                         setDummy(val) {
                                             this.voucherVal = val;
                                         },
                                         randomVoucher() {
                                             const rand = Math.floor(1000000 + Math.random() * 9000000);
                                             this.voucherVal = 'AHU-001008002-{{ $permohonan->id }}' + rand;
                                         }
                                     }">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                        <label for="nomor_voucher" class="block text-xs sm:text-sm font-extrabold text-[#071d40]">
                                            Nomor Voucher PNBP <span class="text-rose-500">*</span>
                                        </label>
                                        <button type="button" 
                                                @click="randomVoucher()" 
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg border border-purple-200 bg-purple-50 hover:bg-purple-100 text-[#4a1d84] shadow-2xs transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5 text-[#4a1d84]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                            </svg>
                                            <span>Acak Kode Dummy Baru</span>
                                        </button>
                                    </div>

                                    <div class="relative max-w-lg">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                            <svg class="w-5 h-5 text-[#1d68d8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z" />
                                            </svg>
                                        </div>
                                        <input type="text" 
                                               name="nomor_voucher" 
                                               id="nomor_voucher" 
                                               x-model="voucherVal"
                                               value="{{ old('nomor_voucher', $displayNomorVoucher) }}"
                                               placeholder="Contoh: AHU-001008002-XXXXXXXX atau Kode Billing" 
                                               class="w-full pl-11 pr-4 py-3 bg-white border border-blue-200 rounded-xl text-sm font-bold text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1d68d8] focus:border-transparent transition shadow-xs uppercase tracking-wide" />
                                    </div>

                                    <!-- Quick Dummy Badges (Guaranteed Unique) -->
                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        <span class="text-[11px] font-semibold text-slate-500">Pilihan Cepat Dummy Unik:</span>
                                        <button type="button" 
                                                @click="setDummy('AHU-001008002-{{ $permohonan->id }}' + Math.floor(1000000 + Math.random() * 9000000))" 
                                                class="px-2.5 py-1 bg-white hover:bg-blue-50 text-[#1d68d8] text-[11px] font-mono font-bold rounded-md border border-blue-200 transition cursor-pointer shadow-2xs">
                                            + Format AHU Baru
                                        </button>
                                        <button type="button" 
                                                @click="setDummy('82024092400{{ $permohonan->id }}' + Math.floor(1000 + Math.random() * 9000))" 
                                                class="px-2.5 py-1 bg-white hover:bg-amber-50 text-amber-800 text-[11px] font-mono font-bold rounded-md border border-amber-300 transition cursor-pointer shadow-2xs">
                                            + Format Billing Simponi (15 Digit)
                                        </button>
                                    </div>

                                    <p class="text-[11px] text-slate-600 leading-relaxed">
                                        Salin dan tempelkan Nomor Voucher yang tertera pada bukti unduhan SIMPADHU AHU Anda di atas sebelum menekan tombol <strong>Simpan &amp; Lanjut</strong>.
                                    </p>

                                    @error('nomor_voucher')
                                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Langkah 7: Unggah Bukti Sudah Bayar -->
                        <div class="flex items-start gap-3 pt-2" x-ref="card_bukti_bayar">
                            <div class="w-6 h-6 rounded-full bg-[#0b2e66] text-white font-bold text-xs flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
                                7
                            </div>
                            <div class="space-y-3 flex-1">
                                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                    <p class="text-sm text-gray-900 font-bold leading-relaxed">
                                        Unggah Bukti Sudah Bayar
                                    </p>
                                    <span class="text-[10px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200">Wajib</span>
                                </div>

                                <div class="bg-emerald-50/50 border rounded-2xl p-5 space-y-3 transition"
                                     :class="(clientError || {{ $errors->has('bukti_bayar') ? 'true' : 'false' }}) ? 'border-rose-400 ring-1 ring-rose-300' : 'border-emerald-200/80'">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                        <label for="bukti_bayar" class="block text-xs sm:text-sm font-extrabold text-[#071d40]">
                                            Foto / Dokumen Bukti Pembayaran PNBP <span class="text-rose-500">*</span>
                                        </label>

                                        @if ($hasExistingBuktiBayar)
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                    Sudah Diunggah
                                                </span>
                                                <button type="button"
                                                        onclick="window.dispatchEvent(new CustomEvent('open-document-preview', { detail: { title: 'Bukti Pembayaran PNBP', subtitle: 'Bukti bayar terunggah', url: {{ Js::from(route('secure.voucher.show', $permohonan->voucher->id)) }}, mime: {{ Js::from(str_ends_with(strtolower($permohonan->voucher->file_voucher), '.pdf') ? 'application/pdf' : 'image/jpeg') }} } }))"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-50 transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <span>Lihat Bukti Saat Ini</span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    <input id="bukti_bayar"
                                           x-ref="buktiInput"
                                           name="bukti_bayar"
                                           type="file"
                                           accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                           @change="handleProofChange($event)"
                                           class="hidden" />

                                    <label for="bukti_bayar"
                                           class="flex flex-col items-center justify-center px-4 py-6 border-2 border-dashed border-emerald-300 hover:border-[#0066cc] bg-white/80 hover:bg-blue-50/40 rounded-xl cursor-pointer transition text-center">
                                        <template x-if="previewUrl">
                                            <img :src="previewUrl" alt="Pratinjau Bukti Pembayaran" class="max-h-44 rounded-lg border border-gray-200 mb-2.5 object-contain shadow-2xs" />
                                        </template>
                                        <template x-if="!previewUrl">
                                            <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mb-2">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                                </svg>
                                            </div>
                                        </template>

                                        <span x-show="!fileName" class="text-xs font-semibold text-gray-700">
                                            {{ $hasExistingBuktiBayar ? 'Klik untuk mengganti file bukti bayar' : 'Klik untuk memilih foto / dokumen bukti bayar' }}
                                        </span>
                                        <span x-show="fileName" class="text-xs font-bold text-[#0066cc] break-all">
                                            <span x-text="fileName"></span>
                                            <span class="text-slate-500 font-medium" x-text="'(' + fileSize + ')'"></span>
                                        </span>
                                        <span class="text-[11px] text-slate-500 mt-1">
                                            Format JPG, JPEG, PNG, atau PDF (Maks. 5 MB)
                                        </span>
                                    </label>

                                    <div x-show="fileName" x-cloak class="flex justify-end">
                                        <button type="button"
                                                @click="clearSelection()"
                                                class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline cursor-pointer">
                                            Batalkan pilihan file
                                        </button>
                                    </div>

                                    <p x-show="clientError" x-cloak x-text="clientError" class="text-xs text-rose-600 font-bold"></p>

                                    @error('bukti_bayar')
                                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                                    @enderror

                                    <p class="text-[11px] text-slate-600 leading-relaxed">
                                        Wajib mengunggah foto, struk, atau tangkapan layar bukti sudah bayar dalam format JPG, JPEG, PNG, atau PDF (maks. 5 MB) sebelum menekan tombol <strong>Simpan &amp; Lanjut ke Tahap 4</strong>.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Batal & Simpan & Lanjut -->
            <div class="flex items-center justify-end gap-3 pt-6 pb-12">
                <a href="{{ route('permohonan.index') }}" 
                   class="px-6 py-2.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 font-semibold text-sm rounded-lg shadow-sm transition duration-150">
                    Batal
                </a>

                <button type="submit" 
                        class="inline-flex items-center gap-2 px-7 py-2.5 bg-[#0b2942] hover:bg-[#081f33] active:bg-[#051522] text-white font-bold text-sm rounded-lg shadow-sm hover:shadow transition duration-150 cursor-pointer">
                    <span>Simpan &amp; Lanjut ke Tahap 4</span>
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        </form>
    </div>

    <x-document-preview-modal />
</x-portal-layout>
