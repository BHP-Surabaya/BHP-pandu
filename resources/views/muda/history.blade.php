<x-portal-layout>
    <x-slot:title>
        History Verifikasi Lanjutan - Kurator Keperdataan Muda BHP Surabaya
    </x-slot:title>

    <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6" x-data="{
        searchHistory: @js($search ?? ''),
        modalDokumenOpen: false,
        selectedHistory: null,
        openDokumenModal(item) {
            this.selectedHistory = item;
            this.modalDokumenOpen = true;
        }
    }">

        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <span class="text-[11px] font-bold tracking-widest text-[#1d68d8] uppercase block">
                    DASHBOARD KURATOR MUDA · ARSIP VERIFIKASI
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c2a55] tracking-tight mt-1">
                    History Verifikasi Lanjutan
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Seluruh layanan yang telah mendapatkan keputusan Kurator Muda beserta rincian dokumen hukumnya.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <div class="bg-white border border-gray-200/80 rounded-2xl p-3 px-4 shadow-xs flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l4 2" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Riwayat</p>
                        <p class="text-lg font-black text-gray-900 leading-tight">{{ $stats['total_riwayat'] }}</p>
                    </div>
                </div>

                <div class="bg-white border border-gray-200/80 rounded-2xl p-3 px-4 shadow-xs flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Disetujui</p>
                        <p class="text-lg font-black text-emerald-600 leading-tight">{{ $stats['total_disetujui'] }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Card: Daftar Riwayat Verifikasi -->
        <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-6">

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Daftar Riwayat Verifikasi</h2>
                    <p class="text-xs text-gray-400 mt-0.5 font-medium">
                        Seluruh layanan yang telah mendapatkan keputusan Fungsional Muda.
                    </p>
                </div>

                <div class="relative w-full sm:w-80">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" x-model="searchHistory"
                           placeholder="Cari nomor atau jenis layanan..."
                           class="w-full pl-9 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-xs text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#1d68d8]/20 focus:border-[#1d68d8] transition" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[920px]">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                            <th scope="col" class="py-3 px-3 w-12 text-center">NO.</th>
                            <th scope="col" class="py-3 px-4">NOMOR LAYANAN</th>
                            <th scope="col" class="py-3 px-4">JENIS LAYANAN</th>
                            <th scope="col" class="py-3 px-4">TANGGAL MASUK</th>
                            <th scope="col" class="py-3 px-4">VERIFIKASI PERTAMA</th>
                            <th scope="col" class="py-3 px-4">TANGGAL AKHIR STANDAR WAKTU LAYANAN</th>
                            <th scope="col" class="py-3 px-4">HASIL</th>
                            <th scope="col" class="py-3 px-4 text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-xs">
                        @forelse ($historyList as $item)
                            <tr class="hover:bg-gray-50/50 transition"
                                x-show="!searchHistory || {{ Js::from(strtolower($item['nomor_layanan'].' '.$item['nama_pemohon'].' '.$item['jenis_layanan'].' '.$item['catatan'])) }}.includes(searchHistory.toLowerCase())">
                                <td class="py-4 px-3 text-center font-mono text-gray-400">
                                    {{ sprintf('%02d', $loop->iteration) }}
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="text-xs sm:text-sm font-bold text-[#1d68d8] block font-mono">
                                        {{ $item['nomor_layanan'] }}
                                    </span>
                                    <span class="text-[11px] text-gray-400 block mt-0.5">
                                        {{ $item['nama_pemohon'] }} · {{ $item['petugas_verifikator'] }}
                                    </span>
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap font-semibold text-gray-800">
                                    {{ $item['jenis_layanan'] }}
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap text-gray-700">
                                    {{ $item['tanggal_masuk'] }}
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap text-gray-700">
                                    {{ $item['tanggal_verifikasi_pertama'] }}
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="font-semibold text-gray-800 block">{{ $item['tanggal_akhir_sla'] }}</span>
                                    <span class="text-[11px] text-gray-400 block mt-0.5">14 hari kalender</span>
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap">
                                    @if ($item['status_hasil'] === 'disetujui')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>{{ $item['status_label'] }}</span>
                                        </span>
                                    @elseif ($item['status_hasil'] === 'ditolak')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <span>{{ $item['status_label'] }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>{{ $item['status_label'] }}</span>
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap text-right">
                                    <button type="button"
                                            @click="openDokumenModal({{ Js::from($item) }})"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border border-gray-300 bg-white hover:bg-blue-50 hover:border-[#1d68d8] hover:text-[#1d68d8] text-gray-700 text-xs font-semibold shadow-2xs transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>Lihat</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-xs text-gray-400 font-medium">
                                    Belum ada riwayat verifikasi yang tersimpan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-gray-100 text-xs text-gray-500">
                <p>Menampilkan {{ count($historyList) }} dari {{ count($historyList) }} riwayat</p>
                <div class="inline-flex items-center gap-1">
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">‹</span>
                    <span class="w-7 h-7 rounded-lg bg-[#0c2a55] text-white font-bold flex items-center justify-center shadow-2xs">1</span>
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">›</span>
                </div>
            </div>
        </div>

        <!-- ================= MODAL: DAFTAR DOKUMEN HUKUM ================= -->
        <div x-show="modalDokumenOpen"
             x-cloak
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="modalDokumenOpen = false"
                 class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-gray-100">

                <div class="flex items-start justify-between pb-3 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#0c2a55]">Daftar Dokumen Hukum</h2>
                        <p class="text-xs text-gray-500 mt-0.5"
                           x-text="(selectedHistory?.nomor_layanan || '-') + ' · Sesuai kewenangan Fungsional Muda'"></p>
                    </div>
                    <button type="button" @click="modalDokumenOpen = false" aria-label="Tutup" class="text-gray-400 hover:text-gray-600 text-lg font-bold p-1 cursor-pointer">×</button>
                </div>

                <!-- Banner Status Keputusan Akhir -->
                <div class="p-4 rounded-2xl border flex items-center justify-between gap-4"
                     :class="selectedHistory?.status_hasil === 'disetujui'
                        ? 'bg-emerald-50/70 border-emerald-200'
                        : (selectedHistory?.status_hasil === 'ditolak' ? 'bg-rose-50/70 border-rose-200' : 'bg-amber-50/70 border-amber-200')">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border"
                              :class="selectedHistory?.status_hasil === 'disetujui'
                                ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                                : (selectedHistory?.status_hasil === 'ditolak' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-amber-100 text-amber-800 border-amber-200')">
                            <span class="w-1.5 h-1.5 rounded-full"
                                  :class="selectedHistory?.status_hasil === 'disetujui'
                                    ? 'bg-emerald-600'
                                    : (selectedHistory?.status_hasil === 'ditolak' ? 'bg-rose-600' : 'bg-amber-600')"></span>
                            <span x-text="selectedHistory?.status_label"></span>
                        </span>
                    </div>
                    <div class="text-right">
                        <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider block">Keputusan akhir</span>
                        <span class="text-xs sm:text-sm font-bold text-gray-900" x-text="selectedHistory?.jenis_layanan"></span>
                    </div>
                </div>

                <!-- Dokumen dan hasil pemeriksaan -->
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Dokumen dan hasil pemeriksaan</h3>

                    <!-- Card 1: Konsep daftar hadir pembukaan wasiat -->
                    <div class="p-3.5 rounded-2xl border border-gray-200 bg-gray-50/60 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gray-900" x-text="selectedHistory?.dokumen_daftar_hadir_judul"></p>
                                <p class="text-[11px] text-gray-500 mt-0.5" x-text="selectedHistory?.dokumen_daftar_hadir_status"></p>
                            </div>
                        </div>
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold shrink-0">✓</span>
                    </div>

                    <!-- Card 2: Surat Kuasa -->
                    <div class="p-3.5 rounded-2xl border border-gray-200 bg-gray-50/60 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gray-900" x-text="selectedHistory?.dokumen_surat_kuasa_judul"></p>
                                <p class="text-[11px] text-gray-500 mt-0.5" x-text="selectedHistory?.dokumen_surat_kuasa_status"></p>
                            </div>
                        </div>
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold shrink-0">✓</span>
                    </div>
                </div>

                <!-- Metadata Grid -->
                <div class="grid grid-cols-3 gap-3 p-4 rounded-2xl bg-gray-50 border border-gray-100 text-xs">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">Tanggal masuk</span>
                        <span class="font-bold text-gray-800 mt-0.5 block" x-text="selectedHistory?.tanggal_masuk"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">Verifikasi pertama</span>
                        <span class="font-bold text-gray-800 mt-0.5 block" x-text="selectedHistory?.tanggal_verifikasi_pertama"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">Akhir Standar Waktu Layanan</span>
                        <span class="font-bold text-gray-800 mt-0.5 block" x-text="selectedHistory?.tanggal_akhir_sla"></span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-3 border-t border-gray-100">
                    <template x-if="selectedHistory?.can_open_daftar_hadir">
                        <a :href="'{{ url('/muda/daftar-hadir') }}/' + selectedHistory?.id"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 transition">
                            <span>Buka Daftar Hadir</span>
                        </a>
                    </template>
                    <span x-show="!selectedHistory?.can_open_daftar_hadir" class="text-[11px] text-gray-400">
                        <span x-text="'Verifikator: ' + (selectedHistory?.petugas_verifikator || '-')"></span>
                    </span>

                    <button type="button" @click="modalDokumenOpen = false"
                            class="px-5 py-2.5 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold shadow-xs cursor-pointer transition">
                        Selesai
                    </button>
                </div>
            </div>
        </div>

    </div>
</x-portal-layout>
