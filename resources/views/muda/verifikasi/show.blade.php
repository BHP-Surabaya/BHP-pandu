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
             modalKartuOpen: false,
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
                <a href="{{ route('muda.dashboard') }}" 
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

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-white border border-gray-200 text-gray-700 shadow-2xs">
                    <span class="w-2 h-2 rounded-full {{ ($layanan['sla_level'] ?? '') === 'danger' ? 'bg-red-500' : (($layanan['sla_level'] ?? '') === 'warning' ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                    <span>Status Standar Waktu Layanan: {{ $layanan['sla_hari_tersisa'] ?? 14 }} hari tersisa (Hari ke-{{ $layanan['sla_hari_ke'] ?? 1 }} dari {{ $layanan['sla_total_hari'] ?? 14 }})</span>
                </div>

                <button type="button"
                        x-show="hasTidak"
                        x-cloak
                        @click="modalKartuOpen = true"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition cursor-pointer">
                    <span>Kartu Ringkasan Digital</span>
                </button>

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
                                {{ $layanan['tanggal_masuk'] }}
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
                                        {{ $layanan['detail_layanan'] }}
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Data Wasiat & Notaris -->
                            <div class="mt-3 pt-2.5 border-t border-gray-100 space-y-2">
                                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                                    2. Data Wasiat &amp; Notaris
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                        <div class="text-[10px] font-bold text-gray-400 uppercase">Nama Pewasiat</div>
                                        <div class="font-bold text-[#1e1b4b] mt-0.5">{{ $layanan['nama_pewasiat'] ?? '-' }}</div>
                                    </div>
                                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                        <div class="text-[10px] font-bold text-gray-400 uppercase">Nomor &amp; Tgl Akta</div>
                                        <div class="font-semibold text-gray-800 mt-0.5">{{ $layanan['nomor_akta_penyimpanan'] ?? '-' }} ({{ $layanan['tanggal_akta_penyimpanan'] ?? '-' }})</div>
                                    </div>
                                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                        <div class="text-[10px] font-bold text-gray-400 uppercase">Notaris Pembuat</div>
                                        <div class="font-semibold text-gray-800 mt-0.5">{{ $layanan['nama_notaris'] ?? '-' }} ({{ $layanan['kedudukan_notaris'] ?? '-' }})</div>
                                    </div>
                                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                                        <div class="text-[10px] font-bold text-gray-400 uppercase">Reg. Penyimpanan DPW</div>
                                        <div class="font-mono text-[11px] text-gray-800 mt-0.5">{{ $layanan['nomor_surat_dpw'] ?? '-' }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Data Ahli Waris Terinput -->
                            @if (!empty($layanan['ahli_waris_list']))
                                <div class="mt-3 pt-2.5 border-t border-gray-100 space-y-2">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                                        3. Data Ahli Waris Terinput ({{ count($layanan['ahli_waris_list']) }})
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach ($layanan['ahli_waris_list'] as $ahli)
                                            <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80 text-xs flex items-center justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-gray-900 truncate">{{ $ahli['nama'] }}</div>
                                                    <div class="text-[10px] text-gray-500">{{ $ahli['hubungan'] }}</div>
                                                </div>
                                                <span class="px-2 py-0.5 rounded-md bg-white border border-gray-200 font-mono text-[10px] text-gray-600 shrink-0">
                                                    NIK {{ $ahli['nik'] }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Catatan Fungsional Pertama -->
                            <div class="mt-3 p-2.5 rounded-xl bg-blue-50/80 border border-blue-200/80 text-xs space-y-0.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#1d68d8]">
                                    Catatan Fungsional Pertama ({{ $layanan['petugas_pertama'] ?? 'Kurator Pertama' }})
                                </div>
                                <p class="text-gray-700 leading-relaxed">{{ $layanan['catatan'] ?? 'Verifikasi persyaratan pertama telah disetujui.' }}</p>
                            </div>
                        </div>
                    </div>

                    <x-verifikasi-dokumen-panel :doc-list="$docList" />

                </div>

                <x-verifikasi-checklist-form
                    :action="route('muda.tindak-lanjut', $layanan['id'])"
                    :back-route="route('muda.dashboard')"
                    subtitle="Permohonan Pembukaan/Pembacaan Wasiat Tertutup Oleh Fungsional Muda"
                    next-stage-button-label="Lolos Semua (Iya) — Lanjutkan ke Penjadwalan / Madya"
                />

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
