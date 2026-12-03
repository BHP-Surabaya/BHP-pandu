<x-portal-layout>
    <x-slot name="title">
        Verifikasi Persyaratan - {{ $layanan['nomor_layanan'] }}
    </x-slot>

    @php
        $docList = $layanan['dokumen_list'] ?? [];
    @endphp

    <div class="p-4 sm:p-6 lg:py-4 lg:px-8 transition-all duration-300 mx-auto max-w-7xl lg:h-[calc(100vh-3.75rem)] lg:min-h-[620px] flex flex-col"
         x-data="{
             splitViewOpen: false,
             docFullscreenOpen: false,
             docs: @js($docList, JSON_UNESCAPED_SLASHES),
             activeDocIndex: 0,
             zoomLevel: 100,
             answers: @js(\App\Services\VerifikasiChecklistService::oldAnswers()),
             revisionNotes: @js(\App\Services\VerifikasiChecklistService::oldRevisionNotes()),
             itemMeta: @js(\App\Services\VerifikasiChecklistService::itemMetaForJs()),
             get currentDoc() {
                 return this.docs[this.activeDocIndex] || this.docs[0] || null;
             },
             get completedCount() {
                 let count = 0;
                 for (let k in this.answers) {
                     if (this.answers[k] !== null) count++;
                 }
                 return count;
             },
             get totalItems() {
                 return Object.keys(this.answers).length;
             },
             get tidakCount() {
                 return Object.values(this.answers).filter(v => v === 'tidak').length;
             },
             get iyaCount() {
                 return Object.values(this.answers).filter(v => v === 'iya').length;
             },
             get hasTidak() {
                 return this.tidakCount > 0;
             },
             get allIya() {
                 return this.iyaCount === this.totalItems;
             },
             get tidakEntries() {
                 return Object.entries(this.answers)
                     .filter(([, val]) => val === 'tidak')
                     .map(([key]) => ({
                         key,
                         code: this.itemMeta[key]?.code ?? key,
                         label: this.itemMeta[key]?.label ?? '',
                         note: (this.revisionNotes[key] || '').trim(),
                     }));
             },
             get hasRealPreview() {
                 return Boolean(this.currentDoc?.has_file && this.currentDoc?.url && this.currentDoc.url !== '#');
             },
             get isCurrentDocImage() {
                 return Boolean(this.currentDoc?.is_image || ['JPG', 'JPEG', 'PNG', 'WEBP', 'GIF'].includes((this.currentDoc?.tipe || '').toUpperCase()));
             },
             openDocSplit(index) {
                 this.activeDocIndex = index;
                 this.zoomLevel = 100;
                 this.splitViewOpen = true;
             },
             nextDoc() {
                 if (this.activeDocIndex < this.docs.length - 1) {
                     this.activeDocIndex++;
                     this.zoomLevel = 100;
                 }
             },
             prevDoc() {
                 if (this.activeDocIndex > 0) {
                     this.activeDocIndex--;
                     this.zoomLevel = 100;
                 }
             }
         }">

        <!-- ================= BREADCRUMB & HEADER ================= -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 mb-3 border-b border-gray-100 shrink-0">
            <div class="flex items-center gap-3">
                <a href="{{ route('madya.dashboard') }}" 
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-2xs transition active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali ke Daftar Layanan</span>
                </a>
                <span class="text-xs text-gray-400 font-mono hidden sm:inline">/</span>
                <span class="text-xs font-bold text-gray-700 font-mono hidden sm:inline">
                    {{ $layanan['nomor_layanan'] }}
                </span>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    Menunggu Verifikasi Persyaratan
                </span>
            </div>
        </div>

        <!-- ================= MAIN CONTENT WRAPPER ================= -->
        <div class="flex-1 lg:min-h-0 flex flex-col gap-5 lg:gap-4">

            <!-- ================= TOP ROW: DATA INPUT PEMOHON & DOKUMEN PERSYARATAN / VIEWER (TETAP DIAM DI ATAS) ================= -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-stretch shrink-0">

                <!-- KARTU DATA INPUT PEMOHON -->
                <div class="bg-white rounded-3xl p-4 sm:p-5 border border-gray-100 shadow-[0_4px_20px_rgba(0,0,0,0.03)] flex flex-col justify-between lg:h-[clamp(295px,40vh,410px)] lg:overflow-y-auto">
                    <div>
                        <!-- Header Kartu -->
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shadow-2xs flex-shrink-0">
                                    <!-- User Avatar Icon -->
                                    <svg class="w-5 h-5 text-[#10b981]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-base font-bold text-gray-900 tracking-tight">
                                        Data Input Pemohon
                                    </h2>
                                </div>
                            </div>

                            <span class="text-xs font-mono font-bold text-gray-400">
                                {{ $layanan['tanggal_masuk'] ?? ($layanan['jadwal_pembukaan'] ?? '30 Mei 2025') }}
                            </span>
                        </div>

                        <!-- Fields Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <!-- NAMA LENGKAP -->
                                <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">
                                        NAMA LENGKAP
                                    </div>
                                    <div class="text-sm font-bold text-gray-900">
                                        {{ $layanan['nama_pemohon'] }}
                                    </div>
                                </div>

                                <!-- NIK -->
                                <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">
                                        NIK
                                    </div>
                                    <div class="text-sm font-semibold text-gray-900 font-mono">
                                        {{ $layanan['nik'] ?? '3578••••••••0006' }}
                                    </div>
                                </div>

                                <!-- EMAIL -->
                                <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">
                                        EMAIL
                                    </div>
                                    <div class="text-xs font-medium text-gray-700 truncate">
                                        {{ $layanan['email'] ?? 'pemohon@email.com' }}
                                    </div>
                                </div>

                                <!-- NOMOR TELEPON -->
                                <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">
                                        NOMOR TELEPON
                                    </div>
                                    <div class="text-xs font-medium text-gray-700 font-mono">
                                        {{ $layanan['nomor_telepon'] ?? '0812 •••• 8841' }}
                                    </div>
                                </div>

                                <!-- ALAMAT DOMISILI -->
                                <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">
                                        ALAMAT DOMISILI
                                    </div>
                                    <div class="text-xs font-medium text-gray-700">
                                        {{ $layanan['alamat_domisili'] ?? 'Kec. Genteng, Kota Surabaya' }}
                                    </div>
                                </div>

                                <!-- JENIS PERMOHONAN -->
                                <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">
                                        JENIS PERMOHONAN
                                    </div>
                                    <div class="text-xs font-bold text-[#0b2e66]">
                                        {{ $layanan['detail_layanan'] ?? 'Pembukaan Wasiat Tertutup' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if (!empty($layanan['nama_pewasiat']))
                            <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs shrink-0">
                                <span class="text-gray-400 font-medium">Nama Pewaris / Pewasiat:</span>
                                <span class="font-extrabold text-[#1e1b4b]">{{ $layanan['nama_pewasiat'] }}</span>
                            </div>
                        @endif
                    </div>

                    <x-verifikasi-dokumen-panel :doc-list="$docList" />

                </div>

                <x-verifikasi-checklist-form
                    :action="route('madya.tindak-lanjut', $layanan['id'])"
                    :back-route="route('madya.dashboard')"
                    subtitle="Permohonan Pembukaan/Pembacaan Wasiat Tertutup Oleh Fungsional Madya"
                    next-stage-button-label="Lolos Semua (Iya) — Selesaikan Tahap Verifikasi"
                />

        </div>

    </div>
</x-portal-layout>
