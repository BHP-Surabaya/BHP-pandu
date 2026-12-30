<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Permohonan;
use App\Notifications\PemohonInboxNotification;
use App\Services\AuditLogger;
use App\Services\VerifikasiChecklistService;
use App\Services\WorkingDaySlaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetugasDashboardController extends Controller
{
    /**
     * Hitung jumlah permohonan yang perlu diverifikasi persyaratannya.
     */
    public static function getPerluVerifikasiCount(): int
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        return Permohonan::where('status', 'menunggu_verifikasi')
            ->where(function ($q) {
                $q->whereDoesntHave('voucher')
                    ->orWhereHas('voucher', fn ($vq) => $vq->whereIn('status_pembayaran', ['lunas', 'sudah_bayar']));
            })
            ->count();
    }

    /**
     * Tampilkan halaman utama Verifikasi Persyaratan.
     */
    public function index(Request $request): View
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        $search = trim((string) $request->input('search', ''));

        $query = Permohonan::with(['user', 'pewasiat', 'dokumens', 'voucher'])
            ->whereIn('status', ['menunggu_verifikasi', 'revisi'])
            ->where(function ($q) {
                $q->whereDoesntHave('voucher')
                    ->orWhereHas('voucher', fn ($vq) => $vq->whereIn('status_pembayaran', ['lunas', 'sudah_bayar']));
            })
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_permohonan', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('pewasiat', fn ($p) => $p->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $permohonans = $query->get();

        $verifikasiList = $permohonans->map(function (Permohonan $permohonan) {
            return $this->formatLayananData($permohonan);
        })->all();

        $stats = [
            'total_perlu_verifikasi' => self::getPerluVerifikasiCount(),
            'total_selesai' => Permohonan::whereNotIn('status', ['draft', 'menunggu_verifikasi', 'revisi'])->count(),
        ];

        return view('petugas.dashboard', compact('verifikasiList', 'stats', 'search'));
    }

    /**
     * Tampilkan halaman History Verifikasi.
     */
    public function history(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $query = Permohonan::with(['user', 'pewasiat', 'dokumens'])
            ->whereNotIn('status', ['draft', 'menunggu_verifikasi'])
            ->latest('updated_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_permohonan', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('pewasiat', fn ($p) => $p->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $permohonans = $query->get();

        $historyList = $permohonans->map(function (Permohonan $permohonan) {
            $statusHasil = match ($permohonan->status) {
                'revisi' => 'revisi',
                'ditolak' => 'ditolak',
                default => 'disetujui',
            };

            return [
                'id' => $permohonan->id,
                'nomor_layanan' => $permohonan->nomor_permohonan ?: ('WST-'.str_pad((string) $permohonan->id, 5, '0', STR_PAD_LEFT)),
                'jenis_layanan' => $permohonan->jenis_layanan_label,
                'nama_pemohon' => $permohonan->user?->name ?? 'Pemohon',
                'nama_pewasiat' => $permohonan->pewasiat?->nama_lengkap ?? 'Pewasiat',
                'tanggal_selesai' => $permohonan->tanggal_diverifikasi?->translatedFormat('d F Y') ?? $permohonan->updated_at?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
                'status_hasil' => $statusHasil,
                'status_label' => $permohonan->status_label,
                'petugas_verifikator' => $permohonan->diverifikasi_oleh ?? 'Petugas Verifikator',
                'catatan' => $permohonan->catatan_petugas ?? $permohonan->catatan_revisi ?? 'Verifikasi persyaratan telah diproses.',
            ];
        })->all();

        $stats = [
            'total_riwayat' => count($historyList),
            'total_disetujui' => collect($historyList)->where('status_hasil', 'disetujui')->count(),
            'total_revisi' => collect($historyList)->where('status_hasil', 'revisi')->count(),
        ];

        return view('petugas.history', compact('historyList', 'stats', 'search'));
    }

    /**
     * Tampilkan detail verifikasi persyaratan sesuai ID permohonan.
     */
    public function show(string|int $id): View|RedirectResponse
    {
        $permohonan = Permohonan::with(['user', 'pewasiat.pasangans', 'pewasiat.ahliWaris', 'dokumens', 'voucher'])->find($id);

        if (! $permohonan) {
            return redirect()->route('petugas.dashboard')->with('error', 'Permohonan layanan tidak ditemukan.');
        }

        $layanan = $this->formatLayananData($permohonan);

        return view('petugas.verifikasi.show', compact('layanan'));
    }

    /**
     * Proses telaah/verifikasi persyaratan (setujui / revisi / tolak).
     */
    public function tindakLanjut(Request $request, string|int $id): RedirectResponse
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        $result = VerifikasiChecklistService::resolveTindakLanjut($request);

        $permohonan = Permohonan::with('voucher')->findOrFail($id);

        if ($permohonan->voucher && ! $permohonan->voucher->isLunas()) {
            return redirect()->route('petugas.dashboard')
                ->with('error', 'Permohonan belum dapat diverifikasi karena pembayaran PNBP belum dinyatakan lunas oleh Bendahara.');
        }

        $user = auth()->user();

        AuditLogger::log(
            action: 'verifikasi_pertama',
            permohonan: $permohonan,
            description: "Kurator Pertama {$user->name} memverifikasi permohonan {$permohonan->nomor_permohonan} dengan status {$result['status']}.",
            resource: $permohonan,
            details: [
                'status' => $result['status'],
                'catatan' => $result['catatan_umum'],
                'perbaikan' => $result['perbaikan'],
                'checklist' => $result['checklist'],
            ]
        );

        if ($result['status'] === 'disetujui') {
            $permohonan->update([
                'status' => 'disetujui_pertama',
                'diverifikasi_oleh' => auth()->user()?->name ?? 'Kurator Pertama',
                'tanggal_diverifikasi' => now(),
                'catatan_petugas' => $result['catatan_umum'] ?? 'Seluruh 13 poin persyaratan dinyatakan lengkap dan absah.',
                'catatan_revisi' => null,
            ]);

            $pesan = "Permohonan {$permohonan->nomor_permohonan} lolos seluruh verifikasi dan dilanjutkan ke tahap Kurator Muda.";
        } elseif ($result['status'] === 'revisi') {
            $catatanRevisi = $result['catatan_revisi'] ?? 'Terdapat kekurangan berkas persyaratan. Silakan periksa kembali dan unggah ulang.';
            $permohonan->update([
                'status' => 'revisi',
                'diverifikasi_oleh' => auth()->user()?->name ?? 'Kurator Pertama',
                'tanggal_diverifikasi' => now(),
                'catatan_petugas' => null,
                'catatan_revisi' => $catatanRevisi,
            ]);

            if ($permohonan->user) {
                $permohonan->user->notify(PemohonInboxNotification::revisiBerkas(
                    permohonan: $permohonan,
                    catatanRevisi: $catatanRevisi,
                    senderName: auth()->user()?->name ?? 'Kurator Keperdataan Pertama',
                ));
            }

            $pesan = "Permohonan {$permohonan->nomor_permohonan} dikembalikan kepada pemohon beserta keterangan perbaikan.";
        } else {
            $permohonan->update([
                'status' => 'ditolak',
                'diverifikasi_oleh' => auth()->user()?->name ?? 'Kurator Pertama',
                'tanggal_diverifikasi' => now(),
                'catatan_petugas' => null,
                'catatan_revisi' => $result['catatan_revisi'] ?? 'Permohonan ditolak karena berkas tidak memenuhi syarat hukum.',
            ]);

            $pesan = "Permohonan {$permohonan->nomor_permohonan} telah ditolak.";
        }

        return redirect()->route('petugas.dashboard')->with('success', $pesan);
    }

    /**
     * Format model Permohonan ke array representation untuk view.
     *
     * @return array<string, mixed>
     */
    protected function formatLayananData(Permohonan $permohonan): array
    {
        $dokumenList = $this->mapDokumenList($permohonan);

        $userNik = $permohonan->user?->nik;
        $maskedNik = $userNik ? (strlen($userNik) > 8 ? substr($userNik, 0, 4).'••••••••'.substr($userNik, -4) : $userNik) : '-';

        $userPhone = $permohonan->user?->phone;
        $maskedPhone = $userPhone ? (strlen($userPhone) > 8 ? substr($userPhone, 0, 4).' •••• '.substr($userPhone, -4) : $userPhone) : '-';

        return [
            'id' => $permohonan->id,
            'nomor_layanan' => $permohonan->nomor_permohonan ?: ('WST-'.str_pad((string) $permohonan->id, 5, '0', STR_PAD_LEFT)),
            'jenis_layanan' => $permohonan->jenis_layanan_label,
            'detail_layanan' => 'Pembukaan Wasiat Tertutup',
            'nama_pemohon' => $permohonan->user?->name ?? 'Pemohon',
            'nik' => $maskedNik,
            'email' => $permohonan->user?->email ?? '-',
            'nomor_telepon' => $maskedPhone,
            'alamat_domisili' => $permohonan->user?->alamat_domisili ?? $permohonan->user?->alamat_ktp ?? '-',
            'nama_pewasiat' => $permohonan->pewasiat?->nama_lengkap ?? 'Pewasiat',
            'tanggal_masuk' => $permohonan->created_at?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
            'waktu_masuk' => $permohonan->created_at ? 'Pukul '.$permohonan->created_at->format('H:i') : 'Pukul 10:00',
            'status_verifikasi' => $permohonan->status,
            'status_label' => $permohonan->status_label,
            'dokumen_count' => count($dokumenList),
            'dokumen_total' => max(count($dokumenList), 4),
            'tipe_badge' => 'purple',
            'catatan' => $permohonan->catatan_petugas ?? $permohonan->catatan_revisi ?? 'Permohonan masuk dari portal pemohon.',
            'dokumen_list' => $dokumenList,
            'tahap1' => VerifikasiChecklistService::formatTahap1Data($permohonan),
        ];
    }

    /**
     * Map dokumen relation ke format pratinjau split viewer.
     *
     * @return list<array{
     *     nama: string,
     *     ukuran: string,
     *     tipe: string,
     *     url: string,
     *     download_url: string,
     *     has_file: bool,
     *     is_image: bool,
     *     is_pdf: bool
     * }>
     */
    protected function mapDokumenList(Permohonan $permohonan): array
    {
        return VerifikasiChecklistService::mapDokumenList($permohonan);
    }
}
