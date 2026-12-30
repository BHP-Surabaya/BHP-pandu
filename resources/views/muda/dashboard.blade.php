<x-portal-layout>
    <x-slot:title>
        Verifikasi Lanjutan &amp; Penjadwalan - Kurator Keperdataan Muda BHP Surabaya
    </x-slot:title>

    <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6" x-data="{
        activeTab: @js($activeTab ?? 'jadwal'),
        searchLayanan: @js($search ?? ''),
        filterWilayahVisit: 'all'
    }">

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 text-xs font-bold px-2 py-1 cursor-pointer">✕</button>
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1 cursor-pointer">✕</button>
            </div>
        @endif

        <!-- ================= HEADER RUANG KERJA ================= -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <span class="text-[11px] font-bold tracking-widest text-[#1d68d8] uppercase block">
                    RUANG KERJA
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c2a55] tracking-tight mt-1">
                    Verifikasi Lanjutan &amp; Penjadwalan
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Tinjau hasil verifikasi awal, kelola persetujuan jadwal pembukaan wasiat, surat kuasa, dan buat daftar hadir.
                </p>
            </div>

            <div class="inline-flex items-center gap-2 px-3.5 py-2 bg-white border border-gray-200/90 rounded-2xl shadow-2xs text-xs font-semibold text-gray-700 shrink-0 self-start">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                </svg>
                <span>{{ now()->translatedFormat('l, d F Y') }}</span>
            </div>
        </div>

        <!-- ================= 3 TABS NAVIGASI UTAMA ================= -->
        <div class="flex items-center gap-2 border-b border-gray-200/80 pb-2 overflow-x-auto">

            <!-- Tab 1: Hasil Verifikasi Pertama -->
            <button type="button" @click="activeTab = 'verifikasi'"
                    :class="activeTab === 'verifikasi'
                        ? 'bg-blue-50 text-[#1d68d8] border-[#1d68d8] shadow-2xs font-bold'
                        : 'bg-white text-gray-600 hover:text-gray-900 hover:bg-gray-50 border-gray-200/80 font-medium'"
                    class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-2xl border text-xs sm:text-sm transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" :class="activeTab === 'verifikasi' ? 'text-[#1d68d8]' : 'text-gray-400'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                <span>Hasil Verifikasi Pertama</span>
                <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 text-[11px] font-extrabold rounded-full"
                      :class="activeTab === 'verifikasi' ? 'bg-[#1d68d8] text-white' : 'bg-gray-100 text-gray-600'">
                    {{ count($verifikasiList) }}
                </span>
            </button>

            <!-- Tab 2: Penjadwalan Pembukaan -->
            <button type="button" @click="activeTab = 'jadwal'"
                    :class="activeTab === 'jadwal'
                        ? 'bg-blue-50 text-[#1d68d8] border-[#1d68d8] shadow-2xs font-bold'
                        : 'bg-white text-gray-600 hover:text-gray-900 hover:bg-gray-50 border-gray-200/80 font-medium'"
                    class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-2xl border text-xs sm:text-sm transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" :class="activeTab === 'jadwal' ? 'text-[#1d68d8]' : 'text-gray-400'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                </svg>
                <span>Penjadwalan Pembukaan</span>
                <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 text-[11px] font-extrabold rounded-full"
                      :class="activeTab === 'jadwal' ? 'bg-[#1d68d8] text-white' : 'bg-gray-100 text-gray-600'">
                    {{ count($jadwalList) }}
                </span>
            </button>

            <!-- Tab 3: Buat Daftar Hadir -->
            <button type="button" @click="activeTab = 'daftar_hadir'"
                    :class="activeTab === 'daftar_hadir'
                        ? 'bg-blue-50 text-[#1d68d8] border-[#1d68d8] shadow-2xs font-bold'
                        : 'bg-white text-gray-600 hover:text-gray-900 hover:bg-gray-50 border-gray-200/80 font-medium'"
                    class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-2xl border text-xs sm:text-sm transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" :class="activeTab === 'daftar_hadir' ? 'text-[#1d68d8]' : 'text-gray-400'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>Buat Daftar Hadir</span>
                <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 text-[11px] font-extrabold rounded-full"
                      :class="activeTab === 'daftar_hadir' ? 'bg-[#1d68d8] text-white' : 'bg-gray-100 text-gray-600'">
                    {{ count($daftarHadirList) }}
                </span>
            </button>

        </div>

        <!-- ================= TAB 1 CONTENT: HASIL VERIFIKASI PERTAMA ================= -->
        <div x-show="activeTab === 'verifikasi'" x-cloak class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-gray-900">Daftar Hasil Verifikasi Fungsional Pertama</h2>
                        <span class="inline-flex items-center justify-center w-5 h-5 text-xs font-bold rounded-full bg-blue-50 text-[#1d68d8]">
                            {{ count($verifikasiList) }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-0.5 font-medium">
                        Layanan yang memerlukan pemeriksaan dan keputusan lanjutan.
                    </p>
                </div>

                <div class="relative w-full sm:w-80">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" x-model="searchLayanan"
                           placeholder="Cari layanan atau pemohon..."
                           class="w-full pl-9 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-xs text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#1d68d8]/20 focus:border-[#1d68d8] transition" />
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left border-collapse min-w-[960px]">
                    <thead>
                        <tr class="border-b border-gray-200 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <th scope="col" class="py-3 px-3 w-12 text-center">NO.</th>
                            <th scope="col" class="py-3 px-4">NOMOR &amp; JENIS LAYANAN</th>
                            <th scope="col" class="py-3 px-4">NAMA PEMOHON</th>
                            <th scope="col" class="py-3 px-4">NAMA PEWASIAT</th>
                            <th scope="col" class="py-3 px-4">TANGGAL MASUK</th>
                            <th scope="col" class="py-3 px-4">VERIFIKASI PERTAMA</th>
                            <th scope="col" class="py-3 px-4">BATAS STANDAR WAKTU LAYANAN</th>
                            <th scope="col" class="py-3 px-4 text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse ($verifikasiList as $item)
                            <tr class="hover:bg-gray-50/50 transition"
                                x-show="!searchLayanan || {{ Js::from(strtolower($item['nomor_layanan'].' '.$item['nama_pemohon'].' '.$item['jenis_layanan'].' '.$item['nama_pewasiat'])) }}.includes(searchLayanan.toLowerCase())">
                                <td class="py-3.5 px-3 text-center font-mono text-gray-400">
                                    {{ sprintf('%02d', $loop->iteration) }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="text-xs sm:text-sm font-bold text-[#1d68d8] block font-mono">
                                        {{ $item['nomor_layanan'] }}
                                    </span>
                                    <span class="text-[11px] text-gray-400 block mt-0.5 font-normal">
                                        {{ $item['jenis_layanan'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-blue-50 text-[#1d68d8] text-[11px] font-extrabold shrink-0 border border-blue-100">
                                            {{ $item['pemohon_initials'] ?? 'PM' }}
                                        </span>
                                        <span class="font-bold text-gray-900 text-xs sm:text-sm">{{ $item['nama_pemohon'] }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-[#1e1b4b] text-xs">
                                    {{ $item['nama_pewasiat'] ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-gray-700 font-medium">
                                    {{ $item['tanggal_masuk'] }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-semibold text-gray-800 block">{{ $item['tanggal_verifikasi_pertama'] }}</span>
                                    <span class="text-[11px] text-gray-400 block mt-0.5">{{ $item['petugas_pertama'] ?? 'Kurator Pertama' }}</span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="text-xs font-bold text-gray-800 block">{{ $item['batas_sla'] }}</span>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="w-2 h-2 rounded-full inline-block shrink-0 {{ ($item['sla_level'] ?? '') === 'danger' ? 'bg-red-500' : (($item['sla_level'] ?? '') === 'warning' ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                                        <span class="text-xs font-semibold text-gray-700">{{ $item['sla_hari_tersisa'] }} hari tersisa</span>
                                        <span class="text-[11px] text-gray-400">Hari ke-{{ $item['sla_hari_ke'] }} dari {{ $item['sla_total_hari'] }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-right">
                                    <a href="{{ route('muda.verifikasi.show', $item['id']) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-blue-50 hover:border-[#1d68d8] hover:text-[#1d68d8] text-gray-700 text-xs font-semibold shadow-2xs transition active:scale-95">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                        </svg>
                                        <span>Cek Verifikasi</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-xs text-gray-400 font-medium">
                                    Belum ada berkas dari Fungsional Pertama yang perlu ditelaah saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-gray-100 text-xs text-gray-500">
                <p>Menampilkan {{ count($verifikasiList) }} layanan</p>
                <div class="inline-flex items-center gap-1">
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">‹</span>
                    <span class="w-7 h-7 rounded-lg bg-[#0c2a55] text-white font-bold flex items-center justify-center shadow-2xs">1</span>
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">›</span>
                </div>
            </div>
        </div>

        <!-- ================= TAB 2 CONTENT: PENJADWALAN PEMBUKAAN ================= -->
        <div x-show="activeTab === 'jadwal'" class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-6">

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-gray-900">Jadwal Pembukaan Wasiat</h2>
                        <span class="inline-flex items-center justify-center w-5 h-5 text-xs font-bold rounded-full bg-blue-50 text-[#1d68d8]">
                            {{ count($jadwalList) }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-0.5 font-medium">
                        Permohonan pembukaan dan pembacaan wasiat tertutup/rahasia yang menunggu tindak lanjut.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 w-full sm:w-auto">
                    <div class="inline-flex items-center rounded-xl border border-gray-200 bg-gray-50 p-1 text-xs font-semibold shrink-0">
                        <button type="button"
                                @click="filterWilayahVisit = 'all'"
                                :class="filterWilayahVisit === 'all' ? 'bg-[#0c2a55] text-white shadow-2xs' : 'text-gray-600 hover:text-gray-900'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Semua Wilayah
                        </button>
                        <button type="button"
                                @click="filterWilayahVisit = 'dalam_jawa'"
                                :class="filterWilayahVisit === 'dalam_jawa' ? 'bg-emerald-600 text-white shadow-2xs' : 'text-gray-600 hover:text-gray-900'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Dalam Pulau Jawa
                        </button>
                        <button type="button"
                                @click="filterWilayahVisit = 'luar_jawa'"
                                :class="filterWilayahVisit === 'luar_jawa' ? 'bg-amber-600 text-white shadow-2xs' : 'text-gray-600 hover:text-gray-900'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Luar Pulau Jawa
                        </button>
                    </div>

                    <div class="relative w-full sm:w-64">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" x-model="searchLayanan"
                               placeholder="Cari nomor atau pemohon..."
                               class="w-full pl-9 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-xs text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#1d68d8]/20 focus:border-[#1d68d8] transition" />
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left border-collapse min-w-[1020px]">
                    <thead>
                        <tr class="border-b border-gray-200 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <th scope="col" class="py-3 px-3 w-12 text-center">NO.</th>
                            <th scope="col" class="py-3 px-3.5">NOMOR LAYANAN</th>
                            <th scope="col" class="py-3 px-3.5">NAMA PEMOHON &amp; WILAYAH VISIT</th>
                            <th scope="col" class="py-3 px-3.5">NAMA PEWASIAT</th>
                            <th scope="col" class="py-3 px-3.5">BATAS STANDAR WAKTU LAYANAN</th>
                            <th scope="col" class="py-3 px-3.5">JADWAL PEMOHON</th>
                            <th scope="col" class="py-3 px-3.5">NO. TELEPON</th>
                            <th scope="col" class="py-3 px-3.5 text-left">STATUS &amp; AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse ($jadwalList as $item)
                            <tr class="hover:bg-gray-50/50 transition group"
                                x-show="(filterWilayahVisit === 'all' || filterWilayahVisit === @js($item['wilayah_visit'] ?? 'dalam_jawa')) && (!searchLayanan || {{ Js::from(strtolower($item['nomor_layanan'].' '.$item['nomor_register_pembukaan'].' '.$item['nama_pemohon'].' '.($item['nama_pewasiat'] ?? '').' '.$item['jenis_layanan'].' '.($item['wilayah_ringkas'] ?? ''))) }}.includes(searchLayanan.toLowerCase()))">

                                <td class="py-3.5 px-3 text-center font-mono text-gray-400">
                                    {{ sprintf('%02d', $loop->iteration) }}
                                </td>

                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <a href="{{ route('muda.jadwal.show', $item['id']) }}"
                                       class="text-xs sm:text-sm font-bold text-[#1d68d8] block font-mono hover:underline">
                                        {{ $item['nomor_layanan'] }}
                                    </a>
                                    <span class="text-[11px] text-gray-400 block mt-0.5 font-normal">
                                        {{ $item['jenis_layanan'] }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-3.5">
                                    <span class="font-bold text-gray-900 text-xs sm:text-sm block whitespace-nowrap">
                                        {{ $item['nama_pemohon'] }}
                                    </span>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ ($item['wilayah_visit'] ?? '') === 'luar_jawa' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ ($item['wilayah_visit'] ?? '') === 'luar_jawa' ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                                            <span>{{ $item['wilayah_visit_label'] ?? 'Dalam Pulau Jawa' }}</span>
                                        </span>
                                        @if (! empty($item['wilayah_ringkas']) && $item['wilayah_ringkas'] !== '-')
                                            <span class="text-[11px] text-gray-500 truncate max-w-[200px]" title="{{ $item['wilayah_ringkas'] }}">{{ $item['wilayah_ringkas'] }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3.5 px-3.5 font-semibold text-[#1e1b4b] text-xs">
                                    {{ $item['nama_pewasiat'] ?? '-' }}
                                </td>

                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <span class="text-xs font-bold text-gray-800 block">
                                        {{ $item['batas_sla'] }}
                                    </span>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="w-2 h-2 rounded-full inline-block shrink-0 {{ ($item['sla_level'] ?? '') === 'danger' ? 'bg-red-500' : (($item['sla_level'] ?? '') === 'warning' ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                                        <span class="text-xs font-semibold text-gray-700">{{ $item['sla_hari_tersisa'] }} hari tersisa</span>
                                        <span class="text-[11px] text-gray-400">Hari ke-{{ $item['sla_hari_ke'] }} dari {{ $item['sla_total_hari'] }}</span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <span class="text-xs font-bold text-gray-800 block">
                                        {{ $item['jadwal_pemohon_tanggal'] }}
                                    </span>
                                    <span class="text-xs text-gray-500 block mt-0.5">
                                        {{ $item['jadwal_pemohon_waktu'] }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-3.5 whitespace-nowrap font-mono text-gray-700 text-xs">
                                    {{ $item['nomor_telepon'] }}
                                </td>

                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <div class="flex flex-col gap-2 items-start">
                                        @if (($item['status_level'] ?? '') === 'success')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>
                                                <span>{{ $item['status_label'] }}</span>
                                            </span>
                                        @elseif (($item['status_level'] ?? '') === 'info')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500 inline-block"></span>
                                                <span>{{ $item['status_label'] }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 inline-block"></span>
                                                <span>{{ $item['status_label'] }}</span>
                                            </span>
                                        @endif

                                        <a href="{{ route('muda.jadwal.show', $item['id']) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border border-gray-300 bg-white hover:bg-blue-50 hover:border-[#1d68d8] hover:text-[#1d68d8] text-gray-700 text-xs font-semibold shadow-2xs transition active:scale-95">
                                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span>Lihat</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-xs text-gray-400 font-medium">
                                    Tidak ada jadwal pembukaan wasiat yang menunggu tindak lanjut saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-gray-100 text-xs text-gray-500">
                <p>Menampilkan {{ count($jadwalList) }} layanan</p>
                <div class="inline-flex items-center gap-1">
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">‹</span>
                    <span class="w-7 h-7 rounded-lg bg-[#0c2a55] text-white font-bold flex items-center justify-center shadow-2xs">1</span>
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">›</span>
                </div>
            </div>

        </div>

        <!-- ================= TAB 3 CONTENT: BUAT DAFTAR HADIR ================= -->
        <div x-show="activeTab === 'daftar_hadir'" x-cloak class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-gray-900">Buat Daftar Hadir Pembukaan Wasiat</h2>
                        <span class="inline-flex items-center justify-center w-5 h-5 text-xs font-bold rounded-full bg-blue-50 text-[#1d68d8]">
                            {{ count($daftarHadirList) }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-0.5 font-medium">
                        Lihat dan cetak daftar hadir pembukaan dan pembacaan wasiat untuk setiap layanan.
                    </p>
                </div>

                <div class="relative w-full sm:w-80">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" x-model="searchLayanan"
                           placeholder="Cari nomor atau pemohon..."
                           class="w-full pl-9 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-xs text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#1d68d8]/20 focus:border-[#1d68d8] transition" />
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left border-collapse min-w-[1060px]">
                    <thead>
                        <tr class="border-b border-gray-200 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <th scope="col" class="py-3 px-3 w-16 text-center">NO. URUT</th>
                            <th scope="col" class="py-3 px-3.5">NOMOR LAYANAN</th>
                            <th scope="col" class="py-3 px-3.5">JENIS LAYANAN</th>
                            <th scope="col" class="py-3 px-3.5">NAMA PEMOHON</th>
                            <th scope="col" class="py-3 px-3.5">NAMA PEWASIAT</th>
                            <th scope="col" class="py-3 px-3.5">TANGGAL MASUK</th>
                            <th scope="col" class="py-3 px-3.5">JADWAL PEMBUKAAN</th>
                            <th scope="col" class="py-3 px-3.5">STANDAR WAKTU LAYANAN</th>
                            <th scope="col" class="py-3 px-3.5 text-right">DAFTAR HADIR</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse ($daftarHadirList as $item)
                            <tr class="hover:bg-gray-50/50 transition"
                                x-show="!searchLayanan || {{ Js::from(strtolower($item['nomor_layanan'].' '.$item['nomor_register_pembukaan'].' '.$item['nama_pemohon'].' '.($item['nama_pewasiat'] ?? '').' '.$item['detail_layanan'])) }}.includes(searchLayanan.toLowerCase())">
                                <td class="py-3.5 px-3 text-center font-mono text-gray-400">
                                    {{ sprintf('%02d', $loop->iteration) }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <span class="text-xs sm:text-sm font-bold text-[#0c2a55] block">
                                        {{ $item['nomor_register_pembukaan'] }}
                                    </span>
                                    <span class="text-[11px] text-gray-400 block mt-0.5 font-mono">
                                        {{ $item['nomor_layanan'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3.5 text-gray-700 font-medium">
                                    {{ $item['detail_layanan'] }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <span class="font-bold text-gray-900 block">{{ $item['nama_pemohon'] }}</span>
                                    <span class="text-[11px] text-gray-400 block mt-0.5">{{ $item['pekerjaan_pemohon'] }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-[#1e1b4b] text-xs">
                                    {{ $item['nama_pewasiat'] ?? '-' }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap text-gray-700">
                                    {{ $item['tanggal_masuk'] }}
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <span class="font-bold text-gray-800 block">{{ $item['jadwal_pemohon_tanggal'] }}</span>
                                    <span class="text-xs text-gray-500 block mt-0.5">{{ $item['jadwal_pemohon_waktu'] }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    <span class="text-xs font-bold text-gray-800 block">{{ $item['batas_sla'] }}</span>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="w-2 h-2 rounded-full inline-block shrink-0 {{ ($item['sla_level'] ?? '') === 'danger' ? 'bg-red-500' : (($item['sla_level'] ?? '') === 'warning' ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                                        <span class="text-xs font-semibold text-gray-700">{{ $item['sla_hari_tersisa'] }} hari tersisa</span>
                                        <span class="text-[11px] text-gray-400">Hari ke-{{ $item['sla_hari_ke'] }} dari {{ $item['sla_total_hari'] }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap text-right">
                                    <a href="{{ route('muda.daftar-hadir.show', $item['id']) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-blue-50 hover:border-[#1d68d8] hover:text-[#1d68d8] text-gray-700 text-xs font-semibold shadow-2xs transition active:scale-95">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>Lihat</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-xs text-gray-400 font-medium">
                                    Belum ada layanan pembukaan wasiat untuk dibuatkan daftar hadir.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-gray-100 text-xs text-gray-500">
                <p>Menampilkan {{ count($daftarHadirList) }} layanan</p>
                <div class="inline-flex items-center gap-1">
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">‹</span>
                    <span class="w-7 h-7 rounded-lg bg-[#0c2a55] text-white font-bold flex items-center justify-center shadow-2xs">1</span>
                    <span class="w-7 h-7 rounded-lg border border-gray-200 bg-white text-gray-400 flex items-center justify-center">›</span>
                </div>
            </div>
        </div>

    </div>
</x-portal-layout>
