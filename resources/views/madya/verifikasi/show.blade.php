<x-portal-layout>
    <x-slot name="title">
        Verifikasi Persyaratan - {{ $layanan['nomor_layanan'] }}
    </x-slot>

    @php
        $docList = $layanan['dokumen_list'] ?? [];
    @endphp

    <div class="p-4 sm:p-6 lg:py-4 lg:px-6 transition-all duration-300 mx-auto flex flex-col"
         :class="splitViewOpen ? 'max-w-full lg:h-[calc(100vh-3.75rem)] lg:min-h-[620px]' : 'max-w-7xl'"
         x-data="{
             splitViewOpen: false,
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
             get currentDocPreviewUrl() {
                 if (!this.hasRealPreview) return '#';
                 return this.isCurrentDocImage ? this.currentDoc.url : (this.currentDoc.url + '#navpanes=0&view=FitH');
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
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 mb-3 border-b border-gray-200/70 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('madya.dashboard') }}" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-2xs transition active:scale-95 cursor-pointer whitespace-nowrap shrink-0">
                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Daftar Layanan</span>
                </a>
                <span class="text-xs text-gray-300 hidden sm:inline">/</span>
                <span class="text-xs font-bold text-gray-800 font-mono whitespace-nowrap hidden sm:inline">
                    {{ $layanan['nomor_layanan'] }}
                </span>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/90 whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                    <span>Menunggu Verifikasi</span>
                </span>
            </div>
        </div>

        <!-- ================= MAIN CONTENT WRAPPER ================= -->
        <div class="flex-1 lg:min-h-0 flex flex-col gap-4"
             :class="splitViewOpen ? 'lg:grid lg:grid-cols-12 lg:gap-4 lg:items-stretch' : 'flex flex-col gap-4'">

            <!-- KOLOM KIRI / UTAMA: DATA INPUT PEMOHON + CHECKLIST VERIFIKASI -->
            <div class="flex-1 lg:min-h-0 flex flex-col gap-4"
                 :class="splitViewOpen ? 'lg:col-span-7' : ''">

                <!-- TOP ROW: DATA INPUT PEMOHON & DAFTAR DOKUMEN PERSYARATAN -->
                <div class="grid grid-cols-1 gap-4 items-stretch shrink-0"
                     :class="splitViewOpen ? 'lg:grid-cols-1' : 'lg:grid-cols-12'">

                    <div class="min-w-0" :class="splitViewOpen ? '' : 'lg:col-span-7'">
                        <x-verifikasi-data-input-panel :layanan="$layanan" />
                    </div>

                    <div x-show="!splitViewOpen" class="min-w-0 lg:col-span-5">
                        <x-verifikasi-dokumen-panel :doc-list="$docList" mode="list" />
                    </div>

                </div>

                <x-verifikasi-checklist-form
                    :action="route('madya.tindak-lanjut', $layanan['id'])"
                    :back-route="route('madya.dashboard')"
                    subtitle="Permohonan Pembukaan/Pembacaan Wasiat Tertutup Oleh Fungsional Madya"
                    next-stage-button-label="Lolos Semua (Iya) — Selesaikan Tahap Verifikasi"
                />

            </div>

            <!-- KOLOM KANAN SPLIT-SCREEN: 1 BOX PENUH PREVIEW DOKUMEN -->
            <div x-show="splitViewOpen"
                 x-cloak
                 style="display: none;"
                 class="lg:col-span-5 flex flex-col lg:min-h-0 h-[560px] lg:h-full">
                <x-verifikasi-dokumen-panel :doc-list="$docList" mode="viewer" />
            </div>

        </div>

    </div>
</x-portal-layout>
