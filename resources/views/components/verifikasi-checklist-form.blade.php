@props([
    'action',
    'backRoute',
    'subtitle',
    'nextStageButtonLabel' => 'Lolos Semua (Iya) — Lanjutkan',
    'showQrScanner' => false,
])

@php
    $sections = \App\Services\VerifikasiChecklistService::sections();
@endphp

<!-- ================= KARTU VERIFIKASI PERMOHONAN (FULL WIDTH DI BAWAH & SCROLL MANDIRI) ================= -->
<div class="bg-white rounded-3xl border border-gray-100 shadow-[0_4px_20px_rgba(0,0,0,0.03)] overflow-hidden flex flex-col lg:flex-1 lg:min-h-0">

    <!-- Header Card (Tetap diam di atas panel verifikasi) -->
    <div class="p-5 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-100 shrink-0">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center shadow-2xs flex-shrink-0">
                <svg class="w-5 h-5 text-sky-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900 tracking-tight">
                    Verifikasi Data Input dan Persyaratan
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    {{ $subtitle }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <template x-if="hasTidak">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                    <span x-text="tidakCount">0</span>&nbsp;poin perlu perbaikan
                </span>
            </template>

            <span class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-gray-50 border border-gray-200/80 text-xs font-semibold text-gray-700 font-mono shadow-2xs">
                <span x-text="completedCount" class="font-bold text-[#1d68d8]">0</span>&nbsp;dari 13 diperiksa
            </span>
        </div>
    </div>

    @if ($errors->any())
        <div class="mx-6 mt-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1 shrink-0">
            <div class="font-bold">Periksa kembali hasil telaah Anda:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Verifikasi -->
    <form action="{{ $action }}" method="POST" class="flex flex-col lg:flex-1 lg:min-h-0">
        @csrf

        <div class="lg:flex-1 lg:min-h-0 lg:overflow-y-auto">
            <!-- Table Poin Pemeriksaan Resmi Sesuai Acuan SOP -->
            <div class="overflow-x-auto lg:overflow-x-visible">
                <table class="w-full text-left border-collapse">
                    <thead class="lg:sticky lg:top-0 lg:z-10">
                        <tr class="border-b border-gray-200 bg-slate-50 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        <th scope="col" class="py-3 px-4 w-12 text-center">NO.</th>
                        <th scope="col" class="py-3 px-4">POIN PEMERIKSAAN DATA &amp; PERSYARATAN</th>
                        <th scope="col" class="py-3 px-6 text-right w-44">CEKLIST (HASIL)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs text-gray-700 font-medium">
                    @foreach ($sections as $section)
                        <tr class="bg-slate-100/80 border-t border-b border-gray-200/80">
                            <td class="py-2.5 px-4 text-center font-black text-[#0b2e66]">{{ $section['number'] }}</td>
                            <td colspan="2" class="py-2.5 px-4 font-bold text-[#0b2e66] tracking-wide">
                                {!! $section['html'] !!}
                            </td>
                        </tr>

                        @foreach ($section['items'] as $item)
                            @php
                                $key = $item['key'];
                                $isQrItem = $showQrScanner && $key === 'p_2_a';
                            @endphp
                            <tr class="transition"
                                :class="answers.{{ $key }} === 'tidak' ? 'bg-rose-50/35' : ({{ $isQrItem ? 'qrVerified ? \'bg-emerald-50/40\' : ' : '' }}'hover:bg-gray-50/50')">
                                <td class="py-3.5 px-4 text-center text-gray-500 font-bold align-top">{{ $item['code'] }}</td>
                                <td class="py-3.5 px-4 text-gray-800 leading-relaxed align-top">
                                    <div>{!! $item['html'] !!}</div>

                                    @if ($isQrItem)
                                        <!-- Tombol Pindai QR Langsung di Web (Tanpa HP) -->
                                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                            <button type="button"
                                                    @click="bukaScannerQr()"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#1d68d8] text-xs font-bold border border-blue-200 transition shadow-2xs cursor-pointer active:scale-95">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M2 2h8v8H2V2zm2 2v4h4V4H4zm10-2h8v8h-8V2zm2 2v4h4V4h-4zM2 14h8v8H2v-8zm2 2v4h4v-4H4zm14-2h4v2h-4v-2zm-4 0h2v4h-2v-4zm2 4h4v2h-4v-2zm2 2h2v2h-2v-2zm-4-2h2v4h-2v-4zm0 2H12v2h2v-2zm6-6h2v2h-2v-2zM5 5h2v2H5V5zm12 0h2v2h-2V5zM5 17h2v2H5v-2z"/>
                                                </svg>
                                                <span>Pindai QR Akta Kematian (Web Scan)</span>
                                            </button>

                                            <template x-if="qrVerified">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-300">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <span>TTE Valid: 3578-KM-2025-00891</span>
                                                </span>
                                            </template>
                                        </div>
                                    @endif

                                    <!-- Kolom Keterangan Perbaikan (muncul otomatis jika dipilih Tidak) -->
                                    <template x-if="answers.{{ $key }} === 'tidak'">
                                        <div class="mt-3 p-3.5 rounded-2xl bg-rose-50/80 border border-rose-200 space-y-1.5 shadow-2xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <label for="perbaikan_{{ $key }}" class="text-[11px] font-bold text-rose-800 uppercase tracking-wider flex items-center gap-1.5">
                                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                                    </svg>
                                                    <span>Keterangan Perbaikan (Poin {{ $item['full_code'] }})</span>
                                                </label>
                                                <span class="text-[10px] font-semibold text-rose-600">Wajib diisi untuk pemohon</span>
                                            </div>
                                            <textarea id="perbaikan_{{ $key }}"
                                                      name="perbaikan[{{ $key }}]"
                                                      x-model="revisionNotes.{{ $key }}"
                                                      rows="2"
                                                      required
                                                      placeholder="Jelaskan kekurangan/perbaikan pada Poin {{ $item['full_code'] }} untuk ditindaklanjuti pemohon..."
                                                      class="w-full text-xs rounded-xl border-rose-200 bg-white focus:border-rose-400 focus:ring-rose-200 p-2.5 leading-relaxed text-gray-800"></textarea>
                                            @error("perbaikan.{$key}")
                                                <p class="text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </template>
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap align-top">
                                    <input type="hidden" name="{{ $key }}" :value="answers.{{ $key }}">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <button type="button"
                                                @click="answers.{{ $key }} = (answers.{{ $key }} === 'iya' ? null : 'iya')"
                                                :class="answers.{{ $key }} === 'iya' ? 'bg-[#10b981] text-white border-[#10b981] shadow-xs font-bold' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50'"
                                                class="px-3.5 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer active:scale-95">
                                            Iya
                                        </button>
                                        <button type="button"
                                                @click="answers.{{ $key }} = (answers.{{ $key }} === 'tidak' ? null : 'tidak')"
                                                :class="answers.{{ $key }} === 'tidak' ? 'bg-rose-500 text-white border-rose-500 shadow-xs font-bold' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50'"
                                                class="px-3.5 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer active:scale-95">
                                            Tidak
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- ================= ACTION & KEPUTUSAN VERIFIKASI ================= -->
        <div class="p-6 sm:p-8 bg-slate-50/60 border-t border-gray-200/80">
            <div class="max-w-3xl mx-auto space-y-6">

                <!-- Ringkasan Status Pemeriksaan -->
                <template x-if="hasTidak">
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-2">
                        <div class="flex items-center gap-2 font-bold text-amber-900">
                            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                            <span x-text="'Ditemukan ' + tidakCount + ' poin bertanda Tidak — Permohonan akan dikembalikan ke pemohon untuk perbaikan.'"></span>
                        </div>
                        <ul class="space-y-1 pl-6 list-disc text-[11px] text-amber-900/90">
                            <template x-for="entry in tidakEntries" :key="entry.key">
                                <li>
                                    <span class="font-bold" x-text="'Poin ' + entry.code + ':'"></span>
                                    <span x-text="entry.note !== '' ? entry.note : '(keterangan perbaikan belum diisi)'"
                                          :class="entry.note === '' ? 'italic text-rose-600' : ''"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <template x-if="allIya">
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex items-center gap-2.5 font-semibold">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Seluruh 13 poin pemeriksaan berstatus <strong>Iya</strong>. Berkas siap dilanjutkan ke tahap berikutnya.</span>
                    </div>
                </template>

                <!-- Pilihan Keputusan -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Hasil Telaah Persyaratan
                        </label>
                        <span class="text-[11px] font-medium text-gray-400"
                              x-text="hasTidak ? 'Otomatis diarahkan ke perbaikan pemohon' : (allIya ? 'Seluruh poin lolos (Iya)' : 'Tentukan hasil setelah memeriksa semua poin')"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="flex items-start gap-3.5 p-4 rounded-2xl border transition text-xs font-semibold shadow-2xs"
                               :class="[
                                   hasTidak ? 'opacity-50 cursor-not-allowed bg-gray-50 border-gray-200 text-gray-400' : 'cursor-pointer',
                                   !hasTidak && statusKeputusan === 'disetujui' ? 'border-[#1d68d8] bg-blue-50/70 text-[#1d68d8] ring-2 ring-[#1d68d8]/20' : (!hasTidak ? 'border-gray-200 bg-white text-gray-700 hover:border-gray-300' : '')
                               ]">
                            <input type="radio"
                                   name="status"
                                   value="disetujui"
                                   x-model="statusKeputusan"
                                   :disabled="hasTidak"
                                   class="mt-0.5 text-[#1d68d8] focus:ring-[#1d68d8]">
                            <div>
                                <div class="font-bold text-gray-900">Setujui Persyaratan Dokumen</div>
                                <div class="text-[11px] text-gray-500 font-normal mt-0.5 leading-relaxed">
                                    Seluruh 13 poin berstatus Iya. Teruskan berkas ke tahap selanjutnya.
                                </div>
                            </div>
                        </label>

                        <label class="flex items-start gap-3.5 p-4 rounded-2xl border cursor-pointer transition text-xs font-semibold shadow-2xs"
                               :class="statusKeputusan === 'revisi' ? 'border-amber-500 bg-amber-50/70 text-amber-900 ring-2 ring-amber-500/20' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-300'">
                            <input type="radio"
                                   name="status"
                                   value="revisi"
                                   x-model="statusKeputusan"
                                   class="mt-0.5 text-amber-500 focus:ring-amber-500">
                            <div>
                                <div class="font-bold text-gray-900">Minta Perbaikan / Revisi ke Pemohon</div>
                                <div class="text-[11px] text-gray-500 font-normal mt-0.5 leading-relaxed">
                                    Kirim keterangan perbaikan ke pemohon agar dokumen atau data yang tidak sesuai segera dilengkapi.
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Catatan Verifikator -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                        Catatan Tambahan Verifikator <span class="font-normal text-gray-400 normal-case">(opsional)</span>
                    </label>
                    <textarea name="catatan" rows="3"
                              placeholder="Tuliskan catatan tambahan apabila diperlukan (keterangan perbaikan per poin otomatis ikut dikirim ke pemohon)..."
                              class="w-full text-xs rounded-2xl border-gray-200 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20 p-4 bg-white shadow-2xs leading-relaxed">{{ old('catatan') }}</textarea>
                </div>

                <!-- Tombol Aksi (Tengah / Centered) -->
                <div class="pt-4 border-t border-gray-200/70 space-y-2.5">
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
                        <a href="{{ $backRoute }}"
                           class="w-full sm:w-auto px-6 py-2.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-100 text-xs font-semibold text-gray-700 transition text-center cursor-pointer shadow-2xs active:scale-95">
                            Kembali ke Daftar
                        </a>

                        <button type="submit"
                                :disabled="statusKeputusan === 'disetujui' && !allIya"
                                :class="statusKeputusan === 'revisi' || hasTidak
                                    ? 'bg-amber-600 hover:bg-amber-700 active:bg-amber-800 text-white shadow-md shadow-amber-600/20 cursor-pointer active:scale-95'
                                    : (allIya
                                        ? 'bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white shadow-md shadow-emerald-600/20 cursor-pointer active:scale-95'
                                        : 'bg-[#0c2a55] text-white opacity-55 cursor-not-allowed shadow-2xs')"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-2.5 rounded-xl text-xs font-bold transition">
                            <template x-if="statusKeputusan === 'revisi' || hasTidak">
                                <svg class="w-4 h-4 text-amber-100" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                </svg>
                            </template>
                            <template x-if="!(statusKeputusan === 'revisi' || hasTidak)">
                                <svg class="w-4 h-4" :class="allIya ? 'text-emerald-100' : 'text-emerald-400'" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                            </template>
                            <span data-next-label="{{ $nextStageButtonLabel }}"
                                  x-text="(statusKeputusan === 'revisi' || hasTidak)
                                      ? 'Kirim Permintaan Perbaikan ke Pemohon'
                                      : (allIya ? $el.dataset.nextLabel : 'Lengkapi 13 Poin (Iya) untuk Lanjut')"></span>
                        </button>
                    </div>

                    <p x-show="!hasTidak && !allIya && statusKeputusan === 'disetujui'"
                       class="text-[11px] text-center text-gray-500">
                        Centang <strong>Iya</strong> pada seluruh 13 poin di atas untuk melanjutkan, atau pilih <strong>Tidak</strong> pada poin yang perlu diperbaiki pemohon.
                    </p>
                </div>

            </div>
        </div>
        </div>

    </form>
</div>
