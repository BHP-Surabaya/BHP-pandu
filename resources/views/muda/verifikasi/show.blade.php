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
             modalKartuOpen: false,
             docs: @js($docList, JSON_UNESCAPED_SLASHES),
             activeDocIndex: 0,
             zoomLevel: 100,
             answers: @js(\App\Services\VerifikasiChecklistService::oldAnswers('iya')),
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
                <a href="{{ route('muda.dashboard') }}" 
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
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-white border border-gray-200/90 text-gray-700 whitespace-nowrap"
                     title="Standar Waktu Layanan: {{ $layanan['sla_hari_tersisa'] ?? 14 }} hari kalender tersisa (Hari ke-{{ $layanan['sla_hari_ke'] ?? 1 }} dari {{ $layanan['sla_total_hari'] ?? 14 }})">
                    <span class="w-2 h-2 rounded-full shrink-0 {{ ($layanan['sla_level'] ?? '') === 'danger' ? 'bg-red-500' : (($layanan['sla_level'] ?? '') === 'warning' ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                    <span>Sisa {{ $layanan['sla_hari_tersisa'] ?? 14 }} hari</span>
                    <span class="text-gray-300">·</span>
                    <span class="font-mono text-gray-500">Hari {{ $layanan['sla_hari_ke'] ?? 1 }}/{{ $layanan['sla_total_hari'] ?? 14 }}</span>
                </div>

                <button type="button"
                        x-show="hasTidak"
                        x-cloak
                        @click="modalKartuOpen = true"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition cursor-pointer whitespace-nowrap">
                    <span>Kartu Ringkasan</span>
                </button>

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
                        <x-verifikasi-data-input-panel :layanan="$layanan">
                            <!-- Catatan Fungsional Pertama -->
                            <div class="p-2.5 rounded-xl bg-blue-50/80 border border-blue-200/80 text-xs space-y-0.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#1d68d8]">
                                    Catatan Fungsional Pertama ({{ $layanan['petugas_pertama'] ?? 'Kurator Pertama' }})
                                </div>
                                <p class="text-gray-700 leading-relaxed">{{ $layanan['catatan'] ?? 'Verifikasi persyaratan pertama telah disetujui.' }}</p>
                            </div>
                        </x-verifikasi-data-input-panel>
                    </div>

                    <div x-show="!splitViewOpen" class="min-w-0 lg:col-span-5">
                        <x-verifikasi-dokumen-panel :doc-list="$docList" mode="list" />
                    </div>

                </div>

                <x-verifikasi-checklist-form
                    :action="route('muda.tindak-lanjut', $layanan['id'])"
                    :back-route="route('muda.dashboard')"
                    subtitle="Permohonan Pembukaan/Pembacaan Wasiat Tertutup Oleh Fungsional Muda"
                    next-stage-button-label="Setujui Verifikasi Pertama dan Lanjutkan ke Penjadwalan"
                    :default-all-iya="true"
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

        <!-- ================= MODAL: KARTU RINGKASAN DIGITAL (PRATINJAU NOTIFIKASI PEMOHON) ================= -->
        <div x-show="modalKartuOpen"
             x-cloak
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="modalKartuOpen = false"
                 class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-gray-100">
                <div class="flex items-start justify-between pb-3 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#0c2a55]">Kartu Ringkasan Digital</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Notifikasi Email Resmi · {{ $layanan['nomor_layanan'] }} · {{ $layanan['nama_pemohon'] }}</p>
                    </div>
                    <button type="button" @click="modalKartuOpen = false" class="text-gray-400 hover:text-gray-600 text-lg font-bold p-1 cursor-pointer">×</button>
                </div>

                <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 text-xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">SUBJEK EMAIL</span>
                    <span class="font-bold text-gray-900">[PanduBHP] Perbaikan Diperlukan – Permohonan {{ $layanan['nomor_layanan'] }}</span>
                </div>

                <div class="rounded-2xl border border-gray-200 overflow-hidden shadow-xs text-xs">
                    <div class="bg-[#0c2a55] text-white p-4 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-extrabold text-sm">PanduBHP — Balai Harta Peninggalan Surabaya</div>
                            <div class="text-[11px] text-blue-200">Bukti Pemberitahuan Hasil Verifikasi Lanjutan</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-rose-500/20 border border-rose-300/40 text-rose-100 text-[10px] font-bold uppercase tracking-wider">
                            PERLU PERBAIKAN
                        </span>
                    </div>
                    <div class="p-5 space-y-4 bg-white text-gray-700">
                        <p>Halo <strong>{{ $layanan['nama_pemohon'] }}</strong>, hasil verifikasi lanjutan oleh <strong>Kurator Muda</strong> menemukan poin yang perlu diperbaiki sebelum penjadwalan pembukaan wasiat dapat dilanjutkan.</p>
                        <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-gray-50 border border-gray-100">
                            <div><span class="text-gray-400 block text-[10px] uppercase font-bold">Nomor Layanan</span><strong class="font-mono">{{ $layanan['nomor_layanan'] }}</strong></div>
                            <div><span class="text-gray-400 block text-[10px] uppercase font-bold">Jenis Layanan</span><strong>{{ $layanan['jenis_layanan'] }}</strong></div>
                            <div><span class="text-gray-400 block text-[10px] uppercase font-bold">Tanggal Masuk</span><strong>{{ $layanan['tanggal_masuk'] }}</strong></div>
                            <div><span class="text-gray-400 block text-[10px] uppercase font-bold">Batas Akhir Standar Waktu Layanan</span><strong>{{ $layanan['batas_sla'] }}</strong></div>
                        </div>
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 space-y-1.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-rose-800">PETUNJUK PERBAIKAN YANG DIPERLUKAN</div>
                            <ul class="list-disc list-inside space-y-1 text-rose-900">
                                <template x-for="entry in tidakEntries" :key="entry.key">
                                    <li><strong x-text="'Poin ' + entry.code + ': '"></strong><span x-text="entry.note || '(keterangan perbaikan belum diisi)'"></span></li>
                                </template>
                            </ul>
                        </div>
                        <div class="pt-1">
                            <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0c2a55] text-white font-bold text-xs">
                                Lihat Progres &amp; Perbaiki di Aplikasi PanduBHP →
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="modalKartuOpen = false" class="px-4 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 cursor-pointer">
                        Tutup
                    </button>
                    <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold cursor-pointer">
                        Print Kartu Pemberitahuan
                    </button>
                </div>
            </div>
        </div>

    </div>
</x-portal-layout>
