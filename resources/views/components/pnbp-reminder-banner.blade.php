@props([
    'reminders',
    'showActionLink' => true,
])

@if ($reminders->isNotEmpty())
    <div class="mb-6 p-4 sm:p-5 bg-gradient-to-r from-amber-50 to-orange-50/80 border border-amber-300/90 rounded-2xl flex flex-col sm:flex-row sm:items-start gap-3.5 shadow-xs">
        <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
            </svg>
        </div>
        <div class="flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-bold text-amber-950">
                    Reminder Pembayaran PNBP dari Bendahara BHP
                </h3>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-200/80 text-amber-950 uppercase tracking-wider">
                    {{ $reminders->count() }} Tagihan Belum Verifikasi
                </span>
            </div>
            <p class="text-xs text-amber-900/90 leading-relaxed">
                Bendahara Penerimaan mengingatkan agar Anda segera menyelesaikan pembayaran PNBP dan mengunggah foto bukti bayar untuk permohonan berikut:
            </p>
            <ul class="space-y-1.5 text-xs text-amber-950">
                @foreach ($reminders as $reminderItem)
                    <li class="flex flex-wrap items-center gap-x-2 gap-y-0.5 bg-white/80 border border-amber-200/80 rounded-lg px-3 py-1.5">
                        <span class="font-mono font-bold text-[#0c2a55]">{{ $reminderItem->nomor_permohonan }}</span>
                        <span class="text-amber-400">&bull;</span>
                        <span class="font-medium">{{ $reminderItem->pewasiat?->nama_lengkap ?? '-' }}</span>
                        <span class="text-amber-400">&bull;</span>
                        <span class="font-bold">Rp {{ number_format(\App\Models\Voucher::resolveNominal($reminderItem->voucher), 0, ',', '.') }}</span>
                        @if ($reminderItem->voucher?->nomor_voucher)
                            <span class="text-amber-400">&bull;</span>
                            <span class="font-mono text-[11px] text-blue-700">{{ $reminderItem->voucher->nomor_voucher }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
        @if ($showActionLink)
            <a href="{{ route('permohonan.index') }}"
               class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs rounded-xl transition shadow-xs">
                Upload Bukti Bayar
            </a>
        @endif
    </div>
@endif
