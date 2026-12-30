<x-portal-layout>
    <x-slot name="title">
        Form Pengajuan Wasiat Tertutup - Tahap 2
    </x-slot>

    @php
        $pewasiat = $permohonan->pewasiat;
        $deceasedPasangans = $pewasiat?->pasangans?->filter(fn ($p) => $p->isMeninggal()) ?? collect();
        $deceasedAnaks = $pewasiat?->ahliWaris?->filter(fn ($a) => $a->isMeninggal()) ?? collect();
        $hasPerbedaanNama = ($pewasiat?->hasPerbedaanNama() ?? false) || $dokumens->has('penetapan_ganti_beda_nama');

        $documentCards = [
            [
                'key' => 'surat_kuasa',
                'title' => 'Surat Kuasa',
                'description' => 'Surat Kuasa dari pasangan atau anak pewasiat kepada pemohon',
                'required' => true,
                'icon_path' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
            ],
            [
                'key' => 'akta_kematian',
                'title' => 'Akta Kematian',
                'description' => 'Apabila dalam dokumen diatas sudah memiliki barcode tidak wajib legalisir.',
                'required' => true,
                'icon_path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            ],
            [
                'key' => 'surat_keterangan_wasiat',
                'title' => 'Surat Keterangan Wasiat',
                'description' => 'Apabila dalam dokumen diatas sudah memiliki barcode tidak wajib legalisir.',
                'required' => true,
                'icon_path' => 'M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2',
            ],
            [
                'key' => 'akta_penyimpanan_wasiat',
                'title' => 'Akta Penyimpanan Wasiat',
                'description' => 'Akta yang dibuat oleh Notaris saat penyerahan wasiat.',
                'required' => true,
                'icon_path' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
            ],
            [
                'key' => 'buku_nikah',
                'title' => 'Akta Perkawinan / Buku Nikah pewasiat',
                'description' => 'Apabila dalam dokumen diatas sudah memiliki barcode tidak wajib legalisir.',
                'required' => true,
                'icon_path' => 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
            ],
            [
                'key' => 'akta_lahir_ktp_kk',
                'title' => 'Akta Lahir, KTP dan KK Pasangan dan anak Pewasiat',
                'description' => 'Apabila dalam dokumen diatas sudah memiliki barcode tidak wajib legalisir.',
                'required' => true,
                'icon_path' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
            ],
        ];

        if ($deceasedPasangans->isNotEmpty()) {
            $namaPasangans = $deceasedPasangans->pluck('nama_lengkap')->implode(', ');
            $documentCards[] = [
                'key' => 'akta_kematian_pasangan',
                'title' => 'Akta Kematian Pasangan Mendiang',
                'description' => "Wajib diunggah karena pasangan pewasiat ({$namaPasangans}) tercatat sudah meninggal dunia.",
                'required' => true,
                'highlight' => true,
                'icon_path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            ];
        }

        if ($deceasedAnaks->isNotEmpty()) {
            $namaAnaks = $deceasedAnaks->pluck('nama_lengkap')->implode(', ');
            $documentCards[] = [
                'key' => 'akta_kematian_anak',
                'title' => 'Akta Kematian Anak Pewasiat',
                'description' => "Wajib diunggah karena anak pewasiat ({$namaAnaks}) tercatat sudah meninggal dunia.",
                'required' => true,
                'highlight' => true,
                'icon_path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            ];
        }

        if ($hasPerbedaanNama) {
            $documentCards[] = [
                'key' => 'penetapan_ganti_beda_nama',
                'title' => 'Dokumen Penetapan Beda Nama / Ganti Nama',
                'description' => 'Penetapan Pengadilan / Akta Ganti Nama atau Penetapan Beda Nama pewasiat.',
                'required' => false,
                'highlight' => false,
                'icon_path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            ];
        }

        $documentCards[] = [
            'key' => 'dokumen_lainnya',
            'title' => 'Dokumen lainnya',
            'description' => 'Dokumen pendukung tambahan lainnya apabila diperlukan.',
            'required' => false,
            'icon_path' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        ];

        $uploadedMap = $dokumens->keys()->mapWithKeys(fn (string $key): array => [$key => true])->all();
        $requiredDocs = collect($documentCards)
            ->where('required', true)
            ->mapWithKeys(fn (array $card): array => [$card['key'] => $card['title']])
            ->all();

        $initialFiles = collect($documentCards)->mapWithKeys(fn (array $card): array => [$card['key'] => null])->all();
        $initialErrors = collect($documentCards)->mapWithKeys(fn (array $card): array => [$card['key'] => ''])->all();
        $initialPreviewUrls = collect($documentCards)->mapWithKeys(function (array $card) use ($dokumens): array {
            $doc = $dokumens->get($card['key']);

            return [$card['key'] => $doc ? route('secure.dokumen.show', $doc->id) : null];
        })->all();
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{
        uploaded: @js($uploadedMap),
        requiredDocs: @js($requiredDocs),
        submitError: '',
        files: @js($initialFiles),
        fileErrors: @js($initialErrors),
        serverPreviewUrls: @js($initialPreviewUrls),
        localPreviewUrls: @js($initialFiles),
        handleFileChange(event, key) {
            this.fileErrors[key] = '';
            this.submitError = '';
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
                this.fileErrors[key] = 'Format berkas harus berupa PDF (.pdf).';
                event.target.value = '';
                this.files[key] = null;
                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                this.fileErrors[key] = 'Ukuran berkas (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB) melebihi batas maksimal 10 MB.';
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
        openDocPreview(key, title) {
            const url = this.localPreviewUrls[key] || this.serverPreviewUrls[key];
            if (!url) {
                return;
            }
            const subtitle = this.files[key]
                ? (this.files[key].name + ' (' + this.files[key].size + ')')
                : 'Berkas terunggah di server';
            window.dispatchEvent(new CustomEvent('open-document-preview', {
                detail: { title, subtitle, url, mime: 'application/pdf' }
            }));
        },
        triggerUpload(key) {
            this.$refs['input_' + key].click();
        },
        handleSubmit(event) {
            this.submitError = '';
            let firstMissingKey = null;

            for (const [key, label] of Object.entries(this.requiredDocs)) {
                const hasExisting = Boolean(this.uploaded[key]);
                const hasSelected = Boolean(this.files[key]) || Boolean(this.$refs['input_' + key]?.files?.length);

                if (!hasExisting && !hasSelected) {
                    this.fileErrors[key] = 'Berkas ' + label + ' wajib diunggah (PDF).';
                    if (!firstMissingKey) {
                        firstMissingKey = key;
                    }
                }
            }

            if (firstMissingKey) {
                event.preventDefault();
                this.submitError = 'Lengkapi semua ' + Object.keys(this.requiredDocs).length + ' berkas wajib berformat PDF sebelum melanjutkan ke tahap berikutnya.';
                this.$refs['card_' + firstMissingKey]?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }">
        <!-- Header: Pembukaan Wasiat Tertutup -->
        <div class="mb-2">
            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                Pembukaan Wasiat Tertutup
            </span>
        </div>

        <!-- Breadcrumb / Back button -->
        <div class="mb-3">
            <a href="{{ route('permohonan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-gray-900 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali</span>
            </a>
        </div>

        <!-- Header Title -->
        <div class="mb-6">
            <h2 class="text-2xl sm:text-[28px] font-bold text-[#0f172a] tracking-tight">
                Form Pengajuan Wasiat Tertutup
            </h2>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                Lengkapi berkas persyaratan di bawah ini dalam format <strong>PDF</strong> (maksimal 10 MB per berkas). Anda dapat menekan tombol <strong>Preview</strong> pada setiap dokumen untuk memeriksa isi berkas dalam popup.
            </p>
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

                <!-- Tahap 2 (Active) -->
                <div class="flex-1 flex items-center gap-3 border-l border-gray-100 pl-3 sm:pl-6" style="flex: 1; border-left: 1px solid #f3f4f6; padding-left: 1rem;">
                    <div class="w-8 h-8 rounded-full bg-[#0b2942] text-white flex items-center justify-center font-bold text-xs flex-shrink-0 shadow-sm">
                        2
                    </div>
                    <div>
                        <div class="text-xs font-bold text-[#0b2942] leading-tight">Tahap 2</div>
                        <div class="text-[11px] text-gray-600 font-medium hidden sm:block">Upload Berkas</div>
                    </div>
                </div>

                <!-- Tahap 3 (Link) -->
                <a href="{{ route('permohonan.tahap3', $permohonan->id) }}" class="flex-1 flex items-center gap-3 border-l border-gray-100 pl-3 sm:pl-6 group" style="flex: 1; border-left: 1px solid #f3f4f6; padding-left: 1rem;">
                    <div class="w-8 h-8 rounded-full bg-gray-100 group-hover:bg-purple-50 border border-gray-200 group-hover:border-purple-300 text-gray-400 group-hover:text-purple-700 flex items-center justify-center font-bold text-xs flex-shrink-0 transition">
                        3
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-gray-400 group-hover:text-purple-700 leading-tight transition">Tahap 3</div>
                        <div class="text-[11px] text-gray-400 hidden sm:block">Voucher PNBP</div>
                    </div>
                </a>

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
                    <span>Terdapat kesalahan pada berkas yang diunggah:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 ml-6">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <template x-if="submitError">
            <div x-cloak class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700 flex items-center gap-2">
                <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span x-text="submitError"></span>
            </div>
        </template>

        <!-- Form Upload Berkas -->
        <form action="{{ route('permohonan.tahap2.store', $permohonan->id) }}" method="POST" enctype="multipart/form-data" @submit="handleSubmit($event)" class="space-y-4">
            @csrf

            @foreach ($documentCards as $card)
                @php
                    $key = $card['key'];
                    $uploadedDoc = $dokumens->get($key);
                    $isHighlight = $card['highlight'] ?? false;
                @endphp
                <div x-ref="card_{{ $key }}"
                     class="bg-white rounded-xl border p-5 shadow-[0_2px_8px_rgba(0,0,0,0.02)] flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition hover:border-gray-300 {{ $isHighlight ? 'border-amber-300 bg-amber-50/20' : 'border-gray-200/90' }}"
                     :class="fileErrors.{{ $key }} ? 'border-red-300 ring-1 ring-red-200' : ''">
                    <div class="flex items-start sm:items-center gap-4">
                        <div class="w-11 h-11 rounded-lg {{ $isHighlight ? 'bg-amber-100 text-amber-700' : 'bg-[#edf4fb] text-[#0066cc]' }} flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon_path'] }}" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm sm:text-base font-bold text-gray-900 leading-tight">
                                    {{ $card['title'] }}
                                </h4>
                                @if ($card['required'])
                                    <span class="text-[10px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200">Wajib</span>
                                @else
                                    <span class="text-[10px] font-medium text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded">Opsional</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $card['description'] }}
                            </p>

                            <template x-if="files.{{ $key }}">
                                <div class="flex items-center gap-1.5 text-xs text-[#0066cc] font-medium mt-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    <span>File dipilih: <strong x-text="files.{{ $key }}.name"></strong> (<span x-text="files.{{ $key }}.size"></span>)</span>
                                </div>
                            </template>

                            <template x-if="fileErrors.{{ $key }}">
                                <p class="text-xs text-red-600 font-medium mt-1.5" x-text="fileErrors.{{ $key }}"></p>
                            </template>

                            @if ($uploadedDoc)
                                <template x-if="!files.{{ $key }}">
                                    <div class="flex items-center gap-1.5 text-xs text-emerald-600 font-semibold mt-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        <span>Sudah Diunggah</span>
                                    </div>
                                </template>
                            @else
                                <template x-if="!files.{{ $key }}">
                                    <div class="flex items-center gap-1.5 text-xs text-amber-600 font-medium mt-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Belum Diunggah</span>
                                    </div>
                                </template>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                        <input type="file"
                               name="{{ $key }}"
                               x-ref="input_{{ $key }}"
                               @change="handleFileChange($event, '{{ $key }}')"
                               accept=".pdf,application/pdf"
                               class="hidden" />

                        <button type="button"
                                x-show="localPreviewUrls.{{ $key }} || serverPreviewUrls.{{ $key }}"
                                x-cloak
                                @click="openDocPreview('{{ $key }}', @js($card['title']))"
                                class="px-3.5 py-2.5 bg-white hover:bg-blue-50 border border-blue-200 text-[#0066cc] text-xs font-bold rounded-lg inline-flex items-center justify-center gap-1.5 shadow-2xs transition duration-150 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Preview</span>
                        </button>

                        <button type="button"
                                @click="triggerUpload('{{ $key }}')"
                                class="px-5 py-2.5 bg-[#0066cc] hover:bg-[#0052a3] text-white text-xs font-bold rounded-lg flex items-center justify-center gap-2 shadow-sm transition duration-150 cursor-pointer">
                            <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                            </svg>
                            <span x-text="(files.{{ $key }} || serverPreviewUrls.{{ $key }}) ? 'Ganti File' : 'Unggah'">Unggah</span>
                        </button>
                    </div>
                </div>
            @endforeach

            <!-- Tombol Batal & Simpan & Lanjut -->
            <div class="flex items-center justify-end gap-3 pt-6 pb-12">
                <a href="{{ route('permohonan.index') }}" 
                   class="px-6 py-2.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 font-semibold text-sm rounded-lg shadow-sm transition duration-150">
                    Batal
                </a>

                <button type="submit" 
                        class="px-7 py-2.5 bg-[#0b2942] hover:bg-[#081f33] active:bg-[#051522] text-white font-bold text-sm rounded-lg shadow-sm hover:shadow transition duration-150 cursor-pointer">
                    Simpan &amp; Lanjut
                </button>
            </div>
        </form>
    </div>

    <x-document-preview-modal />
</x-portal-layout>
