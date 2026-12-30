<x-portal-layout>
    <x-slot:title>
        Persetujuan Jadwal - {{ $jadwalData['nomor_layanan'] }}
    </x-slot:title>

    @push('styles')
        <style>
            @media print {
                body.printing-persetujuan-modal .no-print-modal-bg {
                    display: none !important;
                }
                body.printing-persetujuan-modal #persetujuan-modal-backdrop {
                    position: static !important;
                    background: transparent !important;
                    padding: 0 !important;
                    overflow: visible !important;
                }
                body.printing-persetujuan-modal #persetujuan-modal-card {
                    box-shadow: none !important;
                    border: none !important;
                    max-width: 100% !important;
                    padding: 0 !important;
                    margin: 0 !important;
                }
                body.printing-persetujuan-modal #print-persetujuan-sheet {
                    border: none !important;
                    box-shadow: none !important;
                    padding: 0 !important;
                }
            }
            @page {
                size: A4 portrait;
                margin: 1.5cm;
            }
        </style>
    @endpush

    <div class="p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto space-y-6" x-data="{
        modalPratinjauOpen: false,
        keputusan: @js(old('keputusan_jadwal', $jadwalData['keputusan_jadwal'] ?? '')),
        printPersetujuan() {
            document.body.classList.add('printing-persetujuan-modal');
            const cleanup = () => document.body.classList.remove('printing-persetujuan-modal');
            window.addEventListener('afterprint', cleanup, { once: true });
            setTimeout(() => window.print(), 50);
        }
    }">

        <!-- Top Back & Header -->
        <div class="no-print-modal-bg space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('muda.dashboard', ['tab' => 'jadwal']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-2xs transition">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali ke Daftar</span>
                </a>

                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-gray-200 text-xs font-semibold text-gray-700 shadow-2xs">
                    <span class="w-2 h-2 rounded-full {{ $jadwalData['sla_level'] === 'danger' ? 'bg-red-500' : ($jadwalData['sla_level'] === 'warning' ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                    <span>Standar Waktu Layanan: {{ $jadwalData['sla_hari_tersisa'] }} hari kalender tersisa (Hari ke-{{ $jadwalData['sla_hari_ke'] }} dari {{ $jadwalData['sla_total_hari'] }})</span>
                </div>
            </div>

            <div>
                <span class="text-[11px] font-bold tracking-widest text-[#1d68d8] uppercase block">
                    PENJADWALAN PEMBUKAAN · PERSETUJUAN JADWAL
                </span>
                <div class="flex flex-wrap items-center gap-3 mt-1">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c2a55] tracking-tight">
                        Persetujuan Jadwal Pembukaan Wasiat
                    </h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#1d68d8] border border-blue-200">
                        {{ $jadwalData['nomor_register_pembukaan'] }}
                    </span>
                </div>
            </div>

            @if (session('success'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-xs">
                    <span>{{ session('success') }}</span>
                    <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 font-bold px-2 cursor-pointer">✕</button>
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-xs">
                    <span>{{ session('error') }}</span>
                    <button type="button" @click="$el.parentElement.remove()" class="text-rose-600 font-bold px-2 cursor-pointer">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                    <div class="font-bold">Periksa kembali isian Anda:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- ================= CARD 1: RINGKASAN PENGAJUAN JADWAL ================= -->
            <section class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Ringkasan Pengajuan Jadwal</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Informasi permohonan pembukaan dan pembacaan wasiat tertutup/rahasia untuk diajukan kepada Kepala BHP Surabaya.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('sidang.room', $permohonan->id) }}"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1d68d8] hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                            <span>Ruang Sidang Virtual</span>
                        </a>

                        <button type="button"
                                @click="modalPratinjauOpen = true"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold shadow-xs transition shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            <span>Pratinjau Surat</span>
                        </button>
                    </div>
                </div>

                @if (! ($jadwalData['has_jadwal_pemohon'] ?? false) && empty($jadwalData['jadwal_baru_full']))
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        <div class="space-y-0.5 leading-relaxed">
                            <p class="font-bold text-amber-950">Menunggu Pemohon Memilih Jadwal di Kalender</p>
                            <p>
                                Pemohon belum memilih jadwal pembukaan wasiat. Pemilihan jadwal oleh pemohon dibuka mulai H+1 (besok) setelah verifikasi Kurator Muda (paling awal <strong>{{ $jadwalData['earliest_pemohon_date_label'] ?? '-' }}</strong>) dan akan otomatis tampil di sini serta di dashboard penjadwalan Kurator Madya.
                            </p>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">NO LAYANAN</span>
                        <span class="font-bold text-[#0c2a55] text-sm mt-1 block">{{ $jadwalData['nomor_register_pembukaan'] }}</span>
                        <span class="text-[11px] font-mono text-gray-400 block mt-0.5">{{ $jadwalData['nomor_layanan'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">NAMA PEMOHON</span>
                        <span class="font-bold text-gray-900 text-sm mt-1 block">{{ $jadwalData['nama_pemohon'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">NAMA PEWASIAT</span>
                        <span class="font-bold text-gray-900 text-sm mt-1 block">{{ $jadwalData['nama_pewasiat'] ?? '-' }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">NOMOR TELEPON</span>
                        <span class="font-mono font-semibold text-gray-800 text-sm mt-1 block">{{ $jadwalData['nomor_telepon'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl {{ ($jadwalData['has_jadwal_pemohon'] ?? false) ? 'bg-blue-50/60 border border-blue-200' : 'bg-amber-50/50 border border-amber-200/80' }}">
                        <span class="text-[10px] font-bold uppercase tracking-wider {{ ($jadwalData['has_jadwal_pemohon'] ?? false) ? 'text-[#1d68d8]' : 'text-amber-700' }} block">JADWAL YANG DIAJUKAN</span>
                        @if ($jadwalData['has_jadwal_pemohon'] ?? false)
                            <span class="font-bold text-[#0c2a55] mt-1 block">{{ $jadwalData['jadwal_diajukan_full'] }}</span>
                            <span class="text-[11px] text-[#1d68d8] font-medium block mt-0.5">Dipilih oleh pemohon via kalender</span>
                        @else
                            <span class="font-bold text-amber-800 mt-1 block">{{ $jadwalData['jadwal_diajukan_full'] }}</span>
                            <span class="text-[11px] text-amber-700/80 block mt-0.5">Belum ada jadwal diajukan</span>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">BATAS AKHIR STANDAR WAKTU LAYANAN</span>
                        <span class="font-bold text-gray-900 mt-1 block">{{ $jadwalData['batas_sla'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">WILAYAH VISIT KANTOR NOTARIS</span>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ ($jadwalData['wilayah_visit'] ?? '') === 'luar_jawa' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ ($jadwalData['wilayah_visit'] ?? '') === 'luar_jawa' ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                                <span>{{ $jadwalData['wilayah_visit_label'] ?? 'Belum Ditentukan' }}</span>
                            </span>
                        </div>
                        @if (! empty($jadwalData['kantor_wilayah_ringkas']))
                            <span class="text-[11px] text-gray-600 font-medium block mt-1">{{ $jadwalData['kantor_wilayah_ringkas'] }}</span>
                        @endif
                    </div>

                    @if (!empty($jadwalData['jadwal_baru_full']))
                        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 sm:col-span-2 lg:col-span-3">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">JADWAL BARU (KESEPAKATAN)</span>
                            <span class="font-extrabold text-emerald-900 mt-1 block">{{ $jadwalData['jadwal_baru_full'] }}</span>
                            @if (!empty($jadwalData['catatan_kesepakatan']))
                                <span class="text-[11px] text-emerald-700 mt-1 block">{{ $jadwalData['catatan_kesepakatan'] }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </section>

            <!-- ================= CARD 2: UPLOAD PERSETUJUAN JADWAL ================= -->
            <section class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Upload Persetujuan Jadwal Pembukaan dan Pembacaan Wasiat Tertutup/Rahasia</h2>
                    <p class="text-xs text-gray-500 mt-1">
                        Unggah pindaian lembar Persetujuan Jadwal yang telah ditandatangani Kepala BHP Surabaya untuk membuka kolom Keputusan Persetujuan Jadwal (PDF, JPG, atau PNG maksimal 10 MB).
                    </p>
                </div>

                <form action="{{ route('muda.jadwal.upload-persetujuan', $permohonan->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold shadow-2xs transition cursor-pointer {{ $jadwalData['has_persetujuan_upload'] ? 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-emerald-100' : 'bg-white border-[#1d68d8] text-[#1d68d8] hover:bg-blue-50' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            @if ($jadwalData['has_persetujuan_upload'])
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            @else
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                            @endif
                        </svg>
                        <span>{{ $jadwalData['has_persetujuan_upload'] ? '✓ Dokumen Persetujuan Terunggah (Ganti File)' : 'Upload Persetujuan Jadwal Pembukaan dan Pembacaan Wasiat Tertutup/Rahasia' }}</span>
                        <input type="file"
                               name="file"
                               accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                               class="sr-only"
                               onchange="this.form.submit()" />
                    </label>

                    @if ($jadwalData['persetujuan_file_url'])
                        <a href="{{ $jadwalData['persetujuan_file_url'] }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700 transition">
                            <span>Lihat Berkas</span>
                        </a>
                    @endif
                </form>

                @if ($jadwalData['has_persetujuan_upload'])
                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold">{{ $jadwalData['persetujuan_file_name'] }}</span>
                            <span class="text-emerald-700 ml-2">Ukuran: {{ $jadwalData['persetujuan_file_size_mb'] }} MB · Kolom Keputusan Persetujuan Jadwal kini aktif di bawah.</span>
                        </div>
                    </div>
                @endif
            </section>

            <!-- ================= CARD 3: KEPUTUSAN PERSETUJUAN JADWAL ================= -->
            @if ($jadwalData['has_persetujuan_upload'])
                <section class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-5">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Keputusan Persetujuan Jadwal</h2>
                        <p class="text-xs text-gray-500 mt-1">
                            Wajib pilih salah satu keputusan dari Kepala BHP Surabaya. Jika ada perubahan jadwal, isikan jadwal baru sesuai kesepakatan dengan pemohon.
                        </p>
                    </div>

                    <form action="{{ route('muda.jadwal.keputusan', $permohonan->id) }}" method="POST" class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label @click="keputusan = 'disetujui'"
                                   class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition"
                                   :class="keputusan === 'disetujui' ? 'border-[#1d68d8] bg-blue-50/50 ring-2 ring-[#1d68d8]/20' : 'border-gray-200 hover:bg-gray-50'">
                                <input type="radio" name="keputusan_jadwal" value="disetujui" x-model="keputusan" class="mt-1 text-[#1d68d8] focus:ring-[#1d68d8]">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">Jadwal Disetujui</p>
                                    <p class="text-xs text-gray-500 mt-0.5">Kepala BHP Surabaya menyetujui jadwal pembukaan yang diajukan pemohon.</p>
                                </div>
                            </label>

                            <label @click="keputusan = 'perubahan'"
                                   class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition"
                                   :class="keputusan === 'perubahan' ? 'border-amber-500 bg-amber-50/50 ring-2 ring-amber-500/20' : 'border-gray-200 hover:bg-gray-50'">
                                <input type="radio" name="keputusan_jadwal" value="perubahan" x-model="keputusan" class="mt-1 text-amber-600 focus:ring-amber-500">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">Perubahan Jadwal</p>
                                    <p class="text-xs text-gray-500 mt-0.5">Tentukan tanggal &amp; waktu baru sesuai kesepakatan dengan pemohon.</p>
                                </div>
                            </label>
                        </div>

                        <!-- Sub-form Perubahan Jadwal -->
                        <div x-show="keputusan === 'perubahan'" x-cloak class="p-5 rounded-2xl bg-amber-50/60 border border-amber-200 space-y-4">
                            <div>
                                <h3 class="text-sm font-bold text-amber-950">Jadwal Baru Sesuai Kesepakatan dengan Pemohon</h3>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    Hubungi pemohon di <span class="font-mono font-bold">{{ $jadwalData['nomor_telepon'] }}</span> lalu catat jadwal pembukaan pengganti di bawah ini.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Hari &amp; Tanggal Baru</label>
                                    <input type="text"
                                           name="jadwal_baru_hari_tanggal"
                                           value="{{ old('jadwal_baru_hari_tanggal', $jadwalData['jadwal_baru_hari_tanggal']) }}"
                                           placeholder="Contoh: Senin, 26 Mei 2025"
                                           class="w-full rounded-xl border-gray-300 text-xs p-2.5 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Waktu Pelaksanaan</label>
                                    <input type="text"
                                           name="jadwal_baru_waktu"
                                           value="{{ old('jadwal_baru_waktu', $jadwalData['jadwal_baru_waktu']) }}"
                                           placeholder="Contoh: 10.00 WIB"
                                           class="w-full rounded-xl border-gray-300 text-xs p-2.5 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Catatan Kesepakatan dengan Pemohon</label>
                                <textarea name="catatan_kesepakatan"
                                          rows="2"
                                          placeholder="Contoh: Pemohon setuju jadwal pengganti melalui telepon..."
                                          class="w-full rounded-xl border-gray-300 text-xs p-2.5 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20">{{ old('catatan_kesepakatan', $jadwalData['catatan_kesepakatan']) }}</textarea>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            @if ($jadwalData['has_keputusan'])
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    @if ($jadwalData['keputusan_jadwal'] === 'perubahan' && $jadwalData['jadwal_baru_full'])
                                        <span>Jadwal baru tersimpan: {{ $jadwalData['jadwal_baru_full'] }}</span>
                                    @else
                                        <span>Keputusan tersimpan: Jadwal Disetujui</span>
                                    @endif
                                </span>
                            @else
                                <span class="text-xs text-gray-400">Pilih keputusan lalu simpan untuk membuka langkah tindak lanjut di bawah.</span>
                            @endif

                            <button type="submit"
                                    :disabled="!keputusan"
                                    :class="!keputusan ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-[#0c2a55] hover:bg-[#103873] cursor-pointer'"
                                    class="px-5 py-2.5 rounded-xl text-white text-xs font-bold shadow-xs transition"
                                    x-text="keputusan === 'perubahan' ? 'Simpan Jadwal Baru' : 'Simpan Keputusan'">
                            </button>
                        </div>
                    </form>
                </section>
            @endif

            <!-- ================= CARD 4: TINDAK LANJUT: APAKAH PERLU SURAT KUASA? ================= -->
            <section class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Tindak Lanjut: Apakah Perlu Surat Kuasa?</h2>
                        <p class="text-xs text-gray-500 mt-1">
                            Jika diwakilkan oleh pegawai yang ditunjuk, lanjutkan ke pembuatan Surat Kuasa. Jika dihadiri langsung, lanjutkan ke Penerbitan Dokumen.
                        </p>
                    </div>

                    @if ($jadwalData['perlu_surat_kuasa'] === true)
                        <span class="px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-[#1d68d8] text-xs font-bold">
                            Perlu Surat Kuasa
                        </span>
                    @elseif ($jadwalData['perlu_surat_kuasa'] === false)
                        <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                            Hadir Langsung Kepala BHP
                        </span>
                    @endif
                </div>

                @php
                    $canChooseKuasa = $jadwalData['has_persetujuan_upload'] && $jadwalData['has_keputusan'];
                @endphp

                @if (! $canChooseKuasa)
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                        Unggah Persetujuan Jadwal dan pilih salah satu <strong>Keputusan Persetujuan Jadwal</strong> terlebih dahulu sebelum memilih tindak lanjut.
                    </div>
                @endif

                <form action="{{ route('muda.jadwal.pilih-kuasa', $permohonan->id) }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @csrf

                    <button type="submit"
                            name="perlu_surat_kuasa"
                            value="ya"
                            @disabled(! $canChooseKuasa)
                            class="text-left p-4 rounded-2xl border transition {{ $canChooseKuasa ? ($jadwalData['perlu_surat_kuasa'] === true ? 'border-[#1d68d8] bg-blue-50/50 cursor-pointer' : 'border-gray-200 bg-white hover:border-[#1d68d8] hover:bg-blue-50/30 cursor-pointer') : 'border-gray-200 bg-gray-50 opacity-55 cursor-not-allowed' }}">
                        <p class="text-sm font-bold text-[#0c2a55]">Ya, Perlu Surat Kuasa</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Menuju ke halaman Surat Kuasa untuk mengisi rincian, memilih penerima kuasa, dan mencetak surat.
                        </p>
                    </button>

                    <button type="submit"
                            name="perlu_surat_kuasa"
                            value="tidak"
                            @disabled(! $canChooseKuasa)
                            class="text-left p-4 rounded-2xl border transition {{ $canChooseKuasa ? ($jadwalData['perlu_surat_kuasa'] === false ? 'border-emerald-500 bg-emerald-50/50 cursor-pointer' : 'border-gray-200 bg-white hover:border-emerald-500 hover:bg-emerald-50/30 cursor-pointer') : 'border-gray-200 bg-gray-50 opacity-55 cursor-not-allowed' }}">
                        <p class="text-sm font-bold text-gray-900">Tidak, Lanjut ke Penerbitan Dokumen</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Langsung melanjutkan ke halaman Penerbitan Dokumen tanpa membuat Surat Kuasa.
                        </p>
                    </button>
                </form>
            </section>

            <!-- ================= CARD 5: UPLOAD SURAT KUASA ================= -->
            <section class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 sm:p-7 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Upload Surat Kuasa</h2>
                        <p class="text-xs text-gray-500 mt-1">
                            Unggah pindaian Surat Kuasa yang telah diisi, dicetak, dan ditandatangani Kepala BHP Surabaya beserta penerima kuasa (PDF, JPG, atau PNG maksimal 10 MB).
                        </p>
                    </div>

                    <form action="{{ route('muda.jadwal.upload-surat-kuasa', $permohonan->id) }}" method="POST" enctype="multipart/form-data" class="shrink-0">
                        @csrf
                        <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold transition {{ $jadwalData['surat_kuasa_printed'] ? ($jadwalData['has_surat_kuasa_upload'] ? 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-emerald-100 cursor-pointer' : 'bg-white border-[#1d68d8] text-[#1d68d8] hover:bg-blue-50 cursor-pointer') : 'bg-gray-100 border-gray-200 text-gray-400 cursor-not-allowed' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                            </svg>
                            <span>{{ $jadwalData['has_surat_kuasa_upload'] ? '✓ Surat Kuasa Terunggah' : 'Upload Surat Kuasa' }}</span>
                            <input type="file"
                                   name="file"
                                   accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                   class="sr-only"
                                   @disabled(! $jadwalData['surat_kuasa_printed'])
                                   onchange="this.form.submit()" />
                        </label>
                    </form>
                </div>

                @if ($jadwalData['has_surat_kuasa_upload'])
                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold">{{ $jadwalData['surat_kuasa_file_name'] }}</span>
                            <span class="text-emerald-700 ml-2">Ukuran: {{ $jadwalData['surat_kuasa_file_size_mb'] }} MB</span>
                        </div>
                        @if ($jadwalData['surat_kuasa_file_url'])
                            <a href="{{ $jadwalData['surat_kuasa_file_url'] }}" target="_blank" class="font-bold text-emerald-800 underline">
                                Lihat Berkas
                            </a>
                        @endif
                    </div>
                @endif

                <!-- 4 Step Progress Pills -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    @php
                        $step1Done = $jadwalData['perlu_surat_kuasa'] === true;
                        $step2Done = $jadwalData['surat_kuasa_filled'];
                        $step3Done = $jadwalData['surat_kuasa_printed'];
                        $step4Done = $jadwalData['has_surat_kuasa_upload'];
                    @endphp
                    <div class="p-3 rounded-2xl border {{ $step1Done ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-gray-50 border-gray-200 text-gray-500 font-medium' }}">
                        {{ $step1Done ? '✓ ' : '' }}1. Pilih Ya, Perlu Surat Kuasa
                    </div>
                    <div class="p-3 rounded-2xl border {{ $step2Done ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-gray-50 border-gray-200 text-gray-500 font-medium' }}">
                        {{ $step2Done ? '✓ ' : '' }}2. Isi Surat Kuasa &amp; Penerima Kuasa
                    </div>
                    <div class="p-3 rounded-2xl border {{ $step3Done ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-gray-50 border-gray-200 text-gray-500 font-medium' }}">
                        {{ $step3Done ? '✓ ' : '' }}3. Print Surat Kuasa
                    </div>
                    <div class="p-3 rounded-2xl border {{ $step4Done ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-gray-50 border-gray-200 text-gray-500 font-medium' }}">
                        {{ $step4Done ? '✓ ' : '' }}4. Upload Surat Kuasa
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-gray-100">
                    <p class="text-xs text-gray-500">
                        Selesaikan pengisian, pencetakan, dan unggah Surat Kuasa untuk mengaktifkan tombol Lanjutkan ke Penerbitan Dokumen.
                    </p>

                    <form action="{{ route('muda.jadwal.lanjut-penerbitan', $permohonan->id) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit"
                                @disabled(! $step4Done)
                                class="px-5 py-2.5 rounded-xl text-xs font-bold transition {{ $step4Done ? 'bg-[#0c2a55] hover:bg-[#103873] text-white shadow-xs cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed' }}">
                            Lanjutkan ke Penerbitan Dokumen
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <!-- ================= MODAL: PRATINJAU PERSETUJUAN JADWAL ================= -->
        <div x-show="modalPratinjauOpen"
             x-cloak
             id="persetujuan-modal-backdrop"
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-xs flex items-start justify-center p-4 sm:p-6">
            <div @click.away="modalPratinjauOpen = false"
                 id="persetujuan-modal-card"
                 class="bg-white rounded-3xl max-w-3xl w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-gray-100 my-4">

                <div class="no-print flex items-start justify-between pb-3 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#0c2a55]">Pratinjau Persetujuan Jadwal</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $jadwalData['nomor_layanan'] }} · {{ $jadwalData['nama_pemohon'] }} · Format Lembar Persetujuan
                        </p>
                    </div>
                    <button type="button" @click="modalPratinjauOpen = false" aria-label="Tutup" class="text-gray-400 hover:text-gray-600 text-lg font-bold p-1 cursor-pointer">×</button>
                </div>

                <!-- Printable Official Letter Sheet -->
                <div id="print-persetujuan-sheet" class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 text-[13px] text-slate-900 leading-relaxed font-serif space-y-5">
                    <div class="text-center pb-3 border-b-2 border-slate-900">
                        <p class="text-base font-extrabold uppercase tracking-wide font-sans">PERSETUJUAN JADWAL</p>
                        <p class="text-sm font-bold uppercase tracking-wide font-sans mt-0.5">PEMBUKAAN DAN PEMBACAAN WASIAT TERTUTUP/RAHASIA</p>
                        <p class="text-xs font-semibold font-sans mt-1">No Layanan: {{ $jadwalData['nomor_register_pembukaan'] }}</p>
                    </div>
                    <div class="border-b border-slate-900 -mt-4"></div>

                    <div class="pt-1">
                        <p>Kepada Yth.</p>
                        <p class="font-bold">Kepala BHP Surabaya</p>
                        <p>di Tempat</p>
                    </div>

                    <p class="text-justify">
                        Disampaikan pengajuan jadwal pembukaan dan pembacaan wasiat tertutup/rahasia dari pemohon untuk mendapatkan persetujuan dan perintah lebih lanjut, dengan rincian:
                    </p>

                    <table class="w-full text-[13px] border-collapse">
                        <tbody>
                            <tr>
                                <td class="py-1 w-44">Nama pemohon</td>
                                <td class="py-1 w-4">:</td>
                                <td class="py-1 font-semibold">{{ $jadwalData['nama_pemohon'] }}</td>
                            </tr>
                            <tr>
                                <td class="py-1">Nomor telepon</td>
                                <td class="py-1">:</td>
                                <td class="py-1">{{ $jadwalData['nomor_telepon'] }}</td>
                            </tr>
                            <tr>
                                <td class="py-1">Jadwal yang diajukan</td>
                                <td class="py-1">:</td>
                                <td class="py-1 font-semibold">{{ $jadwalData['jadwal_diajukan_full'] }}</td>
                            </tr>
                            <tr>
                                <td class="py-1">Batas akhir standar waktu layanan</td>
                                <td class="py-1">:</td>
                                <td class="py-1">{{ $jadwalData['batas_sla'] }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="space-y-2">
                        <p class="font-bold uppercase font-sans text-xs tracking-wide">PERSETUJUAN / PENJADWALAN ULANG</p>
                        <div class="border border-dashed border-slate-500 p-4 space-y-2.5 rounded-lg">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-block w-4 h-4 border border-slate-700 shrink-0"></span>
                                <span>Jadwal disetujui</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="inline-block w-4 h-4 border border-slate-700 shrink-0"></span>
                                <span>Jadwal ulang secara manual setelah menghubungi pemohon</span>
                            </div>
                            <p class="pt-1">Tanggal yang diajukan: ........................................</p>
                            <p>Catatan <em>(coret salah satu)</em>: &nbsp;&nbsp; Dihadiri langsung &nbsp;&nbsp;&nbsp;&nbsp; Diwakilkan</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="font-bold font-sans text-xs uppercase tracking-wide">Perintah Penunjukan <strong>Kuasa</strong></p>
                        <p class="text-justify">
                            Apabila pembukaan dan pembacaan wasiat tertutup/rahasia diwakilkan, Kepala BHP Surabaya wajib menunjuk pegawai untuk bertindak sebagai kuasa dalam pelaksanaan pembukaan dan pembacaan wasiat tersebut di atas, yaitu:
                        </p>

                        <table class="w-full border border-slate-800 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-slate-50">
                                    <th class="border border-slate-800 py-2 px-3 w-12 text-center font-bold">No.</th>
                                    <th class="border border-slate-800 py-2 px-3 text-center font-bold">Nama</th>
                                    <th class="border border-slate-800 py-2 px-3 text-center font-bold">Jabatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="border border-slate-800 py-3 px-3 text-center">1</td>
                                    <td class="border border-slate-800 py-3 px-3"></td>
                                    <td class="border border-slate-800 py-3 px-3"></td>
                                </tr>
                                <tr>
                                    <td class="border border-slate-800 py-3 px-3 text-center">2</td>
                                    <td class="border border-slate-800 py-3 px-3"></td>
                                    <td class="border border-slate-800 py-3 px-3"></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="border border-slate-800 py-2.5 px-3 text-[11.5px] leading-snug">
                                        <strong>Catatan:</strong><br>
                                        <em>Apabila disaat yang bersamaan, pegawai di nomor 1 berhalangan, maka pegawai yang ditunjuk untuk pembukaan dan pembacaan wasiat tertutup/rahasia adalah pegawai yang tercantum di nomor selanjutnya.</em>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <div class="w-64 text-left space-y-1">
                            <p>Sidoarjo, .......-.......-.........</p>
                            <p>Kepala <strong>BHP Surabaya</strong></p>
                            <div class="h-16"></div>
                            <p class="font-bold">{{ $kepalaBhp['nama'] }}</p>
                        </div>
                    </div>
                </div>

                <div class="no-print flex items-center justify-between pt-3 border-t border-gray-100">
                    <button type="button" @click="modalPratinjauOpen = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 cursor-pointer">
                        &lt; Kembali
                    </button>

                    <button type="button" @click="printPersetujuan()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold shadow-xs cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.076-.672-2.13-1.27-3.086m0 0A10.02 10.02 0 0112 4.5c4.76 0 8.746 3.324 9.77 7.784M12 4.5v15m0 0l-3-3m3 3l3-3" />
                        </svg>
                        <span>Print Persetujuan Jadwal</span>
                    </button>
                </div>
            </div>
        </div>

    </div>
</x-portal-layout>
