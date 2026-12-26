<x-portal-layout>
    <x-slot name="title">
        Histori Permohonan - Balai Harta Peninggalan
    </x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8"
         x-data="{
             uploadModalOpen: false,
             selectedId: null,
             selectedNomor: '',
             selectedPewasiat: '',
             hasExistingProof: false,
             fileName: '',
             filePreviewUrl: null,
             openUploadModal(id, nomor, pewasiat, hasExisting) {
                 this.selectedId = id;
                 this.selectedNomor = nomor;
                 this.selectedPewasiat = pewasiat;
                 this.hasExistingProof = hasExisting;
                 this.fileName = '';
                 this.filePreviewUrl = null;
                 if (this.$refs.buktiInput) {
                     this.$refs.buktiInput.value = '';
                 }
                 this.uploadModalOpen = true;
             },
             handleFileChange(event) {
                 const file = event.target.files[0];
                 if (!file) {
                     this.fileName = '';
                     this.filePreviewUrl = null;
                     return;
                 }
                 this.fileName = file.name;
                 if (file.type.startsWith('image/')) {
                     const reader = new FileReader();
                     reader.onload = (e) => { this.filePreviewUrl = e.target.result; };
                     reader.readAsDataURL(file);
                 } else {
                     this.filePreviewUrl = null;
                 }
             }
         }">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-[#0c2a55] tracking-tight">
                    Histori Permohonan
                </h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Daftar riwayat dan status pengajuan permohonan Anda di Balai Harta Peninggalan Surabaya.
                </p>
            </div>

            @if (Auth::user()?->canAccessNotarisServices())
                <a href="{{ route('permohonan.create') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#0066d6] hover:bg-[#0055b8] text-white font-semibold text-xs sm:text-sm rounded-xl shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Ajukan Permohonan Baru</span>
                </a>
            @endif
        </div>

        @if (session('error'))
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-sm font-medium text-red-800 flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->has('bukti_bayar'))
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-sm font-medium text-red-800 flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ $errors->first('bukti_bayar') }}</span>
            </div>
        @endif

        @if (session('status'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm font-medium text-emerald-800 flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <x-pnbp-reminder-banner :reminders="$pnbpReminders ?? collect()" :show-action-link="false" />

        @if (isset($permohonanPerluJadwal) && $permohonanPerluJadwal->isNotEmpty())
            <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200/90 text-blue-950 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#0066d6] text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                        </svg>
                    </div>
                    <div class="space-y-0.5">
                        <h3 class="text-sm font-bold text-[#0c2a55]">Berkas Lolos Verifikasi — Silakan Pilih Jadwal Pembukaan Wasiat</h3>
                        <p class="text-xs text-blue-900/90 leading-relaxed">
                            Terdapat <strong>{{ $permohonanPerluJadwal->count() }}</strong> permohonan yang siap dijadwalkan. Pilih tanggal kosong di kalender (mulai H+1 / besok setelah verifikasi Kurator Muda).
                        </p>
                    </div>
                </div>
                <a href="{{ route('permohonan.jadwal', $permohonanPerluJadwal->first()->id) }}"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#0066d6] hover:bg-[#0055b8] text-white text-xs font-bold shadow-xs transition whitespace-nowrap shrink-0">
                    <span>Pilih Jadwal di Kalender</span>
                </a>
            </div>
        @endif

        <!-- Card List Table -->
        <div class="bg-white rounded-xl border border-gray-200/80 shadow-[0_2px_8px_rgba(0,0,0,0.02)] overflow-hidden">
            @if ($permohonans->isEmpty())
                <div class="p-12 text-center">
                    <div class="w-16 h-16 rounded-full bg-blue-50 text-[#0066d6] flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-gray-800">Belum ada permohonan</h3>
                    <p class="text-xs text-gray-500 max-w-sm mx-auto mt-1 mb-6">
                        @if (Auth::user()?->canAccessNotarisServices())
                            Anda belum pernah membuat pengajuan permohonan pembukaan wasiat tertutup. Klik tombol di bawah untuk mulai.
                        @else
                            Anda belum memiliki riwayat pengajuan permohonan di sistem.
                        @endif
                    </p>
                    @if (Auth::user()?->canAccessNotarisServices())
                        <a href="{{ route('permohonan.create') }}" 
                           class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#0066d6] hover:bg-[#0055b8] text-white font-bold text-xs rounded-xl shadow-sm transition">
                            <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Mulai Pengajuan Baru</span>
                        </a>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-center text-xs text-gray-700 border-collapse">
                        <thead class="bg-[#f0f4f9] text-[#0c2a55] uppercase text-[11px] font-bold border-b border-blue-200/80">
                            <tr>
                                <th class="px-5 py-3.5 text-center border-r border-blue-200/70 whitespace-nowrap">No. Permohonan</th>
                                <th class="px-5 py-3.5 text-center border-r border-blue-200/70">Nama Pewasiat</th>
                                <th class="px-5 py-3.5 text-center border-r border-blue-200/70 whitespace-nowrap">Status</th>
                                <th class="px-5 py-3.5 text-center border-r border-blue-200/70 whitespace-nowrap">Jadwal Pembukaan</th>
                                <th class="px-5 py-3.5 text-center border-r border-blue-200/70 whitespace-nowrap">Tanggal Dibuat</th>
                                <th class="px-5 py-3.5 text-center whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200/80">
                            @foreach ($permohonans as $p)
                                <tr class="hover:bg-blue-50/30 transition">
                                    <td class="px-5 py-4 text-center align-middle border-r border-gray-200/70 font-mono font-semibold text-gray-900 whitespace-nowrap">
                                        {{ $p->nomor_permohonan }}
                                    </td>
                                    <td class="px-5 py-4 text-center align-middle border-r border-gray-200/70 font-medium text-gray-800">
                                        {{ $p->pewasiat?->nama_lengkap ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 text-center align-middle border-r border-gray-200/70 whitespace-nowrap">
                                        @php
                                            $pemohonStatus = $p->pemohon_status_label;
                                            [$badgeClasses, $dotClass] = match ($pemohonStatus) {
                                                'Draft' => ['bg-amber-50 text-amber-800 border border-amber-200/90', 'bg-amber-500'],
                                                'Verifikasi PNBP' => ['bg-sky-50 text-sky-800 border border-sky-200/90', 'bg-sky-500'],
                                                'Verifikasi Berkas' => ['bg-indigo-50 text-indigo-800 border border-indigo-200/90', 'bg-indigo-500'],
                                                'Pilih Jadwal' => ['bg-blue-50 text-blue-800 border border-blue-200/90', 'bg-blue-600'],
                                                'Jadwal Diajukan' => ['bg-teal-50 text-teal-800 border border-teal-200/90', 'bg-teal-600'],
                                                'Perlu Revisi' => ['bg-rose-50 text-rose-800 border border-rose-200/90', 'bg-rose-500'],
                                                'Ditolak' => ['bg-red-50 text-red-800 border border-red-200/90', 'bg-red-500'],
                                                'Selesai' => ['bg-emerald-50 text-emerald-800 border border-emerald-200/90', 'bg-emerald-500'],
                                                default => ['bg-gray-100 text-gray-700 border border-gray-200', 'bg-gray-500'],
                                            };
                                        @endphp
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold whitespace-nowrap {{ $badgeClasses }}">
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotClass }}"></span>
                                            <span>{{ $pemohonStatus }}</span>
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center align-middle border-r border-gray-200/70 whitespace-nowrap">
                                        @if ($p->jadwal_pembukaan)
                                            <div class="font-bold text-[#0c2a55]">
                                                {{ $p->jadwal_pembukaan->copy()->locale('id')->translatedFormat('d M Y') }}
                                            </div>
                                            <div class="text-[11px] text-gray-500">
                                                {{ $p->jadwal_pembukaan->format('H.i') }} WIB
                                            </div>
                                        @elseif ($p->canPemohonChooseSchedule())
                                            <span class="text-[11px] font-semibold text-blue-700">Siap dipilih</span>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center align-middle border-r border-gray-200/70 text-gray-500 whitespace-nowrap">
                                        {{ $p->created_at->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-5 py-4 text-center align-middle whitespace-nowrap">
                                        @php
                                            $hasBuktiBayar = ! empty($p->voucher?->file_voucher);
                                        @endphp
                                        <div class="inline-flex items-center justify-center gap-2 flex-wrap">
                                            @if ($p->canPemohonChooseSchedule())
                                                <a href="{{ route('permohonan.jadwal', $p->id) }}"
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-bold rounded-lg transition {{ $p->jadwal_pembukaan ? 'bg-teal-50 text-teal-800 border border-teal-200 hover:bg-teal-100' : 'bg-[#0c2a55] text-white hover:bg-[#103873] shadow-xs' }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                                                    </svg>
                                                    <span>{{ $p->jadwal_pembukaan ? 'Ubah Jadwal' : 'Pilih Jadwal' }}</span>
                                                </a>
                                            @elseif ($p->jadwal_pembukaan)
                                                <a href="{{ route('permohonan.jadwal', $p->id) }}"
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold rounded-lg bg-slate-50 text-slate-700 border border-slate-200 hover:bg-slate-100 transition">
                                                    <span>Lihat Jadwal</span>
                                                </a>
                                            @endif
                                            @if (($p->jadwal_pembukaan || $p->sidangRoom?->status === 'berlangsung') && ! in_array($p->status, ['draft', 'ditolak'], true))
                                                <a href="{{ route('sidang.room', $p->id) }}"
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-bold rounded-lg transition {{ $p->sidangRoom?->status === 'berlangsung' ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs' : 'bg-[#1d68d8] hover:bg-blue-700 text-white shadow-xs' }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                                                    </svg>
                                                    <span>Masuk Ruang Sidang</span>
                                                </a>
                                            @endif
                                            @if ($hasBuktiBayar)
                                                <a href="{{ route('secure.voucher.show', $p->voucher->id) }}"
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100 transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <span>Lihat Bukti</span>
                                                </a>
                                            @endif
                                            <button type="button"
                                                    @click="openUploadModal({{ $p->id }}, @js($p->nomor_permohonan), @js($p->pewasiat?->nama_lengkap ?? '-'), @js($hasBuktiBayar))"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold rounded-lg transition cursor-pointer {{ $hasBuktiBayar ? 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200' : 'bg-[#0066d6] text-white hover:bg-[#0055b8] shadow-xs' }}">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                                </svg>
                                                <span>{{ $hasBuktiBayar ? 'Ganti Bukti' : 'Upload Bukti Bayar' }}</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($permohonans->hasPages())
                    <div class="p-4 border-t border-gray-100">
                        {{ $permohonans->links() }}
                    </div>
                @endif
            @endif
        </div>

        <!-- Modal Upload Foto Bukti Bayar -->
        <div x-show="uploadModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4"
             @keydown.escape.window="uploadModalOpen = false">
            <div @click.away="uploadModalOpen = false"
                 class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100 space-y-5">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="text-base font-bold text-[#0c2a55]" x-text="hasExistingProof ? 'Ganti Foto Bukti Bayar' : 'Upload Foto Bukti Bayar'"></h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Permohonan <span class="font-mono font-semibold text-gray-800" x-text="selectedNomor"></span>
                        </p>
                    </div>
                    <button type="button" @click="uploadModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST"
                      :action="selectedId ? '/permohonan/' + selectedId + '/bukti-bayar' : '#'"
                      enctype="multipart/form-data"
                      class="space-y-4">
                    @csrf

                    <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3 text-xs">
                        <span class="text-gray-500">Pewasiat:</span>
                        <span class="font-semibold text-gray-800 ml-1" x-text="selectedPewasiat"></span>
                    </div>

                    <div>
                        <label for="modal_bukti_bayar" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Foto / Dokumen Bukti Pembayaran <span class="text-red-500">*</span>
                        </label>
                        <input id="modal_bukti_bayar"
                               x-ref="buktiInput"
                               name="bukti_bayar"
                               type="file"
                               accept="image/jpeg,image/png,image/jpg,application/pdf"
                               required
                               @change="handleFileChange($event)"
                               class="hidden" />
                        <label for="modal_bukti_bayar"
                               class="flex flex-col items-center justify-center px-4 py-6 border-2 border-dashed border-blue-300 hover:border-[#0066d6] bg-blue-50/20 hover:bg-blue-50/50 rounded-xl cursor-pointer transition text-center">
                            <template x-if="filePreviewUrl">
                                <img :src="filePreviewUrl" alt="Preview Bukti Bayar" class="max-h-40 rounded-lg border border-gray-200 mb-2 object-contain" />
                            </template>
                            <template x-if="!filePreviewUrl">
                                <div class="w-10 h-10 rounded-full bg-blue-100 text-[#0066d6] flex items-center justify-center mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                </div>
                            </template>
                            <span x-show="!fileName" class="text-xs font-semibold text-gray-700">
                                Klik untuk pilih foto bukti bayar
                            </span>
                            <span x-show="fileName" x-text="fileName" class="text-xs font-bold text-[#0066d6] break-all"></span>
                            <span class="text-[10px] text-gray-400 mt-1">Format JPG, JPEG, PNG, atau PDF (Maks. 5MB)</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100">
                        <button type="button"
                                @click="uploadModalOpen = false"
                                class="px-4 py-2 rounded-xl border border-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0066d6] hover:bg-[#0055b8] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                            Simpan Bukti Bayar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-portal-layout>
