<x-portal-layout>
    <x-slot:title>
        Monitoring Layanan - Kasubbag PanduBHP
    </x-slot:title>

    <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
        <div class="border-b border-gray-200 pb-4">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#0c2a55] sm:text-3xl">Monitoring Layanan PanduBHP</h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm">Pantau ringkasan layanan dan aktivitas semua akun pegawai maupun pengguna.</p>
        </div>

        @if (session('status'))
            <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                <span aria-hidden="true" class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 font-black text-white">✓</span>
                <div><p class="font-bold">Notifikasi terkirim</p><p class="mt-0.5">{{ session('status') }}</p></div>
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                <span aria-hidden="true" class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-500 font-black text-white">!</span>
                <div><p class="font-bold">Notifikasi belum terkirim</p><p class="mt-0.5">{{ session('error') }}</p></div>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ([
                ['Semua Akun', $stats['total_users'], '#activity-logs', 'Lihat aktivitas akun'],
                ['Pegawai', $stats['total_staff'], '#activity-logs', 'Lihat aktivitas pegawai'],
                ['Total Permohonan', $stats['total_services'], '#service-requests', 'Lihat daftar permohonan'],
                ['Aktivitas Hari Ini', $stats['activity_today'], route('kasubbag.monitoring.index', ['date_from' => today()->toDateString(), 'date_to' => today()->toDateString()]).'#activity-logs', 'Lihat aktivitas hari ini'],
                ['Semua Catatan Aktivitas', $stats['total_activity'], route('kasubbag.monitoring.index').'#activity-logs', 'Lihat semua catatan aktivitas'],
            ] as [$label, $value, $href, $hint])
                <a href="{{ $href }}" aria-label="{{ $hint }}" class="group rounded-2xl border border-gray-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">{{ $label }}</p>
                    <p class="mt-2 text-2xl font-black text-[#0c2a55]">{{ number_format($value) }}</p>
                    <p class="mt-2 text-[11px] font-semibold text-blue-700 group-hover:text-blue-900">{{ $hint }} <span aria-hidden="true">→</span></p>
                </a>
            @endforeach
        </div>

        <section class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#0c2a55]">Ringkasan status layanan</h2>
                    <p class="mt-1 text-xs text-gray-500">Jumlah seluruh permohonan menurut status saat ini.</p>
                </div>
                <span class="text-xs font-semibold text-gray-500">{{ number_format($stats['total_services']) }} permohonan</span>
            </div>
            @if ($serviceStatuses->isEmpty())
                <p class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500">Belum ada permohonan di sistem.</p>
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($serviceStatuses as $serviceStatus)
                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                            <p class="break-words text-xs font-semibold text-gray-600">{{ ucfirst(str_replace('_', ' ', $serviceStatus->status ?: 'tanpa status')) }}</p>
                            <p class="mt-1 text-xl font-black text-[#0c2a55]">{{ number_format($serviceStatus->total) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section id="service-requests" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-4 py-4 sm:px-5">
                <h2 class="text-base font-bold text-[#0c2a55]">Permohonan dari semua akun</h2>
                <p class="mt-1 text-xs text-gray-500">Daftar baca saja untuk membantu memantau layanan yang sedang berjalan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-bold">Nomor &amp; layanan</th>
                            <th class="px-4 py-3 font-bold">Pemohon</th>
                            <th class="px-4 py-3 font-bold">Pewasiat</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Tanggal masuk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600">
                        @forelse ($serviceRequests as $serviceRequest)
                            <tr class="align-top hover:bg-blue-50/40">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-gray-800">{{ $serviceRequest->nomor_permohonan ?: 'Belum bernomor' }}</p>
                                    <p class="mt-1 text-[11px]">{{ $serviceRequest->jenis_layanan_label }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-gray-800">{{ $serviceRequest->user?->name ?? 'Akun tidak tersedia' }}</p>
                                    <p class="mt-1 text-[11px]">{{ $serviceRequest->user?->email ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3">{{ $serviceRequest->pewasiat?->nama_lengkap ?? '—' }}</td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full bg-blue-50 px-2 py-1 font-semibold text-blue-800">{{ $serviceRequest->status_label }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $serviceRequest->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada permohonan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($serviceRequests->hasPages())
                <div class="border-t border-gray-100 p-4">{{ $serviceRequests->links() }}</div>
            @endif
        </section>

        <section id="activity-logs" class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-4 py-4 sm:px-5">
                <h2 class="text-base font-bold text-[#0c2a55]">Log aktivitas lintas akun</h2>
                <p class="mt-1 text-xs leading-relaxed text-gray-500">Setiap aktivitas ditampilkan dengan keterangan yang mudah dibaca. Sistem menandai login gagal, akses yang ditolak, dan percobaan berulang yang dibatasi. Isi formulir dan kata sandi tidak disimpan dalam log.</p>
            </div>

            <form method="GET" action="{{ route('kasubbag.monitoring.index') }}" class="grid gap-3 border-b border-gray-100 bg-gray-50/70 p-4 sm:grid-cols-2 lg:grid-cols-5">
                <label class="text-xs font-semibold text-gray-600 sm:col-span-2 lg:col-span-2">
                    Cari nama, email, role, tindakan, atau IP
                    <input type="search" name="search" value="{{ $search }}" class="mt-1 w-full rounded-lg border-gray-200 text-sm" placeholder="Contoh: notaris atau approve">
                </label>
                <label class="text-xs font-semibold text-gray-600">
                    Jenis aktivitas
                    <select name="action" class="mt-1 w-full rounded-lg border-gray-200 text-sm">
                        <option value="all" @selected($action === 'all')>Semua aktivitas</option>
                        <option value="activity.view" @selected($action === 'activity.view')>Melihat halaman</option>
                        <option value="activity.action" @selected($action === 'activity.action')>Tindakan / kirim data</option>
                        <option value="business" @selected($action === 'business')>Catatan proses layanan</option>
                    </select>
                </label>
                <label class="text-xs font-semibold text-gray-600">
                    Dari tanggal
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="mt-1 w-full rounded-lg border-gray-200 text-sm">
                </label>
                <label class="text-xs font-semibold text-gray-600">
                    Sampai tanggal
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="mt-1 w-full rounded-lg border-gray-200 text-sm">
                </label>
                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit" class="rounded-lg bg-[#0c2a55] px-4 py-2 text-xs font-bold text-white hover:bg-[#103873]">Terapkan filter</button>
                    <a href="{{ route('kasubbag.monitoring.index') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-100">Reset</a>
                    <label class="ms-2 flex items-center gap-2 text-xs font-semibold text-rose-800">
                        <input type="checkbox" name="suspicious_only" value="1" @checked($suspiciousOnly) class="rounded border-rose-300 text-rose-700">
                        Hanya perlu ditinjau
                    </label>
                    <span class="ms-auto text-xs text-gray-500">{{ number_format($logs->total()) }} catatan</span>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-bold">Waktu</th>
                            <th class="px-4 py-3 font-bold">Akun</th>
                            <th class="px-4 py-3 font-bold">Aktivitas</th>
                            <th class="px-4 py-3 font-bold">Tindak lanjut</th>
                            <th class="px-4 py-3 font-bold">Alamat IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600">
                        @forelse ($logs as $log)
                            @php($account = $log->user ?? $log->targetUser)
                            <tr class="align-top hover:bg-blue-50/40">
                                <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-gray-800">{{ $account?->name ?? 'Akun tidak dikenali' }}</p>
                                    <p class="mt-0.5 text-[11px] text-gray-500">{{ $account?->email ?? '—' }}{{ $account ? ' · '.$account->status_akun_label : '' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2 py-1 text-[10px] font-bold {{ $log->suspicious_reason_label ? 'bg-rose-100 text-rose-800' : 'bg-sky-50 text-sky-700' }}">{{ $log->action_label }}</span>
                                    <p class="max-w-sm font-semibold leading-relaxed text-gray-800">{{ $log->activity_description }}</p>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-1 text-[10px] font-bold {{ $log->suspicious_reason_label ? 'bg-rose-100 text-rose-800' : 'bg-emerald-50 text-emerald-700' }}">
                                        {{ $log->suspicious_reason_label ? 'Perlu ditinjau: '.$log->suspicious_reason_label : 'Aktivitas tercatat' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($log->suspicious_reason_label && $log->alert_sent_at)
                                        <span class="inline-flex rounded-lg bg-emerald-50 px-2.5 py-2 text-[11px] font-bold text-emerald-800">Peringatan sudah dikirim</span>
                                        <p class="mt-1 text-[10px] text-gray-500">{{ $log->alert_sent_at->format('d/m/Y H:i') }}</p>
                                    @elseif ($log->suspicious_reason_label && $account)
                                        <details class="min-w-48">
                                        <summary class="cursor-pointer list-none rounded-lg bg-rose-700 px-3 py-2 text-center text-[11px] font-bold text-white transition hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">Kirim notifikasi</summary>
                                            <form method="POST" action="{{ route('kasubbag.monitoring.alert', $log) }}" class="mt-2 space-y-2 rounded-lg border border-rose-200 bg-rose-50 p-2">
                                                @csrf
                                            <p class="text-[10px] leading-relaxed text-rose-950">Pesan akan masuk ke kotak notifikasi akun <strong>{{ $account->name }}</strong>.</p>
                                            <label class="sr-only" for="alert-message-{{ $log->id }}">Catatan tambahan untuk {{ $account->name }}</label>
                                            <textarea id="alert-message-{{ $log->id }}" name="message" rows="3" maxlength="500" class="w-full rounded-md border-rose-200 text-[11px]" placeholder="Tulis pesan tindak lanjut (opsional)"></textarea>
                                            <button type="submit" class="w-full rounded-md bg-rose-800 px-2 py-2 text-[11px] font-bold text-white transition hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">Kirim ke kotak notifikasi</button>
                                            </form>
                                        </details>
                                    @elseif ($log->suspicious_reason_label)
                                        <span class="text-[11px] text-gray-500">Akun tujuan tidak dikenali, peringatan tidak dapat dikirim.</span>
                                    @else
                                        <span class="text-[11px] text-gray-400">Tidak perlu tindakan</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $log->ip_address ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada aktivitas yang cocok dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-gray-100 p-4">{{ $logs->links() }}</div>
            @endif
        </section>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-950">
            Catatan aktivitas rinci yang dibuat oleh fitur lama tetap tampil di sini. Catatan akses halaman dan tindakan formulir mulai terkumpul setelah pembaruan ini dipasang; aktivitas sebelum itu tidak dapat direkonstruksi bila belum pernah dicatat.
        </div>
    </div>
</x-portal-layout>
