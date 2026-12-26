@props([
    'layanan',
])

@php
    $tahap1 = $layanan['tahap1'] ?? [];
    $hasTahap1 = (bool) ($tahap1['has_data'] ?? false);
@endphp

<!-- KARTU DATA INPUT PEMOHON & HASIL INPUT TAHAP 1 -->
<div class="bg-white rounded-3xl p-4 sm:p-5 border border-gray-100 shadow-[0_4px_20px_rgba(0,0,0,0.03)] flex flex-col transition-all duration-200"
     x-data="{ tahap1ModalOpen: false, activeSection: 'semua', collapsed: false }"
     :class="collapsed ? 'h-auto' : (splitViewOpen ? 'lg:h-[clamp(225px,31vh,290px)]' : 'lg:h-[380px]')">
    <!-- Header Kartu -->
    <div class="flex items-center justify-between gap-2 shrink-0" :class="collapsed ? '' : 'mb-2.5'">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shadow-2xs shrink-0">
                <svg class="w-4 h-4 text-[#10b981]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-bold text-gray-900 tracking-tight leading-tight">
                    Data Input Pemohon
                </h2>
                <p class="text-[11px] text-gray-400 truncate">
                    {{ $layanan['nama_pemohon'] ?? '-' }} · {{ $layanan['tanggal_masuk'] ?? '-' }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            @if ($hasTahap1)
                <button type="button"
                        @click="tahap1ModalOpen = true"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-[11px] font-semibold transition cursor-pointer"
                        title="Perbesar seluruh data input Tahap 1">
                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                    <span>Perbesar</span>
                </button>
            @endif
            <button type="button"
                    @click="collapsed = !collapsed"
                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-600 text-[11px] font-semibold transition cursor-pointer"
                    :title="collapsed ? 'Tampilkan Data Input' : 'Ciutkan agar Checklist Lebih Luas'">
                <svg class="w-3.5 h-3.5 transition-transform" :class="collapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                </svg>
                <span x-text="collapsed ? 'Buka' : 'Ciutkan'"></span>
            </button>
        </div>
    </div>

    @if ($hasTahap1)
        <!-- Quick Filter Tabs untuk Seksi Tahap 1 -->
        <div x-show="!collapsed" class="flex flex-wrap items-center gap-1.5 pb-2.5 mb-2.5 border-b border-gray-100 shrink-0">
            <button type="button" @click="activeSection = 'semua'"
                    :class="activeSection === 'semua' ? 'bg-[#0c2a55] text-white font-bold' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 font-semibold'"
                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition cursor-pointer">
                Semua
            </button>
            <button type="button" @click="activeSection = 'pemohon'"
                    :class="activeSection === 'pemohon' ? 'bg-[#0c2a55] text-white font-bold' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 font-semibold'"
                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition cursor-pointer">
                Pemohon
            </button>
            <button type="button" @click="activeSection = 'pewasiat'"
                    :class="activeSection === 'pewasiat' ? 'bg-[#4a1d84] text-white font-bold' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 font-semibold'"
                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition cursor-pointer">
                Pewasiat
            </button>
            <button type="button" @click="activeSection = 'kematian'"
                    :class="activeSection === 'kematian' ? 'bg-[#4a1d84] text-white font-bold' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 font-semibold'"
                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition cursor-pointer">
                Kematian
            </button>
            <button type="button" @click="activeSection = 'wasiat'"
                    :class="activeSection === 'wasiat' ? 'bg-[#1d68d8] text-white font-bold' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 font-semibold'"
                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition cursor-pointer">
                DPW &amp; Akta
            </button>
            <button type="button" @click="activeSection = 'keluarga'"
                    :class="activeSection === 'keluarga' ? 'bg-[#4a1d84] text-white font-bold' : 'bg-gray-50 text-gray-600 hover:bg-gray-100 font-semibold'"
                    class="px-2.5 py-1 rounded-lg text-[11px] whitespace-nowrap transition cursor-pointer">
                Pasangan &amp; Anak
            </button>
        </div>
    @endif

    <div x-show="!collapsed" class="space-y-3 flex-1 min-h-0 overflow-y-auto pr-1">
        <!-- Identitas Akun Pemohon -->
        <div x-show="activeSection === 'semua' || activeSection === 'pemohon'" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div class="px-2.5 py-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">NAMA LENGKAP PEMOHON</div>
                <div class="text-xs font-bold text-gray-900 mt-0.5">{{ $layanan['nama_pemohon'] ?? '-' }}</div>
            </div>

            <div class="px-2.5 py-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">NIK PEMOHON</div>
                <div class="text-xs font-semibold text-gray-900 font-mono mt-0.5">{{ $layanan['nik'] ?? '-' }}</div>
            </div>

            <div class="px-2.5 py-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">EMAIL</div>
                <div class="text-xs font-medium text-gray-700 truncate mt-0.5">{{ $layanan['email'] ?? '-' }}</div>
            </div>

            <div class="px-2.5 py-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">NOMOR TELEPON</div>
                <div class="text-xs font-medium text-gray-700 font-mono mt-0.5">{{ $layanan['nomor_telepon'] ?? '-' }}</div>
            </div>

            <div class="px-2.5 py-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">ALAMAT DOMISILI</div>
                <div class="text-xs font-medium text-gray-700 mt-0.5">{{ $layanan['alamat_domisili'] ?? '-' }}</div>
            </div>

            <div class="px-2.5 py-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">JENIS PERMOHONAN</div>
                <div class="text-xs font-bold text-[#0b2e66] mt-0.5">{{ $layanan['detail_layanan'] ?? 'Pembukaan Wasiat Tertutup' }}</div>
            </div>
        </div>

        @if ($hasTahap1)
            <!-- Seksi I: Identitas Pewasiat -->
            <div x-show="activeSection === 'semua' || activeSection === 'pewasiat'" :class="activeSection === 'semua' ? 'pt-3 border-t border-gray-100' : ''" class="space-y-2">
                <div class="flex items-center gap-1.5 text-[10px] font-extrabold text-[#2e1065] uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#4a1d84]"></span>
                    <span>Tahap 1 · Seksi I: Identitas Pewasiat</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <div class="p-2 rounded-xl bg-purple-50/40 border border-purple-100/80 sm:col-span-2">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Nama Lengkap Pewasiat</div>
                        <div class="font-extrabold text-[#1e1b4b] mt-0.5">{{ $tahap1['nama_lengkap'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Dahulu Bernama</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['dahulu_bernama'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Alias</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['alias'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">NIK Pewasiat</div>
                        <div class="font-mono font-bold text-gray-900 mt-0.5 select-all">{{ $tahap1['nik'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Jenis Kelamin</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['jenis_kelamin'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80 sm:col-span-2">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tempat, Tanggal Lahir</div>
                        <div class="font-semibold text-gray-800 mt-0.5">{{ $tahap1['tempat_tanggal_lahir'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80 sm:col-span-2">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tempat Tinggal Terakhir</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['tempat_tinggal_terakhir'] }}</div>
                    </div>
                </div>
            </div>

            <!-- Seksi II: Informasi Kematian Pewasiat -->
            <div x-show="activeSection === 'semua' || activeSection === 'kematian'" :class="activeSection === 'semua' ? 'pt-3 border-t border-gray-100' : ''" class="space-y-2">
                <div class="flex items-center gap-1.5 text-[10px] font-extrabold text-[#2e1065] uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#4a1d84]"></span>
                    <span>Seksi II: Informasi Kematian Pewasiat</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tempat Kematian</div>
                        <div class="font-semibold text-gray-800 mt-0.5">{{ $tahap1['tempat_kematian'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tanggal Kematian</div>
                        <div class="font-semibold text-gray-800 mt-0.5">{{ $tahap1['tanggal_kematian'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Nomor Akta Kematian</div>
                        <div class="font-mono font-semibold text-gray-900 mt-0.5 select-all">{{ $tahap1['nomor_akta_kematian'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tanggal Akta Kematian</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['tanggal_akta_kematian'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80 sm:col-span-2">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Pejabat Pembuat Akta Kematian</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['pejabat_pembuat_akta_kematian'] }}</div>
                    </div>
                </div>
            </div>

            <!-- Seksi III & IV: Pencatatan Wasiat (DPW) & Akta Penyimpanan -->
            <div x-show="activeSection === 'semua' || activeSection === 'wasiat'" :class="activeSection === 'semua' ? 'pt-3 border-t border-gray-100' : ''" class="space-y-2">
                <div class="flex items-center gap-1.5 text-[10px] font-extrabold text-[#0b2e66] uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1d68d8]"></span>
                    <span>Seksi III &amp; IV: Pencatatan DPW &amp; Akta Penyimpanan Wasiat</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Nomor Surat DPW</div>
                        <div class="font-mono font-semibold text-gray-900 mt-0.5 select-all">{{ $tahap1['nomor_surat_dpw'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tanggal Surat DPW</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['tanggal_surat_dpw'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80 sm:col-span-2">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Status Pencatatan DPW</div>
                        <div class="mt-0.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                {{ $tahap1['status_pencatatan'] }}
                            </span>
                        </div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Nomor Akta Penyimpanan</div>
                        <div class="font-mono font-semibold text-gray-900 mt-0.5 select-all">{{ $tahap1['nomor_akta_penyimpanan'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Tanggal Akta Penyimpanan</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['tanggal_akta_penyimpanan'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Nama Notaris</div>
                        <div class="font-semibold text-gray-800 mt-0.5">{{ $tahap1['nama_notaris'] }}</div>
                    </div>
                    <div class="p-2 rounded-xl bg-gray-50/60 border border-gray-100/80">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Kedudukan Notaris</div>
                        <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['kedudukan_notaris'] }}</div>
                    </div>
                </div>
            </div>

            <!-- Seksi V: Perkawinan & Pasangan -->
            <div x-show="activeSection === 'semua' || activeSection === 'keluarga'" :class="activeSection === 'semua' ? 'pt-3 border-t border-gray-100' : ''" class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 text-[10px] font-extrabold text-[#2e1065] uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#4a1d84]"></span>
                        <span>Seksi V: Perkawinan &amp; Pasangan</span>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold {{ $tahap1['status_kawin'] === 'kawin' ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $tahap1['status_kawin_label'] }}
                    </span>
                </div>

                @if ($tahap1['status_kawin'] === 'kawin')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        <div class="p-2 rounded-xl bg-purple-50/30 border border-purple-100/70">
                            <div class="text-[10px] font-bold text-gray-400 uppercase">Bukti Perkawinan</div>
                            <div class="font-semibold text-gray-800 mt-0.5">{{ $tahap1['bukti_perkawinan'] }}</div>
                        </div>
                        <div class="p-2 rounded-xl bg-purple-50/30 border border-purple-100/70">
                            <div class="text-[10px] font-bold text-gray-400 uppercase">Nomor Bukti Perkawinan</div>
                            <div class="font-mono font-semibold text-gray-900 mt-0.5">{{ $tahap1['nomor_bukti_perkawinan'] }}</div>
                        </div>
                        <div class="p-2 rounded-xl bg-purple-50/30 border border-purple-100/70">
                            <div class="text-[10px] font-bold text-gray-400 uppercase">Tanggal Perkawinan</div>
                            <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['tanggal_kawin'] }}</div>
                        </div>
                        <div class="p-2 rounded-xl bg-purple-50/30 border border-purple-100/70">
                            <div class="text-[10px] font-bold text-gray-400 uppercase">Tempat Perkawinan</div>
                            <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['tempat_kawin'] }}</div>
                        </div>
                        <div class="p-2 rounded-xl bg-purple-50/30 border border-purple-100/70 sm:col-span-2">
                            <div class="text-[10px] font-bold text-gray-400 uppercase">Instansi Penerbit Dokumen</div>
                            <div class="font-medium text-gray-800 mt-0.5">{{ $tahap1['pejabat_pembuat_bukti'] }}</div>
                        </div>
                    </div>

                    @if (! empty($tahap1['pasangans']))
                        <div class="space-y-1.5">
                            @foreach ($tahap1['pasangans'] as $idx => $pasangan)
                                <div class="p-2 rounded-xl bg-gray-50/70 border border-gray-100 text-xs flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-900 truncate">{{ $idx + 1 }}. {{ $pasangan['nama_lengkap'] }}</div>
                                        <div class="text-[10px] text-gray-500">Pasangan · {{ $pasangan['jenis_kelamin'] }}</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-gray-200 font-mono text-[10px] text-gray-700 shrink-0 select-all">
                                        NIK {{ $pasangan['nik'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>

            <!-- Seksi VI: Anak Pewasiat / Ahli Waris -->
            <div x-show="activeSection === 'semua' || activeSection === 'keluarga'" class="pt-3 border-t border-gray-100 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 text-[10px] font-extrabold text-[#2e1065] uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#4a1d84]"></span>
                        <span>Seksi VI: Anak Pewasiat / Ahli Waris ({{ count($tahap1['ahli_waris']) }})</span>
                    </div>
                </div>

                @if (! empty($tahap1['ahli_waris']))
                    <div class="space-y-1.5">
                        @foreach ($tahap1['ahli_waris'] as $idx => $anak)
                            <div class="p-2.5 rounded-xl bg-gray-50/70 border border-gray-100 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="font-bold text-gray-900">{{ $idx + 1 }}. {{ $anak['nama_lengkap'] }}</div>
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-gray-200 font-mono text-[10px] text-gray-700 shrink-0 select-all">
                                        NIK {{ $anak['nik'] }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-gray-600 flex flex-wrap gap-x-3 gap-y-0.5">
                                    <span>JK: {{ $anak['jenis_kelamin'] }}</span>
                                    <span>TTL: {{ $anak['tempat_lahir'] }}</span>
                                </div>
                                @if ($anak['alamat'] !== '-')
                                    <div class="text-[11px] text-gray-500">Alamat: {{ $anak['alamat'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-100 text-xs text-gray-500 italic">
                        Tidak ada anak kandung / ahli waris yang dicantumkan pada Tahap 1.
                    </div>
                @endif
            </div>
        @elseif (! empty($layanan['nama_pewasiat']))
            <div class="pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs shrink-0">
                <span class="text-gray-400 font-medium">Nama Pewaris / Pewasiat:</span>
                <span class="font-extrabold text-[#1e1b4b]">{{ $layanan['nama_pewasiat'] }}</span>
            </div>
        @endif

        {{ $slot }}
    </div>

    @if ($hasTahap1)
        <!-- Modal Perbesar Data Input Tahap 1 -->
        <div x-show="tahap1ModalOpen"
             x-cloak
             style="display: none;"
             @keydown.escape.window="tahap1ModalOpen = false"
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6">
            <div @click.away="tahap1ModalOpen = false"
                 class="bg-white rounded-3xl max-w-4xl w-full max-h-[88vh] shadow-2xl border border-gray-100 flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-[#faf7fd]">
                    <div>
                        <h3 class="text-base font-extrabold text-[#2e1065]">Ringkasan Lengkap Data Input Tahap 1</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $layanan['nomor_layanan'] ?? '-' }} · Pemohon: {{ $layanan['nama_pemohon'] ?? '-' }}
                        </p>
                    </div>
                    <button type="button"
                            @click="tahap1ModalOpen = false"
                            class="w-8 h-8 rounded-full bg-white hover:bg-gray-100 border border-gray-200 text-gray-500 flex items-center justify-center transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto space-y-5 text-xs">
                    <!-- Seksi I -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold text-[#2e1065] uppercase tracking-wider">Seksi I: Identitas Pewasiat</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-gray-50 p-3.5 rounded-2xl border border-gray-100">
                            <div><span class="text-gray-400 block">Nama Lengkap</span><strong class="text-gray-900">{{ $tahap1['nama_lengkap'] }}</strong></div>
                            <div><span class="text-gray-400 block">Dahulu Bernama</span><span class="text-gray-800">{{ $tahap1['dahulu_bernama'] }}</span></div>
                            <div><span class="text-gray-400 block">Alias</span><span class="text-gray-800">{{ $tahap1['alias'] }}</span></div>
                            <div><span class="text-gray-400 block">NIK Pewasiat</span><strong class="font-mono text-gray-900 select-all">{{ $tahap1['nik'] }}</strong></div>
                            <div><span class="text-gray-400 block">Jenis Kelamin</span><span class="text-gray-800">{{ $tahap1['jenis_kelamin'] }}</span></div>
                            <div><span class="text-gray-400 block">Tempat, Tanggal Lahir</span><span class="text-gray-800">{{ $tahap1['tempat_tanggal_lahir'] }}</span></div>
                            <div class="sm:col-span-3"><span class="text-gray-400 block">Tempat Tinggal Terakhir</span><span class="text-gray-800">{{ $tahap1['tempat_tinggal_terakhir'] }}</span></div>
                        </div>
                    </div>

                    <!-- Seksi II -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold text-[#2e1065] uppercase tracking-wider">Seksi II: Informasi Kematian Pewasiat</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-gray-50 p-3.5 rounded-2xl border border-gray-100">
                            <div><span class="text-gray-400 block">Tempat Kematian</span><strong class="text-gray-900">{{ $tahap1['tempat_kematian'] }}</strong></div>
                            <div><span class="text-gray-400 block">Tanggal Kematian</span><strong class="text-gray-900">{{ $tahap1['tanggal_kematian'] }}</strong></div>
                            <div><span class="text-gray-400 block">Nomor Akta Kematian</span><strong class="font-mono text-gray-900 select-all">{{ $tahap1['nomor_akta_kematian'] }}</strong></div>
                            <div><span class="text-gray-400 block">Tanggal Akta Kematian</span><span class="text-gray-800">{{ $tahap1['tanggal_akta_kematian'] }}</span></div>
                            <div class="sm:col-span-2"><span class="text-gray-400 block">Pejabat Pembuat Akta Kematian</span><span class="text-gray-800">{{ $tahap1['pejabat_pembuat_akta_kematian'] }}</span></div>
                        </div>
                    </div>

                    <!-- Seksi III & IV -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <h4 class="text-xs font-extrabold text-[#0b2e66] uppercase tracking-wider">Seksi III: Pencatatan Wasiat (DPW)</h4>
                            <div class="space-y-2 bg-gray-50 p-3.5 rounded-2xl border border-gray-100">
                                <div><span class="text-gray-400 block">Nomor Surat DPW</span><strong class="font-mono text-gray-900 select-all">{{ $tahap1['nomor_surat_dpw'] }}</strong></div>
                                <div><span class="text-gray-400 block">Tanggal Surat DPW</span><span class="text-gray-800">{{ $tahap1['tanggal_surat_dpw'] }}</span></div>
                                <div><span class="text-gray-400 block">Status Pencatatan</span><span class="font-semibold text-blue-700">{{ $tahap1['status_pencatatan'] }}</span></div>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <h4 class="text-xs font-extrabold text-[#0b2e66] uppercase tracking-wider">Seksi IV: Akta Penyimpanan Wasiat</h4>
                            <div class="space-y-2 bg-gray-50 p-3.5 rounded-2xl border border-gray-100">
                                <div><span class="text-gray-400 block">Nomor Akta Penyimpanan</span><strong class="font-mono text-gray-900 select-all">{{ $tahap1['nomor_akta_penyimpanan'] }}</strong></div>
                                <div><span class="text-gray-400 block">Tanggal Akta Penyimpanan</span><span class="text-gray-800">{{ $tahap1['tanggal_akta_penyimpanan'] }}</span></div>
                                <div><span class="text-gray-400 block">Notaris &amp; Kedudukan</span><strong class="text-gray-900">{{ $tahap1['nama_notaris'] }}</strong> ({{ $tahap1['kedudukan_notaris'] }})</div>
                            </div>
                        </div>
                    </div>

                    <!-- Seksi V -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold text-[#2e1065] uppercase tracking-wider">Seksi V: Perkawinan &amp; Pasangan ({{ $tahap1['status_kawin_label'] }})</h4>
                        @if ($tahap1['status_kawin'] === 'kawin')
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-purple-50/40 p-3.5 rounded-2xl border border-purple-100">
                                <div><span class="text-gray-400 block">Bukti Perkawinan</span><strong class="text-gray-900">{{ $tahap1['bukti_perkawinan'] }}</strong></div>
                                <div><span class="text-gray-400 block">Nomor Bukti</span><strong class="font-mono text-gray-900">{{ $tahap1['nomor_bukti_perkawinan'] }}</strong></div>
                                <div><span class="text-gray-400 block">Tanggal Perkawinan</span><span class="text-gray-800">{{ $tahap1['tanggal_kawin'] }}</span></div>
                                <div><span class="text-gray-400 block">Tempat Perkawinan</span><span class="text-gray-800">{{ $tahap1['tempat_kawin'] }}</span></div>
                                <div class="sm:col-span-2"><span class="text-gray-400 block">Instansi Penerbit</span><span class="text-gray-800">{{ $tahap1['pejabat_pembuat_bukti'] }}</span></div>
                            </div>
                            @if (! empty($tahap1['pasangans']))
                                <div class="overflow-x-auto rounded-xl border border-gray-200">
                                    <table class="w-full text-left">
                                        <thead class="bg-gray-50 text-gray-600 font-bold border-b border-gray-200">
                                            <tr>
                                                <th class="px-3 py-2 w-10">No</th>
                                                <th class="px-3 py-2">Nama Pasangan</th>
                                                <th class="px-3 py-2">NIK</th>
                                                <th class="px-3 py-2">Jenis Kelamin</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach ($tahap1['pasangans'] as $idx => $pasangan)
                                                <tr>
                                                    <td class="px-3 py-2 text-gray-500">{{ $idx + 1 }}</td>
                                                    <td class="px-3 py-2 font-semibold text-gray-900">{{ $pasangan['nama_lengkap'] }}</td>
                                                    <td class="px-3 py-2 font-mono text-gray-700">{{ $pasangan['nik'] }}</td>
                                                    <td class="px-3 py-2 text-gray-700">{{ $pasangan['jenis_kelamin'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        @else
                            <p class="text-gray-500 italic">Pewasiat berstatus tidak kawin / belum kawin.</p>
                        @endif
                    </div>

                    <!-- Seksi VI -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold text-[#2e1065] uppercase tracking-wider">Seksi VI: Anak Pewasiat / Ahli Waris</h4>
                        @if (! empty($tahap1['ahli_waris']))
                            <div class="overflow-x-auto rounded-xl border border-gray-200">
                                <table class="w-full text-left">
                                    <thead class="bg-gray-50 text-gray-600 font-bold border-b border-gray-200">
                                        <tr>
                                            <th class="px-3 py-2 w-10">No</th>
                                            <th class="px-3 py-2">Nama Anak Kandung</th>
                                            <th class="px-3 py-2">NIK</th>
                                            <th class="px-3 py-2">JK</th>
                                            <th class="px-3 py-2">Tempat / Tgl Lahir</th>
                                            <th class="px-3 py-2">Alamat</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach ($tahap1['ahli_waris'] as $idx => $anak)
                                            <tr>
                                                <td class="px-3 py-2 text-gray-500">{{ $idx + 1 }}</td>
                                                <td class="px-3 py-2 font-semibold text-gray-900">{{ $anak['nama_lengkap'] }}</td>
                                                <td class="px-3 py-2 font-mono text-gray-700">{{ $anak['nik'] }}</td>
                                                <td class="px-3 py-2 text-gray-700">{{ $anak['jenis_kelamin'] }}</td>
                                                <td class="px-3 py-2 text-gray-700">{{ $anak['tempat_lahir'] }}</td>
                                                <td class="px-3 py-2 text-gray-700">{{ $anak['alamat'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-gray-500 italic">Tidak ada anak kandung / ahli waris yang dicantumkan.</p>
                        @endif
                    </div>
                </div>

                <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex justify-end">
                    <button type="button"
                            @click="tahap1ModalOpen = false"
                            class="px-4 py-2 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
