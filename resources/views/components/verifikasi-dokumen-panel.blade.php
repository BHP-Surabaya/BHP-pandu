@props([
    'docList' => [],
    'showQrScanner' => false,
    'mode' => 'list',
])

@if ($mode === 'list')
    <!-- KARTU DAFTAR DOKUMEN PERSYARATAN (TAMPIL DI TOP ROW SAAT MODE NORMAL) -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-gray-100 shadow-[0_4px_20px_rgba(0,0,0,0.03)] flex flex-col justify-between lg:h-[380px]">
        <div class="flex flex-col flex-1 min-h-0">
            <!-- Header Kartu -->
            <div class="flex items-center justify-between mb-2.5 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shadow-2xs shrink-0">
                        <svg class="w-4 h-4 text-[#f59e0b]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-gray-900 tracking-tight leading-tight">
                            Dokumen Persyaratan
                        </h2>
                        <p class="text-[11px] text-gray-400">
                            Klik Lihat untuk pratinjau berdampingan
                        </p>
                    </div>
                </div>
                <span class="text-xs text-gray-400 font-medium shrink-0">
                    {{ count($docList) }} dokumen diunggah
                </span>
            </div>

            <!-- List Dokumen -->
            <div class="space-y-2 flex-1 min-h-0 overflow-y-auto pr-1">
                @foreach ($docList as $idx => $doc)
                    <div class="bg-white border border-gray-100 rounded-2xl px-3 py-2 flex items-center justify-between gap-2 hover:border-sky-300 hover:shadow-xs transition group shadow-2xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-gray-400 group-hover:text-sky-600 group-hover:bg-sky-50 transition shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-gray-900 text-xs truncate">
                                    {{ $doc['nama'] }}
                                </div>
                                <div class="text-[11px] text-gray-400">
                                    {{ $doc['tipe'] ?? 'PDF' }} · {{ $doc['ukuran'] ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if (! empty($doc['has_file']) && ! empty($doc['download_url']) && $doc['download_url'] !== '#')
                                <a href="{{ $doc['download_url'] }}"
                                   title="Unduh {{ $doc['nama'] }}"
                                   class="inline-flex items-center justify-center w-7 h-7 rounded-full border border-gray-200 bg-white hover:bg-gray-100 text-gray-500 hover:text-gray-700 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                </a>
                            @endif

                            <button type="button"
                                    @click="openDocSplit({{ $idx }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-gray-200 bg-white hover:bg-sky-50 hover:border-sky-300 hover:text-sky-700 text-xs font-semibold text-gray-700 transition cursor-pointer shrink-0 active:scale-95 shadow-2xs">
                                <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Lihat</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-2 pt-2 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400 shrink-0">
            <span>Format: PDF, JPG, PNG</span>
            <span>Maks. 10 MB/file</span>
        </div>
    </div>
@else
    <!-- PANEL PREVIEW DOKUMEN 1 BOX PENUH DI SISI KANAN (SPLIT-SCREEN BERDAMPINGAN DENGAN CHECKLIST) -->
    <div class="flex-1 min-h-0 flex flex-col bg-white rounded-3xl border border-gray-200/80 shadow-[0_8px_30px_rgba(0,0,0,0.06)] overflow-hidden">
        <!-- Header Viewer -->
        <div class="px-4 py-3 border-b border-gray-100 bg-slate-50/80 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-200/60 flex items-center justify-center shrink-0 shadow-2xs">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs sm:text-sm font-bold text-gray-900 truncate" x-text="currentDoc?.nama"></h3>
                    <p class="text-[11px] text-gray-500 font-mono" x-text="'Dokumen ' + (activeDocIndex + 1) + ' dari ' + docs.length + ' · ' + (currentDoc?.tipe ?? 'PDF') + ' · ' + (currentDoc?.ukuran ?? '')"></p>
                </div>
            </div>

            <!-- Action Toolbar -->
            <div class="flex items-center gap-1.5 shrink-0">
                @if ($showQrScanner)
                    <button type="button"
                            x-show="currentDoc?.nama?.toLowerCase().includes('kematian')"
                            @click="bukaScannerQr()"
                            title="Pindai QR Akta Kematian"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#1d68d8] border border-blue-200 text-[11px] font-bold transition cursor-pointer">
                        <span>Pindai QR</span>
                    </button>
                @endif

                <div class="flex items-center gap-1" x-show="hasRealPreview && isCurrentDocImage">
                    <button type="button"
                            @click="zoomLevel = Math.max(70, zoomLevel - 15)"
                            title="Perkecil"
                            class="w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-gray-100 text-gray-600 flex items-center justify-center text-xs font-bold transition cursor-pointer">
                        -
                    </button>
                    <span class="text-[11px] font-mono font-semibold text-gray-500 w-9 text-center" x-text="zoomLevel + '%'"></span>
                    <button type="button"
                            @click="zoomLevel = Math.min(180, zoomLevel + 15)"
                            title="Perbesar Gambar"
                            class="w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-gray-100 text-gray-600 flex items-center justify-center text-xs font-bold transition cursor-pointer">
                        +
                    </button>
                </div>

                <template x-if="hasRealPreview">
                    <div class="flex items-center gap-1">
                        <a :href="currentDoc.url"
                           target="_blank"
                           rel="noopener noreferrer"
                           title="Buka di Tab Baru"
                           class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-sky-50 hover:border-sky-300 hover:text-[#1d68d8] text-gray-600 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </a>
                        <a :href="currentDoc.download_url || currentDoc.url"
                           title="Unduh Dokumen"
                           class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-gray-100 text-gray-600 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                        </a>
                    </div>
                </template>

                <button type="button"
                        @click="splitViewOpen = false"
                        title="Tutup Pratinjau"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0c2a55] hover:bg-[#133b75] text-white text-[11px] font-semibold transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Tutup</span>
                </button>
            </div>
        </div>

        <!-- Horizontal Tab Bar (Pindah Dokumen Cepat) -->
        <div class="px-3 py-2 bg-gray-50/90 border-b border-gray-100 flex items-center gap-1.5 overflow-x-auto no-scrollbar shrink-0">
            <template x-for="(doc, idx) in docs" :key="idx">
                <button type="button"
                        @click="activeDocIndex = idx; zoomLevel = 100"
                        class="px-2.5 py-1 rounded-xl text-[11px] font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1.5 shrink-0"
                        :class="activeDocIndex === idx ? 'bg-[#0c2a55] text-white shadow-xs font-bold' : 'bg-white text-gray-600 border border-gray-200/80 hover:bg-gray-100'">
                    <svg class="w-3 h-3" :class="activeDocIndex === idx ? 'text-sky-300' : 'text-gray-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span x-text="doc.nama"></span>
                </button>
            </template>
        </div>

        <!-- Document Canvas Body -->
        <div class="flex-1 min-h-0 bg-slate-100 flex flex-col overflow-hidden">
            <template x-if="hasRealPreview && !isCurrentDocImage">
                <iframe :src="currentDocPreviewUrl"
                        :title="currentDoc.nama"
                        class="w-full flex-1 min-h-0 border-0 bg-white"></iframe>
            </template>

            <template x-if="hasRealPreview && isCurrentDocImage">
                <div class="w-full flex-1 min-h-0 overflow-auto p-4 flex items-start justify-center">
                    <img :src="currentDoc.url"
                         :alt="currentDoc.nama"
                         class="max-w-full rounded-xl shadow-sm border border-gray-200 bg-white object-contain transition-transform origin-top"
                         :style="'transform: scale(' + (zoomLevel / 100) + ');'">
                </div>
            </template>

            <template x-if="!hasRealPreview">
                <div class="w-full flex-1 min-h-0 overflow-y-auto p-6 flex items-center justify-center">
                    <div class="w-full max-w-md bg-white rounded-2xl p-6 border border-gray-200 shadow-2xs text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-gray-900" x-text="currentDoc?.nama"></div>
                            <div class="text-[11px] text-gray-500 font-mono mt-0.5" x-text="'Format: ' + (currentDoc?.tipe ?? 'PDF') + ' · ' + (currentDoc?.ukuran ?? '-')"></div>
                        </div>
                        <p class="text-xs text-gray-500 leading-relaxed"
                           x-text="currentDoc?.url && currentDoc.url !== '#'
                               ? 'Berkas fisik tidak ditemukan di penyimpanan server. Pastikan file tersedia di storage.'
                               : 'Pratinjau dokumen asli belum tersedia karena berkas fisik belum diunggah oleh pemohon.'"></p>
                    </div>
                </div>
            </template>
        </div>

        <!-- Footer Navigasi Dokumen -->
        <div class="px-4 py-2.5 bg-white border-t border-gray-100 flex items-center justify-between text-xs shrink-0">
            <button type="button"
                    @click="prevDoc()"
                    :disabled="activeDocIndex === 0"
                    :class="activeDocIndex === 0 ? 'opacity-40 cursor-not-allowed text-gray-400' : 'hover:bg-gray-100 text-gray-700 cursor-pointer'"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-gray-200 font-semibold transition">
                &larr; Sebelumnya
            </button>

            <span class="text-[11px] font-mono text-gray-500" x-text="(activeDocIndex + 1) + ' dari ' + docs.length + ' berkas'"></span>

            <button type="button"
                    @click="nextDoc()"
                    :disabled="activeDocIndex === docs.length - 1"
                    :class="activeDocIndex === docs.length - 1 ? 'opacity-40 cursor-not-allowed text-gray-400' : 'hover:bg-gray-100 text-gray-700 cursor-pointer'"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-gray-200 font-semibold transition">
                Selanjutnya &rarr;
            </button>
        </div>
    </div>
@endif
