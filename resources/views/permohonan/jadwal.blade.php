<x-portal-layout>
    <x-slot name="title">
        Pilih Jadwal Pembukaan Wasiat - {{ $permohonan->nomor_permohonan }}
    </x-slot>

    @php
        $initialMonthDate = $currentSelectedDate
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $currentSelectedDate)
            : $earliestDate;
    @endphp

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6"
         x-data="{
             canEdit: @js($canEdit),
             viewYear: {{ (int) $initialMonthDate->format('Y') }},
             viewMonth: {{ (int) $initialMonthDate->format('n') - 1 }},
             verifiedIso: @js($verifiedAt->format('Y-m-d')),
             earliestIso: @js($earliestDate->format('Y-m-d')),
             latestIso: @js($latestDate->format('Y-m-d')),
             slaIso: @js($slaDeadline->format('Y-m-d')),
             bookedDates: @js($bookedDates),
             selectedDate: @js(old('tanggal_jadwal', $currentSelectedDate ?? '')),
             selectedTime: @js(old('waktu_jadwal', $currentSelectedTime)),
             monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
             dayNames: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
             pad(n) {
                 return String(n).padStart(2, '0');
             },
             toIso(year, month, day) {
                 return year + '-' + this.pad(month + 1) + '-' + this.pad(day);
             },
             get monthLabel() {
                 return this.monthNames[this.viewMonth] + ' ' + this.viewYear;
             },
             get bookedCountInMonth() {
                 const prefix = this.viewYear + '-' + this.pad(this.viewMonth + 1) + '-';
                 return Object.keys(this.bookedDates).filter(d => d.startsWith(prefix)).length;
             },
             get calendarCells() {
                 const firstDayOfWeek = new Date(this.viewYear, this.viewMonth, 1).getDay();
                 const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
                 const cells = [];

                 for (let i = 0; i < firstDayOfWeek; i++) {
                     cells.push({ empty: true, key: 'empty-' + i });
                 }

                 for (let day = 1; day <= daysInMonth; day++) {
                     const iso = this.toIso(this.viewYear, this.viewMonth, day);
                     const isBooked = Boolean(this.bookedDates[iso]);
                     const isVerifiedDay = iso === this.verifiedIso;
                     const isBeforeEarliest = iso < this.earliestIso;
                     const isAfterLatest = iso > this.latestIso;
                     const isSla = iso === this.slaIso;
                     const isSelectable = this.canEdit && !isBooked && !isBeforeEarliest && !isAfterLatest;

                     let status = 'available';
                     let badge = 'Kosong';
                     let tooltip = 'Tersedia — klik untuk memilih tanggal ini';

                     if (isBooked) {
                         status = 'booked';
                         badge = 'Terbook';
                         tooltip = 'Tanggal ini sudah dibooking pemohon lain';
                     } else if (isVerifiedDay) {
                         status = 'buffer';
                         badge = 'Verifikasi';
                         tooltip = 'Tanggal verifikasi Kurator Muda (pemilihan dibuka mulai besok / H+1)';
                     } else if (isBeforeEarliest || isAfterLatest) {
                         status = 'disabled';
                         badge = '';
                         tooltip = 'Di luar rentang pemilihan jadwal';
                     }

                     cells.push({
                         empty: false,
                         key: iso,
                         day,
                         iso,
                         status,
                         badge,
                         tooltip,
                         isSla,
                         isSelectable,
                     });
                 }

                 return cells;
             },
             get selectedDateLabel() {
                 if (!this.selectedDate) return 'Belum dipilih';
                 const parts = this.selectedDate.split('-').map(Number);
                 if (parts.length !== 3) return this.selectedDate;
                 const dt = new Date(parts[0], parts[1] - 1, parts[2]);
                 return this.dayNames[dt.getDay()] + ', ' + parts[2] + ' ' + this.monthNames[parts[1] - 1] + ' ' + parts[0];
             },
             prevMonth() {
                 if (this.viewMonth === 0) {
                     this.viewMonth = 11;
                     this.viewYear--;
                 } else {
                     this.viewMonth--;
                 }
             },
             nextMonth() {
                 if (this.viewMonth === 11) {
                     this.viewMonth = 0;
                     this.viewYear++;
                 } else {
                     this.viewMonth++;
                 }
             },
             selectDate(cell) {
                 if (!cell.isSelectable) return;
                 this.selectedDate = cell.iso;
             }
         }">

        <!-- Top Back & Title -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('permohonan.index') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-[#0066d6] transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali ke Histori Permohonan</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c2a55] tracking-tight">
                    Kalender Jadwal Pembukaan Wasiat
                </h1>
                <p class="text-xs sm:text-sm text-gray-500">
                    Pilih tanggal kosong yang tersedia pada kalender. Tanggal bertanda <span class="font-semibold text-rose-600">Terbook</span> sudah digunakan jadwal pembukaan lain.
                </p>
            </div>

            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-2xl bg-blue-50 border border-blue-200 text-xs font-bold text-[#0c2a55] self-start sm:self-center">
                <span class="font-mono">{{ $permohonan->nomor_permohonan }}</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs sm:text-sm text-rose-800 space-y-1">
                <div class="font-bold">Jadwal belum dapat disimpan:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Info Banner Aturan H+1 Kalender -->
        <div class="p-4 rounded-2xl bg-blue-50/80 border border-blue-200/80 text-xs text-blue-950 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-[#0066d6] text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                    </svg>
                </div>
                <div class="space-y-0.5">
                    <p class="font-bold text-[#0c2a55]">
                        Ketentuan Pemilihan Jadwal (Mulai Besok / H+1 Setelah Verifikasi Kurator Muda)
                    </p>
                    <p class="text-blue-900/85 leading-relaxed">
                        Berkas diverifikasi Kurator Muda pada <strong>{{ $verifiedAt->copy()->locale('id')->translatedFormat('l, d F Y') }}</strong>.
                        Pemilihan tanggal dibuka mulai <strong>{{ $earliestDate->copy()->locale('id')->translatedFormat('l, d F Y') }}</strong> (termasuk hari Sabtu dan Minggu).
                    </p>
                </div>
            </div>
            @if (! $canEdit)
                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[11px] whitespace-nowrap self-start sm:self-center">
                    Jadwal Sudah Ditetapkan
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- KOLOM KIRI (8/12): KALENDER INTERAKTIF -->
            <div class="lg:col-span-8 bg-white rounded-3xl border border-gray-200/80 shadow-xs p-5 sm:p-6 space-y-5">
                <!-- Header Bulan & Navigasi -->
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg sm:text-xl font-extrabold text-[#0c2a55]" x-text="monthLabel"></h2>
                        <p class="text-[11px] text-gray-500 mt-0.5">
                            <span x-text="bookedCountInMonth"></span> tanggal sudah terbook pada bulan ini
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="prevMonth()"
                                class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 transition cursor-pointer"
                                title="Bulan Sebelumnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                            </svg>
                        </button>
                        <button type="button"
                                @click="nextMonth()"
                                class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 transition cursor-pointer"
                                title="Bulan Berikutnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Legenda Status Kalender -->
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] font-semibold text-gray-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-white border-2 border-emerald-400"></span>
                        <span>Kosong (Tersedia)</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-rose-100 border border-rose-400"></span>
                        <span>Sudah Terbook</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-[#0c2a55]"></span>
                        <span>Pilihan Anda</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-amber-100 border border-amber-300"></span>
                        <span>Hari Verifikasi</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-slate-100 border border-slate-300"></span>
                        <span>Tidak Tersedia</span>
                    </span>
                </div>

                <!-- Nama Hari -->
                <div class="grid grid-cols-7 gap-2 text-center text-[11px] font-bold uppercase tracking-wider text-gray-400">
                    <div class="py-1 text-rose-400">Min</div>
                    <div class="py-1">Sen</div>
                    <div class="py-1">Sel</div>
                    <div class="py-1">Rab</div>
                    <div class="py-1">Kam</div>
                    <div class="py-1">Jum</div>
                    <div class="py-1 text-rose-400">Sab</div>
                </div>

                <!-- Grid Tanggal Kalender -->
                <div class="grid grid-cols-7 gap-2">
                    <template x-for="cell in calendarCells" :key="cell.key">
                        <div>
                            <template x-if="cell.empty">
                                <div class="h-16 sm:h-20 rounded-2xl bg-transparent"></div>
                            </template>

                            <template x-if="!cell.empty">
                                <button type="button"
                                        @click="selectDate(cell)"
                                        :disabled="!cell.isSelectable"
                                        :title="cell.tooltip"
                                        class="w-full h-16 sm:h-20 rounded-2xl border p-2 flex flex-col items-start justify-between text-left transition relative"
                                        :class="{
                                            'bg-[#0c2a55] border-[#0c2a55] text-white shadow-md ring-2 ring-[#0066d6]/30 cursor-pointer': selectedDate === cell.iso,
                                            'bg-white border-emerald-200 hover:border-[#0066d6] hover:bg-blue-50/60 text-gray-900 cursor-pointer': selectedDate !== cell.iso && cell.isSelectable,
                                            'bg-rose-50 border-rose-200 text-rose-700 cursor-not-allowed': selectedDate !== cell.iso && cell.status === 'booked',
                                            'bg-amber-50/70 border-amber-200/80 text-amber-800 cursor-not-allowed': selectedDate !== cell.iso && cell.status === 'buffer',
                                            'bg-slate-50 border-slate-100 text-slate-400 cursor-not-allowed': selectedDate !== cell.iso && (cell.status === 'weekend' || cell.status === 'disabled'),
                                            'bg-gray-50 border-gray-200 text-gray-500 cursor-not-allowed': selectedDate !== cell.iso && !cell.isSelectable && cell.status === 'available'
                                        }">
                                    <div class="w-full flex items-center justify-between">
                                        <span class="text-sm font-extrabold leading-none" x-text="cell.day"></span>
                                        <template x-if="cell.isSla">
                                            <span class="w-2 h-2 rounded-full bg-amber-500" title="Batas Standar Waktu Layanan 14 Hari Kalender"></span>
                                        </template>
                                    </div>

                                    <div class="w-full">
                                        <template x-if="selectedDate === cell.iso">
                                            <span class="inline-block px-1.5 py-0.5 rounded-md bg-white/20 text-white text-[10px] font-bold">
                                                Dipilih
                                            </span>
                                        </template>
                                        <template x-if="selectedDate !== cell.iso && cell.status === 'booked'">
                                            <span class="inline-block px-1.5 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-bold">
                                                Terbook
                                            </span>
                                        </template>
                                        <template x-if="selectedDate !== cell.iso && cell.status === 'available' && cell.isSelectable">
                                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span class="hidden sm:inline">Kosong</span>
                                            </span>
                                        </template>
                                        <template x-if="selectedDate !== cell.iso && cell.status === 'buffer'">
                                            <span class="inline-block text-[10px] font-semibold text-amber-700 truncate max-w-full" x-text="cell.badge"></span>
                                        </template>
                                        <template x-if="selectedDate !== cell.iso && cell.status === 'weekend'">
                                            <span class="inline-block text-[10px] font-medium text-slate-400">Libur</span>
                                        </template>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- KOLOM KANAN (4/12): RINGKASAN & KONFIRMASI JADWAL -->
            <div class="lg:col-span-4 bg-white rounded-3xl border border-gray-200/80 shadow-xs p-5 sm:p-6 space-y-5">
                <div class="pb-3 border-b border-gray-100">
                    <h2 class="text-base font-bold text-[#0c2a55]">Ringkasan Pilihan Jadwal</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Jadwal yang dipilih akan langsung tampil di dashboard penjadwalan Kurator Muda &amp; Kurator Madya.
                    </p>
                </div>

                <!-- Detail Permohonan -->
                <div class="space-y-2.5 text-xs bg-slate-50/80 rounded-2xl p-4 border border-slate-200/70">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">Nama Pewasiat</span>
                        <span class="font-bold text-gray-900 mt-0.5 block">{{ $permohonan->pewasiat?->nama_lengkap ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">Lokasi Sidang</span>
                        <span class="font-semibold text-gray-700 mt-0.5 block">{{ $permohonan->tempat_pembukaan ?: \App\Services\JadwalPembukaanService::DEFAULT_LOCATION }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('permohonan.jadwal.store', $permohonan->id) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="tanggal_jadwal" :value="selectedDate">

                    <!-- Tanggal Terpilih -->
                    <div class="p-3.5 rounded-2xl border"
                         :class="selectedDate ? 'bg-blue-50/70 border-blue-200' : 'bg-gray-50 border-gray-200'">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 block">Tanggal Pembukaan Dipilih</span>
                        <span class="text-sm font-extrabold mt-1 block"
                              :class="selectedDate ? 'text-[#0c2a55]' : 'text-gray-400'"
                              x-text="selectedDateLabel"></span>
                    </div>

                    <!-- Pilih Jam Pelaksanaan -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-700">
                            Pilih Jam Pelaksanaan (WIB)
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($timeSlots as $slot)
                                <label class="cursor-pointer">
                                    <input type="radio"
                                           name="waktu_jadwal"
                                           value="{{ $slot }}"
                                           x-model="selectedTime"
                                           @disabled(! $canEdit)
                                           class="sr-only">
                                    <span class="block text-center py-2 px-2 rounded-xl border text-xs font-bold transition"
                                          :class="selectedTime === '{{ $slot }}'
                                              ? 'bg-[#0c2a55] border-[#0c2a55] text-white shadow-xs'
                                              : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50'">
                                        {{ str_replace(':', '.', $slot) }} WIB
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if ($canEdit)
                        <button type="submit"
                                :disabled="!selectedDate"
                                :class="selectedDate
                                    ? 'bg-[#0066d6] hover:bg-[#0055b8] text-white shadow-md cursor-pointer active:scale-[0.99]'
                                    : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                                class="w-full py-3 px-4 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            <span>{{ $currentSelectedDate ? 'Perbarui Jadwal Pembukaan' : 'Simpan & Ajukan Jadwal' }}</span>
                        </button>
                    @else
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-medium">
                            Jadwal telah ditetapkan oleh BHP Surabaya dan tidak dapat diubah lagi.
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</x-portal-layout>
