<?php

namespace App\Http\Controllers\Bendahara;

use App\Http\Controllers\Controller;
use App\Mail\PnbpPaymentReminderMail;
use App\Models\Permohonan;
use App\Models\Voucher;
use App\Notifications\PemohonInboxNotification;
use App\Services\AuditLogger;
use App\Services\WorkingDaySlaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BendaharaPnbpController extends Controller
{
    /**
     * Hitung permohonan yang perlu diverifikasi pembayaran PNBP-nya.
     */
    public static function getPerluVerifikasiCount(): int
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        return Permohonan::whereHas('voucher', function ($q) {
            $q->where('status_pembayaran', '!=', 'lunas');
        })->count();
    }

    /**
     * Alias method for badge count in sidebar.
     */
    public static function getPendingCount(): int
    {
        return self::getPerluVerifikasiCount();
    }

    /**
     * Tampilkan halaman utama Verifikasi PNBP.
     */
    public function index(Request $request): View
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        $requestedStatus = (string) $request->query('status', 'all');
        $statusFilter = in_array($requestedStatus, ['all', 'sudah_bayar', 'belum_bayar', 'kadaluarsa'], true)
            ? $requestedStatus
            : 'all';
        $search = trim((string) $request->query('q', ''));

        $query = Permohonan::with(['user', 'pewasiat', 'voucher'])
            ->whereHas('voucher')
            ->latest();

        $permohonans = $query->get();

        $pnbpList = $permohonans->map(function (Permohonan $item) {
            $voucher = $item->voucher;
            $rawStatus = $voucher?->status_pembayaran ?? 'belum_bayar';
            $isAutoOverdue = (bool) ($voucher?->auto_verified_overdue ?? false);
            $statusPnbp = $rawStatus === 'lunas' ? 'sudah_bayar' : $rawStatus;

            $created = $item->created_at ?? now();
            $sla = WorkingDaySlaService::computeBendaharaSla($item);
            $hariBerjalan = $sla['sla_hari_berjalan'];
            $sisaHari = $isAutoOverdue || $statusPnbp === 'sudah_bayar' ? 0 : $sla['sla_hari_tersisa'];
            $isExpired = $isAutoOverdue || ($statusPnbp !== 'sudah_bayar' && $sla['is_overdue']);
            $reminderCount = (int) ($voucher?->reminder_count ?? 0);

            $slaStatus = 'normal';
            if ($isExpired) {
                $slaStatus = 'expired';
            } elseif ($statusPnbp !== 'sudah_bayar' && $hariBerjalan >= 10) {
                $slaStatus = 'warning';
            }

            return [
                'id' => $item->id,
                'nomor_layanan' => $item->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                'jenis_layanan' => $item->jenis_layanan_label,
                'nama_pemohon' => $item->user?->name ?? 'Pemohon',
                'nama_pewasiat' => $item->pewasiat?->nama_lengkap ?? 'Pewasiat',
                'tanggal_masuk' => $created->translatedFormat('d M Y'),
                'tanggal_masuk_iso' => $created->format('Y-m-d'),
                'batas_tenggat' => $sla['batas_sla'],
                'status_pnbp' => $statusPnbp,
                'auto_verified_overdue' => $isAutoOverdue,
                'nominal_tagihan' => Voucher::resolveNominal($voucher),
                'nomor_voucher' => $voucher?->nomor_voucher ?? '-',
                'ntpn' => $voucher?->ntpn,
                'tanggal_bayar_iso' => $voucher?->tanggal_bayar ? Carbon::parse($voucher->tanggal_bayar)->format('Y-m-d') : null,
                'file_voucher_url' => $voucher?->file_voucher ? route('secure.voucher.show', $voucher->id) : null,
                'catatan' => $voucher?->catatan,
                'sla_hari_berjalan' => $hariBerjalan,
                'sla_hari_sisa' => $sisaHari,
                'sla_status' => $slaStatus,
                'is_expired' => $isExpired,
                'reminder_count' => $reminderCount,
                'reminder_sent_at' => $voucher?->reminder_sent_at ? $voucher->reminder_sent_at->translatedFormat('d M Y, H.i').' WIB' : null,
                'keterangan_sla' => $isExpired
                    ? 'Tenggat 14 hari kalender terlampaui — otomatis dianggap bayar & diteruskan ke KASI; kebobolan data menjadi tanggung jawab Bendahara.'
                    : ($statusPnbp === 'sudah_bayar'
                        ? 'Telah diverifikasi lunas.'
                        : ($reminderCount > 0 ? "Reminder terkirim ({$reminderCount}x) ke pemohon." : 'Perlu reminder pembayaran ke pemohon.')),
            ];
        })->all();

        $filteredList = collect($pnbpList)->filter(function ($item) use ($statusFilter, $search) {
            if ($statusFilter === 'sudah_bayar' && (($item['status_pnbp'] ?? '') !== 'sudah_bayar' || ($item['is_expired'] ?? false))) {
                return false;
            }
            if ($statusFilter === 'belum_bayar' && (($item['status_pnbp'] ?? '') !== 'belum_bayar' || ($item['is_expired'] ?? false))) {
                return false;
            }
            if ($statusFilter === 'kadaluarsa' && ! ($item['is_expired'] ?? false)) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(
                    ($item['nomor_layanan'] ?? '').' '.
                    ($item['jenis_layanan'] ?? '').' '.
                    ($item['nama_pemohon'] ?? '').' '.
                    ($item['nama_pewasiat'] ?? '').' '.
                    ($item['nomor_voucher'] ?? '')
                );

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values()->all();

        $stats = [
            'total_semua' => count($pnbpList),
            'total_verifikasi' => count($pnbpList),
            'sudah_bayar' => collect($pnbpList)->where('status_pnbp', 'sudah_bayar')->where('is_expired', false)->count(),
            'total_terverifikasi' => collect($pnbpList)->where('status_pnbp', 'sudah_bayar')->count(),
            'belum_bayar' => collect($pnbpList)->where('status_pnbp', 'belum_bayar')->where('is_expired', false)->count(),
            'kadaluarsa' => collect($pnbpList)->where('is_expired', true)->count(),
            'total_nominal_sudah_bayar' => collect($pnbpList)->where('status_pnbp', 'sudah_bayar')->sum('nominal_tagihan'),
        ];

        return view('bendahara.verifikasi', [
            'pnbpList' => $filteredList,
            'stats' => $stats,
            'statusFilter' => $statusFilter,
            'currentFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    /**
     * Resolve Permohonan by numeric ID or legacy 'db_' prefixed ID.
     */
    private function findPermohonanByRawId(string|int $id, array $with = ['voucher']): Permohonan
    {
        $cleanId = (int) str_replace('db_', '', (string) $id);

        return Permohonan::with($with)->findOrFail($cleanId);
    }

    /**
     * Store uploaded AHU billing screenshot/document and delete previous file if replaced.
     */
    private function storeVoucherFile(Request $request, Permohonan $permohonan, ?Voucher $voucher = null): ?string
    {
        if (! $request->hasFile('file_voucher')) {
            return null;
        }

        if (! empty($voucher?->file_voucher)) {
            Storage::disk('local')->delete($voucher->file_voucher);
        }

        return $request->file('file_voucher')->store("vouchers/{$permohonan->id}", 'local');
    }

    /**
     * Proses tindak lanjut verifikasi PNBP (belum bayar -> reminder pemohon, sudah bayar -> teruskan ke KASI).
     */
    public function tindakLanjut(Request $request, string|int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status_pembayaran' => ['nullable', 'string', 'in:belum_bayar,sudah_bayar'],
            'ntpn' => ['nullable', 'string', 'min:8', 'max:50'],
            'nominal' => ['nullable', 'numeric', 'min:1000'],
            'tanggal_bayar' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'file_voucher' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        if (($validated['status_pembayaran'] ?? 'sudah_bayar') === 'belum_bayar') {
            return $this->sendReminder($request, $id);
        }

        $permohonan = $this->findPermohonanByRawId($id, ['voucher']);
        $voucher = $permohonan->voucher;

        $filePath = $this->storeVoucherFile($request, $permohonan, $voucher);

        if (! $voucher) {
            $voucher = new Voucher([
                'permohonan_id' => $permohonan->id,
                'nomor_voucher' => 'VCH-'.date('Ymd').'-'.str_pad((string) $permohonan->id, 4, '0', STR_PAD_LEFT),
            ]);
        }

        if (! empty($validated['ntpn'])) {
            $voucher->ntpn = strtoupper(trim($validated['ntpn']));
        }
        $voucher->nominal = (int) ($validated['nominal'] ?? ($voucher->nominal ?: Voucher::DEFAULT_TARIF_PNBP));
        $voucher->tanggal_bayar = $validated['tanggal_bayar'] ?? $voucher->tanggal_bayar ?? now()->toDateString();
        $voucher->verified_at = $voucher->verified_at ?? now();
        $voucher->status_pembayaran = 'lunas';
        if ($filePath) {
            $voucher->file_voucher = $filePath;
        }
        if (array_key_exists('catatan', $validated) && $validated['catatan'] !== null) {
            $voucher->catatan = $validated['catatan'];
        }
        $voucher->save();

        if (in_array($permohonan->status, ['draft', 'menunggu_voucher'], true)) {
            $permohonan->update(['status' => 'menunggu_verifikasi']);
        }

        $user = auth()->user();
        $ntpnText = $voucher->ntpn ? " dengan NTPN {$voucher->ntpn}" : '';
        AuditLogger::log(
            action: 'verifikasi_pnbp',
            permohonan: $permohonan,
            description: "Bendahara {$user->name} memverifikasi pembayaran PNBP untuk permohonan {$permohonan->nomor_permohonan}{$ntpnText} dan melanjutkan layanan ke KASI.",
            resource: $voucher,
            details: [
                'ntpn' => $voucher->ntpn,
                'nominal' => $voucher->nominal,
                'has_file_voucher' => ! empty($voucher->file_voucher),
            ]
        );

        return redirect()->route('bendahara.verifikasi.index')
            ->with('success', "Verifikasi PNBP layanan {$permohonan->nomor_permohonan} berhasil dan layanan dilanjutkan ke KASI!".($voucher->ntpn ? " NTPN: {$voucher->ntpn}." : ''));
    }

    /**
     * Kirim reminder pembayaran PNBP ke email & akun pemohon (opsional melampirkan SS cek AHU belum bayar).
     */
    public function sendReminder(Request $request, string|int $id): RedirectResponse
    {
        $request->validate([
            'file_voucher' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $permohonan = $this->findPermohonanByRawId($id, ['user', 'pewasiat', 'voucher']);
        $voucher = $permohonan->voucher;

        if ($voucher?->isLunas()) {
            return redirect()->route('bendahara.verifikasi.index')
                ->with('error', "Permohonan {$permohonan->nomor_permohonan} sudah berstatus lunas.");
        }

        $filePath = $this->storeVoucherFile($request, $permohonan, $voucher);

        if (! $voucher) {
            $voucher = Voucher::create([
                'permohonan_id' => $permohonan->id,
                'nomor_voucher' => 'VCH-'.date('Ymd').'-'.str_pad((string) $permohonan->id, 4, '0', STR_PAD_LEFT),
                'nominal' => Voucher::DEFAULT_TARIF_PNBP,
                'status_pembayaran' => 'belum_bayar',
                'file_voucher' => $filePath,
            ]);
        }

        $nominalTagihan = Voucher::resolveNominal($voucher);
        $nomorLayanan = $permohonan->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $permohonan->id, 5, '0', STR_PAD_LEFT));
        $namaPemohon = $permohonan->user?->name ?? 'Pemohon';
        $namaPewasiat = $permohonan->pewasiat?->nama_lengkap ?? '-';

        if (! empty($permohonan->user?->email)) {
            try {
                Mail::to($permohonan->user->email)->send(new PnbpPaymentReminderMail(
                    nomorLayanan: $nomorLayanan,
                    nomorVoucher: $voucher->nomor_voucher ?: '-',
                    namaPemohon: $namaPemohon,
                    namaPewasiat: $namaPewasiat,
                    nominalTagihan: $nominalTagihan,
                ));
            } catch (\Throwable $e) {
                Log::warning("Gagal mengirim email reminder PNBP untuk {$nomorLayanan}: {$e->getMessage()}");
            }
        }

        $voucherUpdate = [
            'nominal' => $nominalTagihan,
            'status_pembayaran' => 'belum_bayar',
            'reminder_sent_at' => now(),
            'reminder_count' => (int) ($voucher->reminder_count ?? 0) + 1,
        ];

        if ($filePath) {
            $voucherUpdate['file_voucher'] = $filePath;
        }
        if ($request->filled('catatan')) {
            $voucherUpdate['catatan'] = (string) $request->input('catatan');
        }

        $voucher->forceFill($voucherUpdate)->save();

        $bendahara = $request->user();
        if ($permohonan->user) {
            $permohonan->user->notify(PemohonInboxNotification::pnbpReminder(
                permohonan: $permohonan,
                voucher: $voucher,
                senderName: $bendahara?->name ?? 'Bendahara Penerimaan BHP',
            ));
        }

        AuditLogger::log(
            action: 'kirim_reminder_pnbp',
            permohonan: $permohonan,
            description: "Bendahara {$bendahara->name} mengirim reminder pembayaran PNBP ke pemohon {$namaPemohon} untuk permohonan {$nomorLayanan}.",
            resource: $voucher,
            details: [
                'reminder_count' => $voucher->reminder_count,
                'recipient_email' => $permohonan->user?->email,
                'nominal' => $nominalTagihan,
                'has_file_voucher' => ! empty($voucher->file_voucher),
            ]
        );

        $emailTarget = $permohonan->user?->email ? " ({$permohonan->user->email})" : '';

        return redirect()->route('bendahara.verifikasi.index')
            ->with('success', "Reminder pembayaran PNBP berhasil dikirim ke {$namaPemohon}{$emailTarget} dan ditampilkan di akun pemohon.");
    }

    /**
     * Tampilkan halaman Riwayat / History Verifikasi PNBP.
     */
    public function history(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $filteredHistory = $this->filteredPaidHistory($search, $dateFrom, $dateTo);

        $totalTransaksi = count($filteredHistory);
        $withVoucherFile = collect($filteredHistory)->filter(fn (array $item): bool => ! empty($item['file_voucher_url']))->count();

        $stats = [
            'total_transaksi' => $totalTransaksi,
            'total_nominal' => collect($filteredHistory)->sum('nominal'),
            'kelengkapan_bukti_persen' => $totalTransaksi > 0 ? (int) round(($withVoucherFile / $totalTransaksi) * 100) : 0,
        ];

        return view('bendahara.history', [
            'historyList' => $filteredHistory,
            'stats' => $stats,
            'totalNominal' => $stats['total_nominal'],
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    /**
     * Ekspor riwayat verifikasi PNBP ke CSV format (mengikuti filter aktif).
     */
    public function export(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $filteredHistory = $this->filteredPaidHistory($search, $dateFrom, $dateTo);

        $fileName = 'Riwayat-PNBP-'.date('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filteredHistory) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter UTF-8 dengan benar
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No', 'Nomor Layanan', 'Nomor Voucher', 'Jenis Layanan', 'Pemohon', 'Pewasiat', 'NTPN', 'Nominal (Rp)', 'Tanggal Bayar', 'Status']);

            $no = 1;
            foreach ($filteredHistory as $item) {
                fputcsv($handle, [
                    $no++,
                    $this->sanitizeCsvCell((string) ($item['nomor_layanan'] ?? '-')),
                    $this->sanitizeCsvCell((string) ($item['nomor_voucher'] ?? '-')),
                    $this->sanitizeCsvCell((string) ($item['jenis_layanan'] ?? '-')),
                    $this->sanitizeCsvCell((string) ($item['nama_pemohon'] ?? 'Pemohon')),
                    $this->sanitizeCsvCell((string) ($item['nama_pewasiat'] ?? 'Pewasiat')),
                    $this->sanitizeCsvCell((string) ($item['ntpn'] ?? '-')),
                    (int) ($item['nominal'] ?? 0),
                    $item['tanggal_bayar_iso'] ?? '-',
                    $this->sanitizeCsvCell((string) ($item['status'] ?? 'Lunas')),
                ]);
            }
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Build and filter the paid PNBP history dataset shared by history view and CSV export.
     *
     * @return list<array<string, mixed>>
     */
    private function filteredPaidHistory(string $search, mixed $dateFrom, mixed $dateTo): array
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        $permohonans = Permohonan::with(['user', 'pewasiat', 'voucher'])
            ->whereHas('voucher', fn ($q) => $q->where('status_pembayaran', 'lunas'))
            ->latest()
            ->get();

        $historyList = $permohonans->map(function (Permohonan $item): array {
            $voucher = $item->voucher;
            $tanggalBayarIso = $voucher?->tanggal_bayar ? Carbon::parse($voucher->tanggal_bayar)->format('Y-m-d') : null;
            $isAutoOverdue = (bool) ($voucher?->auto_verified_overdue ?? false);
            $verifiedAt = $voucher?->verified_at ?? $voucher?->updated_at;

            return [
                'id' => $item->id,
                'nomor_layanan' => $item->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                'nomor_voucher' => $voucher?->nomor_voucher ?? '-',
                'jenis_layanan' => $item->jenis_layanan_label,
                'nama_pemohon' => $item->user?->name ?? 'Pemohon',
                'nama_pewasiat' => $item->pewasiat?->nama_lengkap ?? 'Pewasiat',
                'tanggal_masuk' => $item->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
                'ntpn' => $voucher?->ntpn ?? '-',
                'nominal' => Voucher::resolveNominal($voucher),
                'tanggal_bayar' => $voucher?->tanggal_bayar ? Carbon::parse($voucher->tanggal_bayar)->translatedFormat('d M Y') : '-',
                'tanggal_bayar_iso' => $tanggalBayarIso,
                'tanggal_verifikasi' => $verifiedAt ? $verifiedAt->translatedFormat('d M Y, H.i').' WIB' : '-',
                'file_voucher_url' => $voucher?->file_voucher ? route('secure.voucher.show', $voucher->id) : null,
                'file_voucher_nama' => $voucher?->file_voucher ? basename($voucher->file_voucher) : null,
                'diverifikasi_oleh' => $isAutoOverdue ? 'Otomatis Sistem (Tanggung Jawab Bendahara)' : 'Bendahara Penerimaan BHP',
                'auto_verified_overdue' => $isAutoOverdue,
                'status' => $isAutoOverdue ? 'Dianggap Bayar (Lewat 14 Hari)' : 'Lunas',
            ];
        })->all();

        $dateFromStr = is_string($dateFrom) ? trim($dateFrom) : '';
        $dateToStr = is_string($dateTo) ? trim($dateTo) : '';

        return collect($historyList)->filter(function (array $item) use ($search, $dateFromStr, $dateToStr): bool {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(
                    ($item['nomor_layanan'] ?? '').' '.
                    ($item['nomor_voucher'] ?? '').' '.
                    ($item['jenis_layanan'] ?? '').' '.
                    ($item['nama_pemohon'] ?? '').' '.
                    ($item['nama_pewasiat'] ?? '').' '.
                    ($item['ntpn'] ?? '')
                );

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            if ($dateFromStr !== '' && (empty($item['tanggal_bayar_iso']) || $item['tanggal_bayar_iso'] < $dateFromStr)) {
                return false;
            }

            if ($dateToStr !== '' && (empty($item['tanggal_bayar_iso']) || $item['tanggal_bayar_iso'] > $dateToStr)) {
                return false;
            }

            return true;
        })->values()->all();
    }

    /**
     * Neutralize spreadsheet formula injection characters in exported CSV cells.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value === '' || $value === '-') {
            return $value;
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
