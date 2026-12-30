<?php

namespace App\Http\Controllers\Muda;

use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Permohonan;
use App\Notifications\PemohonInboxNotification;
use App\Services\AuditLogger;
use App\Services\BhpSurabayaReferenceService;
use App\Services\JadwalPembukaanService;
use App\Services\VerifikasiChecklistService;
use App\Services\WilayahIndonesiaService;
use App\Services\WorkingDaySlaService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MudaDashboardController extends Controller
{
    /**
     * Hitung permohonan aktif untuk Kurator Muda.
     */
    public static function getPerluVerifikasiCount(): int
    {
        return Permohonan::whereIn('status', ['disetujui_pertama', 'proses_muda'])->count();
    }

    /**
     * Tampilkan halaman utama Verifikasi Lanjutan & Penjadwalan Kurator Muda.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $requestedTab = (string) $request->input('tab', 'jadwal');
        $activeTab = in_array($requestedTab, ['verifikasi', 'jadwal', 'daftar_hadir'], true) ? $requestedTab : 'jadwal';

        // 1. Hasil Verifikasi Pertama
        $queryVerifikasi = Permohonan::with(['user', 'pewasiat', 'dokumens', 'voucher'])
            ->whereIn('status', ['disetujui_pertama', 'proses_muda'])
            ->latest();

        if ($search !== '') {
            $queryVerifikasi->where(function ($q) use ($search) {
                $q->where('nomor_permohonan', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('pewasiat', fn ($p) => $p->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $verifikasiList = $queryVerifikasi->get()
            ->map(fn (Permohonan $p) => $this->formatLayananData($p))
            ->all();

        // 2. Penjadwalan Pembukaan Wasiat Tertutup
        $jadwalPermohonans = Permohonan::with(['user', 'pewasiat', 'dokumens', 'voucher'])
            ->whereIn('status', ['disetujui_pertama', 'proses_muda', 'proses_madya'])
            ->latest()
            ->get();

        $jadwalList = $jadwalPermohonans->map(fn (Permohonan $item) => $this->formatJadwalRow($item))->all();

        // 3. Buat Daftar Hadir Pembukaan Wasiat
        $daftarHadirList = $jadwalPermohonans->map(fn (Permohonan $item) => $this->formatDaftarHadirRow($item))->all();

        $stats = [
            'total_verifikasi' => count($verifikasiList),
            'total_jadwal' => count($jadwalList),
            'total_daftar_hadir' => count($daftarHadirList),
            'total_selesai' => Permohonan::where('status', 'selesai')->count(),
        ];

        return view('muda.dashboard', compact(
            'verifikasiList',
            'jadwalList',
            'daftarHadirList',
            'stats',
            'search',
            'activeTab'
        ));
    }

    /**
     * Tampilkan halaman History Verifikasi Lanjutan Kurator Muda.
     */
    public function history(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $query = Permohonan::with(['user', 'pewasiat', 'dokumens', 'voucher'])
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

        $historyList = $permohonans->map(function (Permohonan $item) {
            $penjadwalan = $item->data_penjadwalan ?? [];
            $sla = WorkingDaySlaService::computeKasiSla($item);

            $statusHasil = match ($item->status) {
                'ditolak' => 'ditolak',
                'revisi' => 'revisi',
                default => 'disetujui',
            };

            $statusLabel = match ($statusHasil) {
                'ditolak' => 'Ditolak',
                'revisi' => 'Perlu Revisi',
                default => 'Disetujui',
            };

            $hasSuratKuasa = $item->dokumens
                ->whereIn('jenis_dokumen', ['surat_kuasa_khusus', 'surat_kuasa'])
                ->isNotEmpty();

            $hasDaftarHadir = $item->dokumens
                ->where('jenis_dokumen', 'daftar_hadir')
                ->isNotEmpty();

            if ($statusHasil === 'ditolak') {
                $daftarHadirStatus = 'Tidak diperlukan';
                $suratKuasaStatus = 'Dokumen perbaikan tidak dilengkapi';
            } elseif ($statusHasil === 'revisi') {
                $daftarHadirStatus = 'Menunggu perbaikan pemohon';
                $suratKuasaStatus = 'Dokumen perbaikan belum dilengkapi';
            } else {
                $daftarHadirStatus = $hasDaftarHadir
                    ? 'Daftar hadir telah diunggah'
                    : 'Konsep daftar hadir pembukaan wasiat';

                if ($item->jenis_layanan === 'wasiat_terbuka' || ($penjadwalan['perlu_surat_kuasa'] ?? null) === false) {
                    $suratKuasaStatus = 'Surat kuasa tidak diperlukan';
                } elseif ($hasSuratKuasa) {
                    $suratKuasaStatus = 'Surat kuasa terverifikasi';
                } elseif (($penjadwalan['perlu_surat_kuasa'] ?? false) === true) {
                    $suratKuasaStatus = 'Menunggu unggah surat kuasa';
                } else {
                    $suratKuasaStatus = 'Menunggu keputusan penunjukan kuasa';
                }
            }

            return [
                'id' => $item->id,
                'nomor_layanan' => $item->nomor_permohonan ?: ('WST-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                'nomor_register_pembukaan' => $item->nomor_register_pembukaan,
                'jenis_layanan' => $item->jenis_layanan_label,
                'nama_pemohon' => $item->user?->name ?? 'Pemohon',
                'nama_pewasiat' => $item->pewasiat?->nama_lengkap ?? 'Pewasiat',
                'tanggal_masuk' => $item->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
                'tanggal_verifikasi_pertama' => $item->tanggal_diverifikasi?->translatedFormat('d M Y') ?? ($item->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y')),
                'tanggal_akhir_sla' => $sla['batas_sla'],
                'tanggal_selesai' => $item->updated_at?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
                'status_hasil' => $statusHasil,
                'status_label' => $statusLabel,
                'status_detail_label' => $item->status_label,
                'petugas_verifikator' => auth()->user()?->name ?? 'JFKK MUDA',
                'catatan' => $item->catatan_petugas ?? $item->catatan_revisi ?? 'Verifikasi lanjutan substantif telah diselesaikan.',
                'dokumen_daftar_hadir_judul' => 'Konsep daftar hadir pembukaan wasiat',
                'dokumen_daftar_hadir_status' => $daftarHadirStatus,
                'dokumen_surat_kuasa_judul' => 'Surat Kuasa',
                'dokumen_surat_kuasa_status' => $suratKuasaStatus,
                'can_open_daftar_hadir' => $statusHasil === 'disetujui',
            ];
        })->all();

        $stats = [
            'total_riwayat' => count($historyList),
            'total_disetujui' => collect($historyList)->where('status_hasil', 'disetujui')->count(),
            'total_revisi' => collect($historyList)->whereIn('status_hasil', ['revisi', 'ditolak'])->count(),
        ];

        return view('muda.history', compact('historyList', 'stats', 'search'));
    }

    /**
     * Tampilkan detail verifikasi persyaratan sesuai ID layanan.
     */
    public function show(string|int $id): View|RedirectResponse
    {
        $permohonan = Permohonan::with(['user', 'pewasiat.pasangans', 'pewasiat.ahliWaris', 'dokumens', 'voucher'])->find($id);

        if (! $permohonan) {
            return redirect()->route('muda.dashboard')->with('error', 'Layanan permohonan tidak ditemukan.');
        }

        $layanan = $this->formatLayananData($permohonan);

        return view('muda.verifikasi.show', compact('layanan'));
    }

    /**
     * Proses telaah/verifikasi persyaratan (setujui / revisi / tolak) oleh Kurator Muda.
     */
    public function tindakLanjut(Request $request, string|int $id): RedirectResponse
    {
        $result = VerifikasiChecklistService::resolveTindakLanjut($request);

        $permohonan = Permohonan::findOrFail($id);
        $user = auth()->user();

        AuditLogger::log(
            action: 'verifikasi_muda',
            permohonan: $permohonan,
            description: "Kurator Muda {$user->name} melakukan telaah lanjutan permohonan {$permohonan->nomor_permohonan} dengan status {$result['status']}.",
            resource: $permohonan,
            details: [
                'status' => $result['status'],
                'catatan' => $result['catatan_umum'],
                'perbaikan' => $result['perbaikan'],
                'checklist' => $result['checklist'],
            ]
        );

        if ($result['status'] === 'disetujui') {
            $penjadwalan = $permohonan->data_penjadwalan ?? [];
            $penjadwalan['muda_verified_at'] = now()->toIso8601String();

            $permohonan->update([
                'status' => 'proses_muda',
                'data_penjadwalan' => $penjadwalan,
                'catatan_petugas' => $result['catatan_umum'] ?? 'Telaah substantif Kurator Muda disetujui. Pemohon dapat memilih jadwal pembukaan wasiat mulai H+1 (besok).',
                'catatan_revisi' => null,
            ]);

            $pesan = "Permohonan {$permohonan->nomor_permohonan} berhasil diverifikasi lanjutan oleh Kurator Muda. Pemohon kini dapat memilih jadwal pembukaan di kalender (mulai besok / H+1).";
        } elseif ($result['status'] === 'revisi') {
            $catatanRevisi = $result['catatan_revisi'] ?? 'Diperlukan perbaikan berkas untuk telaah substantif.';
            $permohonan->update([
                'status' => 'revisi',
                'diverifikasi_oleh' => auth()->user()?->name ?? 'Kurator Muda',
                'tanggal_diverifikasi' => now(),
                'catatan_petugas' => null,
                'catatan_revisi' => $catatanRevisi,
            ]);

            if ($permohonan->user) {
                $permohonan->user->notify(PemohonInboxNotification::revisiBerkas(
                    permohonan: $permohonan,
                    catatanRevisi: $catatanRevisi,
                    senderName: auth()->user()?->name ?? 'Kurator Keperdataan Muda',
                ));
            }

            $pesan = "Permohonan {$permohonan->nomor_permohonan} dikembalikan kepada pemohon beserta keterangan perbaikan.";
        } else {
            $permohonan->update([
                'status' => 'ditolak',
                'catatan_petugas' => null,
                'catatan_revisi' => $result['catatan_revisi'] ?? 'Permohonan ditolak pada tahap Kurator Muda.',
            ]);

            $pesan = "Permohonan {$permohonan->nomor_permohonan} ditolak.";
        }

        return redirect()->route('muda.dashboard')->with('success', $pesan);
    }

    /**
     * Tampilkan sub-halaman Persetujuan Jadwal (dari Tab Penjadwalan Pembukaan -> Lihat).
     */
    public function persetujuanJadwalShow(string|int $id): View|RedirectResponse
    {
        $permohonan = Permohonan::with(['user', 'pewasiat.pasangans', 'pewasiat.ahliWaris', 'dokumens', 'voucher'])->find($id);

        if (! $permohonan) {
            return redirect()->route('muda.dashboard', ['tab' => 'jadwal'])
                ->with('error', 'Data penjadwalan permohonan tidak ditemukan.');
        }

        $jadwalData = $this->buildPersetujuanJadwalData($permohonan);
        $kepalaBhp = BhpSurabayaReferenceService::kepalaBhp();

        return view('muda.jadwal.show', compact('permohonan', 'jadwalData', 'kepalaBhp'));
    }

    /**
     * Unggah pindaian lembar Persetujuan Jadwal yang telah ditandatangani Kepala BHP Surabaya.
     */
    public function uploadPersetujuanJadwal(Request $request, string|int $id): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Persetujuan Jadwal (PDF, JPG, atau PNG) terlebih dahulu.',
            'file.mimes' => 'Format file Persetujuan Jadwal harus PDF, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file Persetujuan Jadwal maksimal 10 MB.',
        ]);

        $permohonan = Permohonan::findOrFail($id);
        $file = $request->file('file');
        $path = $file->store("dokumens/permohonan_{$permohonan->id}", 'local');

        $existing = Dokumen::where('permohonan_id', $permohonan->id)
            ->where('jenis_dokumen', 'persetujuan_jadwal')
            ->first();

        if ($existing && $existing->file_path && Storage::disk('local')->exists($existing->file_path)) {
            Storage::disk('local')->delete($existing->file_path);
        }

        $dokumen = Dokumen::updateOrCreate(
            [
                'permohonan_id' => $permohonan->id,
                'jenis_dokumen' => 'persetujuan_jadwal',
            ],
            [
                'file_path' => $path,
                'status' => 'diverifikasi',
            ]
        );

        $penjadwalan = $permohonan->data_penjadwalan ?? [];
        $penjadwalan['persetujuan_jadwal_original_name'] = $file->getClientOriginalName();
        $penjadwalan['persetujuan_jadwal_size_bytes'] = $file->getSize();
        $penjadwalan['persetujuan_jadwal_uploaded_at'] = now()->toIso8601String();
        $permohonan->update(['data_penjadwalan' => $penjadwalan]);

        $user = auth()->user();
        AuditLogger::log(
            action: 'upload_persetujuan_jadwal_muda',
            permohonan: $permohonan,
            description: "Kurator Muda {$user->name} mengunggah lembar Persetujuan Jadwal untuk {$permohonan->nomor_permohonan}.",
            resource: $dokumen,
            details: ['file_path' => $path, 'original_name' => $file->getClientOriginalName()]
        );

        return redirect()->route('muda.jadwal.show', $permohonan->id)
            ->with('success', 'Dokumen Persetujuan Jadwal berhasil diunggah. Kolom Keputusan Persetujuan Jadwal kini aktif.');
    }

    /**
     * Simpan keputusan Kepala BHP atas persetujuan jadwal atau perubahan jadwal kesepakatan.
     */
    public function simpanKeputusanJadwal(Request $request, string|int $id): RedirectResponse
    {
        $permohonan = Permohonan::with('dokumens')->findOrFail($id);

        if ($permohonan->dokumens->where('jenis_dokumen', 'persetujuan_jadwal')->isEmpty()) {
            return redirect()->route('muda.jadwal.show', $permohonan->id)
                ->with('error', 'Unggah lembar Persetujuan Jadwal terlebih dahulu sebelum menyimpan keputusan.');
        }

        $validated = $request->validate([
            'keputusan_jadwal' => ['required', 'in:disetujui,perubahan'],
            'jadwal_baru_hari_tanggal' => ['required_if:keputusan_jadwal,perubahan', 'nullable', 'string', 'max:120'],
            'jadwal_baru_waktu' => ['required_if:keputusan_jadwal,perubahan', 'nullable', 'string', 'max:60'],
            'catatan_kesepakatan' => ['nullable', 'string', 'max:1000'],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ], [
            'jadwal_baru_hari_tanggal.required_if' => 'Hari & Tanggal Baru wajib diisi saat memilih Perubahan Jadwal.',
            'jadwal_baru_waktu.required_if' => 'Waktu Pelaksanaan wajib diisi saat memilih Perubahan Jadwal.',
        ]);

        $penjadwalan = $permohonan->data_penjadwalan ?? [];
        $penjadwalan['keputusan_jadwal'] = $validated['keputusan_jadwal'];
        $penjadwalan['keputusan_saved_at'] = now()->toIso8601String();

        $updates = [];
        if (! empty($validated['lokasi'])) {
            $updates['tempat_pembukaan'] = trim($validated['lokasi']);
        }

        if ($validated['keputusan_jadwal'] === 'disetujui') {
            $penjadwalan['jadwal_baru_hari_tanggal'] = null;
            $penjadwalan['jadwal_baru_waktu'] = null;
            $penjadwalan['catatan_kesepakatan'] = null;
            $penjadwalan['jadwal_baru_saved_at'] = null;

            if (! $permohonan->jadwal_pembukaan) {
                $updates['jadwal_pembukaan'] = now()->addDays(3)->setTime(10, 0);
            }

            if (isset($penjadwalan['surat_kuasa']) && is_array($penjadwalan['surat_kuasa'])) {
                $jadwalTarget = $updates['jadwal_pembukaan'] ?? $permohonan->jadwal_pembukaan ?? now()->addDays(3)->setTime(10, 0);
                $penjadwalan['surat_kuasa']['hari_tanggal_pembukaan'] = $jadwalTarget->copy()->locale('id')->translatedFormat('l, d F Y').', '.$jadwalTarget->format('H.i').' WIB';
            }

            $pesan = 'Keputusan Persetujuan Jadwal (Jadwal Disetujui) berhasil disimpan.';
        } else {
            $hariTanggalBaru = trim((string) $validated['jadwal_baru_hari_tanggal']);
            $waktuBaru = trim((string) $validated['jadwal_baru_waktu']);
            $catatanBaru = trim((string) ($validated['catatan_kesepakatan'] ?? ''));

            $penjadwalan['jadwal_baru_hari_tanggal'] = $hariTanggalBaru;
            $penjadwalan['jadwal_baru_waktu'] = $waktuBaru;
            $penjadwalan['catatan_kesepakatan'] = $catatanBaru !== '' ? $catatanBaru : null;
            $penjadwalan['jadwal_baru_saved_at'] = now()->toIso8601String();

            $parsedSchedule = $this->tryParseSchedule($hariTanggalBaru, $waktuBaru);
            if ($parsedSchedule !== null) {
                $updates['jadwal_pembukaan'] = $parsedSchedule;
            }

            if ($catatanBaru !== '') {
                $updates['disposisi_kasi'] = $catatanBaru;
            }

            if (isset($penjadwalan['surat_kuasa']) && is_array($penjadwalan['surat_kuasa'])) {
                $penjadwalan['surat_kuasa']['hari_tanggal_pembukaan'] = $hariTanggalBaru.', '.$waktuBaru;
            }

            $pesan = "Jadwal baru tersimpan: {$hariTanggalBaru}, {$waktuBaru}.";
        }

        $updates['data_penjadwalan'] = $penjadwalan;
        $permohonan->update($updates);

        $user = auth()->user();
        AuditLogger::log(
            action: 'keputusan_jadwal_muda',
            permohonan: $permohonan,
            description: "Kurator Muda {$user->name} menyimpan keputusan persetujuan jadwal ({$validated['keputusan_jadwal']}) untuk {$permohonan->nomor_permohonan}.",
            resource: $permohonan,
            details: [
                'keputusan_jadwal' => $validated['keputusan_jadwal'],
                'jadwal_baru_hari_tanggal' => $penjadwalan['jadwal_baru_hari_tanggal'] ?? null,
                'jadwal_baru_waktu' => $penjadwalan['jadwal_baru_waktu'] ?? null,
            ]
        );

        return redirect()->route('muda.jadwal.show', $permohonan->id)->with('success', $pesan);
    }

    /**
     * Tindak lanjut apakah pembukaan wasiat memerlukan Surat Kuasa atau hadir langsung.
     */
    public function pilihTindakLanjutKuasa(Request $request, string|int $id): RedirectResponse
    {
        $permohonan = Permohonan::with('dokumens')->findOrFail($id);

        $penjadwalan = $permohonan->data_penjadwalan ?? [];
        $hasPersetujuan = $permohonan->dokumens->where('jenis_dokumen', 'persetujuan_jadwal')->isNotEmpty();
        $hasKeputusan = in_array($penjadwalan['keputusan_jadwal'] ?? null, ['disetujui', 'perubahan'], true);

        if (! $hasPersetujuan || ! $hasKeputusan) {
            return redirect()->route('muda.jadwal.show', $permohonan->id)
                ->with('error', 'Unggah Persetujuan Jadwal dan pilih salah satu Keputusan Persetujuan Jadwal terlebih dahulu.');
        }

        $validated = $request->validate([
            'perlu_surat_kuasa' => ['required', 'in:ya,tidak'],
        ]);

        if ($validated['perlu_surat_kuasa'] === 'ya') {
            $penjadwalan['perlu_surat_kuasa'] = true;
            $permohonan->update(['data_penjadwalan' => $penjadwalan]);

            return redirect()->route('muda.jadwal.surat-kuasa', $permohonan->id);
        }

        $penjadwalan['perlu_surat_kuasa'] = false;
        $penjadwalan['daftar_hadir_siap'] = true;
        if (isset($penjadwalan['surat_kuasa']) && is_array($penjadwalan['surat_kuasa'])) {
            unset($penjadwalan['surat_kuasa']['penerima_kuasa_id'], $penjadwalan['surat_kuasa']['penerima_kuasa']);
        }

        $updates = ['data_penjadwalan' => $penjadwalan];
        if (! $permohonan->jadwal_pembukaan) {
            $updates['jadwal_pembukaan'] = now()->addDays(3)->setTime(10, 0);
        }
        if (in_array($permohonan->status, ['disetujui_pertama', 'proses_muda'], true)) {
            $updates['status'] = 'proses_madya';
        }
        $permohonan->update($updates);

        $user = auth()->user();
        AuditLogger::log(
            action: 'jadwal_muda',
            permohonan: $permohonan,
            description: "Kurator Muda {$user->name} menetapkan pembukaan wasiat {$permohonan->nomor_permohonan} dihadiri langsung Kepala BHP Surabaya tanpa Surat Kuasa dan melanjutkan ke Buat Daftar Hadir.",
            resource: $permohonan,
            details: ['perlu_surat_kuasa' => false]
        );

        return redirect()->route('muda.dashboard', ['tab' => 'daftar_hadir'])
            ->with('success', "Jadwal {$permohonan->nomor_permohonan} dilanjutkan tanpa Surat Kuasa (Hadir Langsung Kepala BHP) ke tab Buat Daftar Hadir.");
    }

    /**
     * Tampilkan sub-halaman pembuatan & pratinjau Surat Kuasa Pembukaan Wasiat.
     */
    public function suratKuasaShow(string|int $id): View|RedirectResponse
    {
        $permohonan = Permohonan::with(['user', 'pewasiat', 'dokumens'])->find($id);

        if (! $permohonan) {
            return redirect()->route('muda.dashboard', ['tab' => 'jadwal'])
                ->with('error', 'Layanan tidak ditemukan.');
        }

        $jadwalData = $this->buildPersetujuanJadwalData($permohonan);
        $penjadwalan = $permohonan->data_penjadwalan ?? [];
        $savedSuratKuasa = $penjadwalan['surat_kuasa'] ?? [];

        $defaultPewasiat = $permohonan->pewasiat?->nama_lengkap
            ? 'Alm. '.preg_replace('/^Alm\.?\s+/i', '', $permohonan->pewasiat->nama_lengkap)
            : 'Alm. Pewasiat';

        $defaultLokasi = $permohonan->tempat_pembukaan
            ?: ($permohonan->user?->alamat_kantor
                ?: ($permohonan->user?->alamat_domisili ?: 'Ruang Sidang Balai Harta Peninggalan Surabaya'));

        $defaultNomorKuasa = 'W15.AHU.AHU.1.UM.01.01-'.str_pad((string) $permohonan->id, 4, '0', STR_PAD_LEFT);

        $suratKuasaForm = [
            'nomor_surat_kuasa' => $savedSuratKuasa['nomor_surat_kuasa'] ?? $defaultNomorKuasa,
            'nama_pewasiat' => $savedSuratKuasa['nama_pewasiat'] ?? $defaultPewasiat,
            'hari_tanggal_pembukaan' => $savedSuratKuasa['hari_tanggal_pembukaan'] ?? $jadwalData['jadwal_efektif_full'],
            'alamat_pelaksanaan' => $savedSuratKuasa['alamat_pelaksanaan'] ?? $defaultLokasi,
            'penerima_kuasa_id' => $savedSuratKuasa['penerima_kuasa_id'] ?? '',
        ];

        $kepalaBhp = BhpSurabayaReferenceService::kepalaBhp();
        $pegawaiList = BhpSurabayaReferenceService::pegawaiPenerimaKuasa();

        return view('muda.jadwal.surat-kuasa', compact(
            'permohonan',
            'jadwalData',
            'suratKuasaForm',
            'kepalaBhp',
            'pegawaiList'
        ));
    }

    /**
     * Simpan rincian Surat Kuasa & pilihan pegawai Penerima Kuasa (serta status cetak bila dicetak).
     */
    public function simpanSuratKuasa(Request $request, string|int $id): RedirectResponse|JsonResponse
    {
        $permohonan = Permohonan::findOrFail($id);

        $validated = $request->validate([
            'nomor_surat_kuasa' => ['required', 'string', 'max:150'],
            'nama_pewasiat' => ['required', 'string', 'max:255'],
            'hari_tanggal_pembukaan' => ['required', 'string', 'max:150'],
            'alamat_pelaksanaan' => ['required', 'string', 'max:500'],
            'penerima_kuasa_id' => ['required', 'string', 'max:100'],
            'mark_printed' => ['nullable', 'boolean'],
        ], [
            'penerima_kuasa_id.required' => 'Pilih salah satu pegawai sebagai Penerima Kuasa terlebih dahulu.',
        ]);

        $pegawai = BhpSurabayaReferenceService::findPegawaiById($validated['penerima_kuasa_id']);
        if (! $pegawai) {
            throw ValidationException::withMessages([
                'penerima_kuasa_id' => 'Pegawai Penerima Kuasa yang dipilih tidak ditemukan dalam daftar resmi BHP Surabaya.',
            ]);
        }

        $penjadwalan = $permohonan->data_penjadwalan ?? [];
        $penjadwalan['perlu_surat_kuasa'] = true;
        $penjadwalan['surat_kuasa'] = [
            'nomor_surat_kuasa' => trim($validated['nomor_surat_kuasa']),
            'nama_pewasiat' => trim($validated['nama_pewasiat']),
            'hari_tanggal_pembukaan' => trim($validated['hari_tanggal_pembukaan']),
            'alamat_pelaksanaan' => trim($validated['alamat_pelaksanaan']),
            'penerima_kuasa_id' => $pegawai['id'],
            'penerima_kuasa' => $pegawai,
            'updated_at' => now()->toIso8601String(),
        ];

        if ($request->boolean('mark_printed')) {
            $penjadwalan['surat_kuasa_printed_at'] = now()->toIso8601String();
        }

        $permohonan->update([
            'tempat_pembukaan' => trim($validated['alamat_pelaksanaan']),
            'data_penjadwalan' => $penjadwalan,
        ]);

        $user = auth()->user();
        AuditLogger::log(
            action: 'simpan_surat_kuasa_muda',
            permohonan: $permohonan,
            description: "Kurator Muda {$user->name} menyimpan Surat Kuasa {$validated['nomor_surat_kuasa']} untuk penerima kuasa {$pegawai['nama']}.",
            resource: $permohonan,
            details: [
                'penerima_kuasa' => $pegawai['nama'],
                'nip' => $pegawai['nip'],
                'marked_printed' => $request->boolean('mark_printed'),
            ]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'printed' => $request->boolean('mark_printed'),
                'message' => 'Data Surat Kuasa dan Penerima Kuasa berhasil disimpan.',
            ]);
        }

        return redirect()->route('muda.jadwal.show', $permohonan->id)
            ->with('success', "Rincian Surat Kuasa untuk {$pegawai['nama']} berhasil disimpan.");
    }

    /**
     * Unggah pindaian Surat Kuasa yang sudah dicetak dan ditandatangani.
     */
    public function uploadSuratKuasa(Request $request, string|int $id): RedirectResponse
    {
        $permohonan = Permohonan::findOrFail($id);
        $penjadwalan = $permohonan->data_penjadwalan ?? [];

        if (empty($penjadwalan['surat_kuasa']['penerima_kuasa_id']) || empty($penjadwalan['surat_kuasa_printed_at'])) {
            return redirect()->route('muda.jadwal.show', $permohonan->id)
                ->with('error', 'Lengkapi dan cetak Surat Kuasa terlebih dahulu sebelum mengunggah pindaian Surat Kuasa.');
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Surat Kuasa (PDF, JPG, atau PNG) terlebih dahulu.',
            'file.mimes' => 'Format file Surat Kuasa harus PDF, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file Surat Kuasa maksimal 10 MB.',
        ]);

        $file = $request->file('file');
        $path = $file->store("dokumens/permohonan_{$permohonan->id}", 'local');

        $existing = Dokumen::where('permohonan_id', $permohonan->id)
            ->where('jenis_dokumen', 'surat_kuasa_khusus')
            ->first();

        if ($existing && $existing->file_path && Storage::disk('local')->exists($existing->file_path)) {
            Storage::disk('local')->delete($existing->file_path);
        }

        $dokumen = Dokumen::updateOrCreate(
            [
                'permohonan_id' => $permohonan->id,
                'jenis_dokumen' => 'surat_kuasa_khusus',
            ],
            [
                'file_path' => $path,
                'status' => 'diverifikasi',
            ]
        );

        $penjadwalan['surat_kuasa_original_name'] = $file->getClientOriginalName();
        $penjadwalan['surat_kuasa_size_bytes'] = $file->getSize();
        $penjadwalan['surat_kuasa_uploaded_at'] = now()->toIso8601String();
        $permohonan->update(['data_penjadwalan' => $penjadwalan]);

        $user = auth()->user();
        AuditLogger::log(
            action: 'upload_surat_kuasa_muda',
            permohonan: $permohonan,
            description: "Kurator Muda {$user->name} mengunggah pindaian Surat Kuasa bertandatangan untuk {$permohonan->nomor_permohonan}.",
            resource: $dokumen,
            details: ['file_path' => $path, 'original_name' => $file->getClientOriginalName()]
        );

        return redirect()->route('muda.jadwal.show', $permohonan->id)
            ->with('success', 'Surat Kuasa berhasil diunggah. Tombol Lanjutkan ke Penerbitan Dokumen kini aktif.');
    }

    /**
     * Selesaikan tahap Persetujuan Jadwal & Surat Kuasa lalu arahkan ke Tab Buat Daftar Hadir.
     */
    public function lanjutPenerbitan(Request $request, string|int $id): RedirectResponse
    {
        $permohonan = Permohonan::with('dokumens')->findOrFail($id);
        $penjadwalan = $permohonan->data_penjadwalan ?? [];

        $hasSuratKuasaUpload = $permohonan->dokumens->where('jenis_dokumen', 'surat_kuasa_khusus')->isNotEmpty();
        if (($penjadwalan['perlu_surat_kuasa'] ?? false) === true && ! $hasSuratKuasaUpload) {
            return redirect()->route('muda.jadwal.show', $permohonan->id)
                ->with('error', 'Unggah pindaian Surat Kuasa terlebih dahulu sebelum melanjutkan ke Buat Daftar Hadir.');
        }

        $penjadwalan['daftar_hadir_siap'] = true;
        $updates = ['data_penjadwalan' => $penjadwalan];

        if (! $permohonan->jadwal_pembukaan) {
            $updates['jadwal_pembukaan'] = now()->addDays(3)->setTime(10, 0);
        }
        if (in_array($permohonan->status, ['disetujui_pertama', 'proses_muda'], true)) {
            $updates['status'] = 'proses_madya';
        }

        $permohonan->update($updates);

        $user = auth()->user();
        AuditLogger::log(
            action: 'jadwal_muda',
            permohonan: $permohonan,
            description: "Kurator Muda {$user->name} menyelesaikan penjadwalan dan surat kuasa {$permohonan->nomor_permohonan} dan melanjutkan ke Buat Daftar Hadir / Kurator Madya.",
            resource: $permohonan,
            details: ['perlu_surat_kuasa' => (bool) ($penjadwalan['perlu_surat_kuasa'] ?? false)]
        );

        return redirect()->route('muda.dashboard', ['tab' => 'daftar_hadir'])
            ->with('success', "Penjadwalan {$permohonan->nomor_permohonan} selesai diproses dan siap dicetak di Buat Daftar Hadir.");
    }

    /**
     * Tampilkan sub-halaman Daftar Hadir Pembukaan dan Pembacaan Wasiat.
     */
    public function daftarHadirShow(string|int $id): View|RedirectResponse
    {
        $permohonan = Permohonan::with(['user', 'pewasiat.pasangans', 'pewasiat.ahliWaris', 'dokumens'])->find($id);

        if (! $permohonan) {
            return redirect()->route('muda.dashboard', ['tab' => 'daftar_hadir'])
                ->with('error', 'Data layanan tidak ditemukan.');
        }

        $jadwalData = $this->buildPersetujuanJadwalData($permohonan);
        $penjadwalan = $permohonan->data_penjadwalan ?? [];
        $kepalaBhp = BhpSurabayaReferenceService::kepalaBhp();
        $suratKuasa = $penjadwalan['surat_kuasa'] ?? [];
        $selectedKuasa = (($penjadwalan['perlu_surat_kuasa'] ?? false) === true && ! empty($suratKuasa['penerima_kuasa']))
            ? $suratKuasa['penerima_kuasa']
            : null;

        $namaPewasiatRaw = $permohonan->pewasiat?->nama_lengkap ?: 'Pewasiat';
        $namaPewasiat = ! empty($suratKuasa['nama_pewasiat'])
            ? $suratKuasa['nama_pewasiat']
            : ('Alm. '.preg_replace('/^Alm\.?\s+/i', '', $namaPewasiatRaw));

        $tempatPelaksanaan = ! empty($suratKuasa['alamat_pelaksanaan'])
            ? $suratKuasa['alamat_pelaksanaan']
            : ($permohonan->tempat_pembukaan
                ?: ($permohonan->user?->alamat_kantor ?: ($permohonan->user?->alamat_domisili ?: 'Ruang Sidang Balai Harta Peninggalan Surabaya')));

        $jadwalPelaksanaan = ! empty($suratKuasa['hari_tanggal_pembukaan'])
            ? $suratKuasa['hari_tanggal_pembukaan']
            : $jadwalData['jadwal_efektif_full'];

        $pesertaRows = [];

        if ($selectedKuasa) {
            $pesertaRows[] = [
                'nama' => $selectedKuasa['nama'],
                'sub_baris_1' => ($selectedKuasa['jabatan'] ?? 'Kurator Keperdataan Ahli Muda').' (Kuasa Kepala BHP Surabaya)',
                'sub_baris_2' => 'NIP. '.($selectedKuasa['nip'] ?? '-'),
            ];
        } else {
            $pesertaRows[] = [
                'nama' => $kepalaBhp['nama'],
                'sub_baris_1' => $kepalaBhp['jabatan'],
                'sub_baris_2' => null,
            ];
        }

        $alamatNotaris = $permohonan->user?->alamat_kantor
            ?: ($permohonan->user?->alamat_domisili ?: $tempatPelaksanaan);

        $pesertaRows[] = [
            'nama' => $permohonan->user?->name ?? 'Pemohon / Notaris',
            'sub_baris_1' => 'Notaris',
            'sub_baris_2' => $alamatNotaris,
        ];

        $pewasiat = $permohonan->pewasiat;
        if ($pewasiat) {
            foreach ($pewasiat->pasangans as $pasangan) {
                $hubungan = $pasangan->jenis_kelamin === 'L' ? 'Suami' : 'Istri';
                $pesertaRows[] = [
                    'nama' => $pasangan->nama_lengkap,
                    'sub_baris_1' => "Ahli Waris Pewasiat {$namaPewasiat} ({$hubungan})",
                    'sub_baris_2' => 'NIK/Identitas: '.BhpSurabayaReferenceService::maskNik($pasangan->nik),
                ];
            }

            foreach ($pewasiat->ahliWaris as $anak) {
                $pesertaRows[] = [
                    'nama' => $anak->nama_lengkap,
                    'sub_baris_1' => "Ahli Waris Pewasiat {$namaPewasiat} (Anak)",
                    'sub_baris_2' => 'NIK/Identitas: '.BhpSurabayaReferenceService::maskNik($anak->nik),
                ];
            }
        }

        $kotaTandaTangan = str_contains(strtolower($tempatPelaksanaan), 'sidoarjo') ? 'Sidoarjo' : 'Surabaya';

        return view('muda.daftar-hadir.show', compact(
            'permohonan',
            'jadwalData',
            'kepalaBhp',
            'selectedKuasa',
            'namaPewasiat',
            'tempatPelaksanaan',
            'jadwalPelaksanaan',
            'pesertaRows',
            'kotaTandaTangan'
        ));
    }

    /**
     * Proses tindak lanjut jadwal pembukaan wasiat (kompatibilitas endpoint langsung).
     */
    public function tindakLanjutJadwal(Request $request, string|int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,reschedule,terbitkan'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'jadwal_tanggal' => ['nullable', 'string', 'max:100'],
            'jadwal_waktu' => ['nullable', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $permohonan = Permohonan::findOrFail($id);

        if ($validated['status'] === 'disetujui' || $validated['status'] === 'terbitkan') {
            $tanggal = ($validated['jadwal_tanggal'] ?? null) ?: now()->addDays(3)->format('Y-m-d');
            $waktu = ($validated['jadwal_waktu'] ?? null) ?: '10:00';

            try {
                $jadwalDt = Carbon::parse("{$tanggal} {$waktu}");
            } catch (\Throwable) {
                $jadwalDt = now()->addDays(3)->setTime(10, 0);
            }

            $permohonan->update([
                'jadwal_pembukaan' => $jadwalDt,
                'tempat_pembukaan' => $validated['lokasi'] ?: 'Ruang Sidang Balai Harta Peninggalan Surabaya',
                'status' => 'proses_madya',
                'disposisi_kasi' => $validated['catatan'] ?? 'Jadwal pembukaan wasiat tertutup telah ditetapkan.',
            ]);

            $user = auth()->user();
            AuditLogger::log(
                action: 'jadwal_muda',
                permohonan: $permohonan,
                description: "Kurator Muda {$user->name} menetapkan jadwal pembukaan wasiat {$permohonan->nomor_permohonan} pada {$jadwalDt->translatedFormat('d F Y, H:i')} WIB di {$permohonan->tempat_pembukaan}.",
                resource: $permohonan,
                details: ['jadwal' => $jadwalDt->toIso8601String(), 'lokasi' => $permohonan->tempat_pembukaan]
            );

            $pesan = "Jadwal pembukaan wasiat {$permohonan->nomor_permohonan} berhasil ditetapkan untuk tanggal {$jadwalDt->translatedFormat('d F Y, H:i')} WIB. Berkas diteruskan ke Kurator Madya.";
        } else {
            $permohonan->update([
                'disposisi_kasi' => $validated['catatan'] ?? 'Jadwal perlu disesuaikan kembali dengan pihak Notaris/Pemohon.',
            ]);

            $pesan = "Penyesuaian jadwal untuk {$permohonan->nomor_permohonan} berhasil disimpan.";
        }

        return redirect()->route('muda.dashboard')->with('success', $pesan);
    }

    /**
     * Terbitkan dokumen Berita Acara / Surat Keterangan (kompatibilitas endpoint).
     */
    public function terbitkanDokumen(Request $request, string|int $id): RedirectResponse
    {
        $permohonan = Permohonan::findOrFail($id);
        $permohonan->update(['status' => 'proses_madya']);

        return redirect()->route('muda.dashboard')
            ->with('success', "Dokumen pengantar untuk layanan {$permohonan->nomor_permohonan} berhasil diterbitkan dan siap diproses oleh Kurator Madya.");
    }

    /**
     * Format baris tabel Penjadwalan Pembukaan.
     *
     * @return array<string, mixed>
     */
    protected function formatJadwalRow(Permohonan $item): array
    {
        $penjadwalan = $item->data_penjadwalan ?? [];
        $sla = WorkingDaySlaService::computeKasiSla($item);
        $jadwal = $item->jadwal_pembukaan;

        $jadwalTanggal = ! empty($penjadwalan['jadwal_baru_hari_tanggal'])
            ? $penjadwalan['jadwal_baru_hari_tanggal']
            : ($jadwal ? $jadwal->copy()->locale('id')->translatedFormat('l, d F Y') : 'Belum dipilih pemohon');
        $jadwalWaktu = ! empty($penjadwalan['jadwal_baru_waktu'])
            ? $penjadwalan['jadwal_baru_waktu']
            : ($jadwal ? $jadwal->format('H.i').' WIB' : 'Menunggu pilihan di kalender');

        $hasSuratKuasaDoc = $item->dokumens->where('jenis_dokumen', 'surat_kuasa_khusus')->isNotEmpty();
        $keputusan = $penjadwalan['keputusan_jadwal'] ?? null;

        if ($hasSuratKuasaDoc && ($penjadwalan['perlu_surat_kuasa'] ?? false) === true) {
            $status = 'disetujui';
            $statusLabel = 'Surat Kuasa Terunggah';
            $statusLevel = 'success';
        } elseif (($penjadwalan['perlu_surat_kuasa'] ?? null) === false) {
            $status = 'disetujui';
            $statusLabel = 'Hadir Langsung';
            $statusLevel = 'success';
        } elseif ($keputusan === 'perubahan') {
            $status = 'perubahan';
            $statusLabel = 'Perubahan Jadwal';
            $statusLevel = 'info';
        } elseif ($keputusan === 'disetujui') {
            $status = 'disetujui';
            $statusLabel = 'Jadwal Disetujui';
            $statusLevel = 'success';
        } elseif ($jadwal !== null) {
            $status = 'diajukan_pemohon';
            $statusLabel = 'Dipilih Pemohon';
            $statusLevel = 'info';
        } else {
            $status = 'menunggu_jadwal_pemohon';
            $statusLabel = 'Menunggu jadwal pemohon';
            $statusLevel = 'warning';
        }

        $wilayahVisit = $item->user?->kantor_wilayah_visit
            ?: WilayahIndonesiaService::inferWilayahVisitFromAddress($item->user?->alamat_kantor);
        $wilayahVisitLabel = WilayahIndonesiaService::wilayahVisitLabel($wilayahVisit);
        $wilayahRingkas = collect([$item->user?->kantor_kabupaten_nama, $item->user?->kantor_provinsi_nama])
            ->filter()
            ->implode(', ');

        return [
            'id' => $item->id,
            'nomor_layanan' => $item->nomor_permohonan ?: ('WST-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
            'nomor_register_pembukaan' => $item->nomor_register_pembukaan,
            'jenis_layanan' => $item->jenis_layanan === 'skhw' ? 'SKHW' : 'Wasiat Tertutup/Rahasia',
            'detail_layanan' => $item->jenis_layanan_label,
            'nama_pemohon' => $item->user?->name ?? 'Pemohon',
            'nama_pewasiat' => $item->pewasiat?->nama_lengkap ?? 'Pewasiat',
            'tanggal_masuk' => $item->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
            'jadwal_pemohon_tanggal' => $jadwalTanggal,
            'jadwal_pemohon_waktu' => $jadwalWaktu,
            'nomor_telepon' => BhpSurabayaReferenceService::maskPhone($item->user?->phone),
            'batas_sla' => $sla['batas_sla'],
            'sla_total_hari' => $sla['sla_total_hari'],
            'sla_hari_ke' => $sla['sla_hari_ke'],
            'sla_hari_tersisa' => $sla['sla_hari_tersisa'],
            'sla_level' => $sla['sla_level'],
            'lokasi' => $item->tempat_pembukaan ?: ($item->user?->alamat_kantor ?: 'Ruang Sidang Balai Harta Peninggalan Surabaya'),
            'wilayah_visit' => $wilayahVisit ?? 'dalam_jawa',
            'wilayah_visit_label' => $wilayahVisitLabel,
            'wilayah_ringkas' => $wilayahRingkas ?: ($item->user?->alamat_kantor ?: '-'),
            'status' => $status,
            'status_label' => $statusLabel,
            'status_level' => $statusLevel,
            'catatan' => $item->disposisi_kasi ?? 'Diagendakan pembukaan sampul wasiat tertutup.',
        ];
    }

    /**
     * Format baris tabel Buat Daftar Hadir.
     *
     * @return array<string, mixed>
     */
    protected function formatDaftarHadirRow(Permohonan $item): array
    {
        $row = $this->formatJadwalRow($item);
        $penjadwalan = $item->data_penjadwalan ?? [];
        $kuasaNama = $penjadwalan['surat_kuasa']['penerima_kuasa']['nama'] ?? null;

        $row['pekerjaan_pemohon'] = $item->user?->isNotaris() ? 'Notaris' : ($item->user?->pekerjaan ?: 'Notaris');
        $row['kuasa_nama'] = (($penjadwalan['perlu_surat_kuasa'] ?? false) === true && $kuasaNama) ? $kuasaNama : null;
        $row['perlu_surat_kuasa'] = $penjadwalan['perlu_surat_kuasa'] ?? null;

        return $row;
    }

    /**
     * Susun data lengkap untuk sub-halaman Persetujuan Jadwal dan Surat Kuasa.
     *
     * @return array<string, mixed>
     */
    protected function buildPersetujuanJadwalData(Permohonan $permohonan): array
    {
        $penjadwalan = $permohonan->data_penjadwalan ?? [];
        $sla = WorkingDaySlaService::computeKasiSla($permohonan);
        $jadwal = $permohonan->jadwal_pembukaan;

        $hasJadwalPemohon = $jadwal !== null;
        $jadwalDiajukanTanggal = $hasJadwalPemohon
            ? $jadwal->copy()->locale('id')->translatedFormat('l, d F Y')
            : 'Belum dipilih pemohon';
        $jadwalDiajukanWaktu = $hasJadwalPemohon
            ? $jadwal->format('H.i').' WIB'
            : '-';
        $jadwalDiajukanFull = $hasJadwalPemohon
            ? "{$jadwalDiajukanTanggal}, {$jadwalDiajukanWaktu}"
            : 'Belum dipilih pemohon';

        $jadwalBaruHariTanggal = $penjadwalan['jadwal_baru_hari_tanggal'] ?? null;
        $jadwalBaruWaktu = $penjadwalan['jadwal_baru_waktu'] ?? null;
        $jadwalBaruFull = ($jadwalBaruHariTanggal && $jadwalBaruWaktu)
            ? "{$jadwalBaruHariTanggal}, {$jadwalBaruWaktu}"
            : null;

        $jadwalEfektifFull = $jadwalBaruFull ?? $jadwalDiajukanFull;
        $earliestPemohonDateLabel = JadwalPembukaanService::earliestSelectableDate($permohonan)
            ->copy()
            ->locale('id')
            ->translatedFormat('l, d F Y');

        $dokPersetujuan = $permohonan->dokumens->firstWhere('jenis_dokumen', 'persetujuan_jadwal');
        $dokSuratKuasa = $permohonan->dokumens->firstWhere('jenis_dokumen', 'surat_kuasa_khusus');

        $selectedKuasa = $penjadwalan['surat_kuasa']['penerima_kuasa'] ?? null;
        $hasPersetujuanUpload = $dokPersetujuan !== null;
        $keputusanJadwal = $penjadwalan['keputusan_jadwal'] ?? null;
        $hasKeputusan = in_array($keputusanJadwal, ['disetujui', 'perubahan'], true);
        $perluSuratKuasa = $penjadwalan['perlu_surat_kuasa'] ?? null;
        $suratKuasaFilled = ! empty($penjadwalan['surat_kuasa']['penerima_kuasa_id']);
        $suratKuasaPrinted = ! empty($penjadwalan['surat_kuasa_printed_at']);
        $hasSuratKuasaUpload = $dokSuratKuasa !== null;

        $persetujuanSizeMb = ! empty($penjadwalan['persetujuan_jadwal_size_bytes'])
            ? number_format(((float) $penjadwalan['persetujuan_jadwal_size_bytes']) / 1048576, 2)
            : '1.20';

        $suratKuasaSizeMb = ! empty($penjadwalan['surat_kuasa_size_bytes'])
            ? number_format(((float) $penjadwalan['surat_kuasa_size_bytes']) / 1048576, 2)
            : '1.20';

        $wilayahVisit = $permohonan->user?->kantor_wilayah_visit
            ?: WilayahIndonesiaService::inferWilayahVisitFromAddress($permohonan->user?->alamat_kantor);

        return [
            'id' => $permohonan->id,
            'nomor_layanan' => $permohonan->nomor_permohonan ?: ('WST-'.str_pad((string) $permohonan->id, 5, '0', STR_PAD_LEFT)),
            'nomor_register_pembukaan' => $permohonan->nomor_register_pembukaan,
            'nama_pemohon' => $permohonan->user?->name ?? 'Pemohon',
            'nama_pewasiat' => $permohonan->pewasiat?->nama_lengkap ?? '-',
            'nomor_telepon' => $permohonan->user?->phone ?: '-',
            'nomor_telepon_masked' => BhpSurabayaReferenceService::maskPhone($permohonan->user?->phone),
            'wilayah_visit' => $wilayahVisit,
            'wilayah_visit_label' => WilayahIndonesiaService::wilayahVisitLabel($wilayahVisit),
            'kantor_wilayah_ringkas' => collect([$permohonan->user?->kantor_kabupaten_nama, $permohonan->user?->kantor_provinsi_nama])->filter()->implode(', '),
            'batas_sla' => $sla['batas_sla'],
            'sla_hari_ke' => $sla['sla_hari_ke'],
            'sla_hari_tersisa' => $sla['sla_hari_tersisa'],
            'sla_total_hari' => $sla['sla_total_hari'],
            'sla_level' => $sla['sla_level'],
            'has_jadwal_pemohon' => $hasJadwalPemohon,
            'earliest_pemohon_date_label' => $earliestPemohonDateLabel,
            'jadwal_diajukan_tanggal' => $jadwalDiajukanTanggal,
            'jadwal_diajukan_waktu' => $jadwalDiajukanWaktu,
            'jadwal_diajukan_full' => $jadwalDiajukanFull,
            'jadwal_baru_hari_tanggal' => $jadwalBaruHariTanggal,
            'jadwal_baru_waktu' => $jadwalBaruWaktu,
            'jadwal_baru_full' => $jadwalBaruFull,
            'jadwal_efektif_full' => $jadwalEfektifFull,
            'catatan_kesepakatan' => $penjadwalan['catatan_kesepakatan'] ?? null,
            'lokasi' => $permohonan->tempat_pembukaan ?: ($permohonan->user?->alamat_kantor ?: 'Ruang Sidang Balai Harta Peninggalan Surabaya'),
            'has_persetujuan_upload' => $hasPersetujuanUpload,
            'persetujuan_file_name' => $penjadwalan['persetujuan_jadwal_original_name'] ?? ($dokPersetujuan ? basename($dokPersetujuan->file_path) : null),
            'persetujuan_file_size_mb' => $persetujuanSizeMb,
            'persetujuan_file_url' => $dokPersetujuan ? route('secure.dokumen.show', $dokPersetujuan->id) : null,
            'keputusan_jadwal' => $keputusanJadwal,
            'has_keputusan' => $hasKeputusan,
            'perlu_surat_kuasa' => $perluSuratKuasa,
            'surat_kuasa_filled' => $suratKuasaFilled,
            'surat_kuasa_printed' => $suratKuasaPrinted,
            'has_surat_kuasa_upload' => $hasSuratKuasaUpload,
            'surat_kuasa_file_name' => $penjadwalan['surat_kuasa_original_name'] ?? ($dokSuratKuasa ? basename($dokSuratKuasa->file_path) : null),
            'surat_kuasa_file_size_mb' => $suratKuasaSizeMb,
            'surat_kuasa_file_url' => $dokSuratKuasa ? route('secure.dokumen.show', $dokSuratKuasa->id) : null,
            'selected_kuasa' => $selectedKuasa,
        ];
    }

    /**
     * Format data Permohonan ke array pratinjau Cek Verifikasi.
     *
     * @return array<string, mixed>
     */
    protected function formatLayananData(Permohonan $permohonan): array
    {
        $dokumenList = $this->mapDokumenList($permohonan);
        $sla = WorkingDaySlaService::computeKasiSla($permohonan);
        $pewasiat = $permohonan->pewasiat;

        $ahliWarisPreview = [];
        if ($pewasiat) {
            foreach ($pewasiat->pasangans as $pasangan) {
                $ahliWarisPreview[] = [
                    'nama' => $pasangan->nama_lengkap,
                    'hubungan' => $pasangan->jenis_kelamin === 'L' ? 'Suami' : 'Istri',
                    'nik' => BhpSurabayaReferenceService::maskNik($pasangan->nik),
                ];
            }
            foreach ($pewasiat->ahliWaris as $anak) {
                $ahliWarisPreview[] = [
                    'nama' => $anak->nama_lengkap,
                    'hubungan' => 'Anak Kandung',
                    'nik' => BhpSurabayaReferenceService::maskNik($anak->nik),
                ];
            }
        }

        return [
            'id' => $permohonan->id,
            'nomor_layanan' => $permohonan->nomor_permohonan ?: ('WST-'.str_pad((string) $permohonan->id, 5, '0', STR_PAD_LEFT)),
            'nomor_register_pembukaan' => $permohonan->nomor_register_pembukaan,
            'jenis_layanan' => $permohonan->jenis_layanan_label,
            'detail_layanan' => 'Pembukaan Wasiat Tertutup',
            'nama_pemohon' => $permohonan->user?->name ?? 'Pemohon',
            'pemohon_initials' => BhpSurabayaReferenceService::initials($permohonan->user?->name),
            'kapasitas_pengajuan' => $permohonan->user?->isNotaris() ? 'Notaris Pemohon' : ($permohonan->user?->pekerjaan ?: 'Pemohon'),
            'nik' => BhpSurabayaReferenceService::maskNik($permohonan->user?->nik),
            'email' => $permohonan->user?->email ?? '-',
            'nomor_telepon' => BhpSurabayaReferenceService::maskPhone($permohonan->user?->phone),
            'alamat_domisili' => $permohonan->user?->alamat_domisili ?? ($permohonan->user?->alamat_kantor ?? '-'),
            'nama_pewasiat' => $pewasiat?->nama_lengkap ?? 'Pewasiat',
            'nomor_akta_penyimpanan' => $pewasiat?->nomor_akta_penyimpanan ?? '-',
            'tanggal_akta_penyimpanan' => $pewasiat?->tanggal_akta_penyimpanan?->translatedFormat('d M Y') ?? '-',
            'nama_notaris' => $pewasiat?->nama_notaris ?? '-',
            'kedudukan_notaris' => $pewasiat?->kedudukan_notaris ?? '-',
            'nomor_surat_dpw' => $pewasiat?->nomor_surat_dpw ?? '-',
            'status_pencatatan' => $pewasiat?->status_pencatatan ?? 'Terdaftar',
            'ahli_waris_list' => $ahliWarisPreview,
            'tanggal_masuk' => $permohonan->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
            'tanggal_verifikasi_pertama' => $permohonan->tanggal_diverifikasi?->translatedFormat('d M Y') ?? ($permohonan->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y')),
            'waktu_masuk' => $permohonan->created_at ? 'Pukul '.$permohonan->created_at->format('H:i') : 'Pukul 10:00',
            'status_verifikasi' => $permohonan->status,
            'status_label' => $permohonan->status_label,
            'dokumen_count' => count($dokumenList),
            'dokumen_total' => max(count($dokumenList), 4),
            'tipe_badge' => 'purple',
            'petugas_pertama' => $permohonan->diverifikasi_oleh ?? 'JFKK PERTAMA',
            'catatan' => $permohonan->catatan_petugas ?? 'Verifikasi persyaratan pertama telah disetujui.',
            'dokumen_list' => $dokumenList,
            'tahap1' => VerifikasiChecklistService::formatTahap1Data($permohonan),
            'batas_sla' => $sla['batas_sla'],
            'sla_total_hari' => $sla['sla_total_hari'],
            'sla_hari_ke' => $sla['sla_hari_ke'],
            'sla_hari_tersisa' => $sla['sla_hari_tersisa'],
            'sla_level' => $sla['sla_level'],
        ];
    }

    /**
     * Map dokumen list untuk viewer.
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
        return VerifikasiChecklistService::mapDokumenList($permohonan, [
            'surat_kuasa_khusus' => 'Surat Kuasa Khusus Kepala BHP.pdf',
            'persetujuan_jadwal' => 'Surat Persetujuan Jadwal.pdf',
            'daftar_hadir' => 'Daftar Hadir Sidang.pdf',
        ]);
    }

    /**
     * Coba parse input tanggal & waktu berbahasa Indonesia menjadi Carbon instance.
     */
    protected function tryParseSchedule(string $hariTanggal, string $waktu): ?Carbon
    {
        $cleanDate = preg_replace('/^(senin|selasa|rabu|kamis|jumat|sabtu|minggu),?\s*/i', '', trim($hariTanggal));
        $monthMap = [
            'januari' => 'January', 'jan' => 'Jan',
            'februari' => 'February', 'feb' => 'Feb',
            'maret' => 'March', 'mar' => 'Mar',
            'april' => 'April', 'apr' => 'Apr',
            'mei' => 'May',
            'juni' => 'June', 'jun' => 'Jun',
            'juli' => 'July', 'jul' => 'Jul',
            'agustus' => 'August', 'agu' => 'Aug', 'ags' => 'Aug',
            'september' => 'September', 'sep' => 'Sep',
            'oktober' => 'October', 'okt' => 'Oct',
            'november' => 'November', 'nov' => 'Nov',
            'desember' => 'December', 'des' => 'Dec',
        ];
        $normalizedDate = str_ireplace(array_keys($monthMap), array_values($monthMap), (string) $cleanDate);

        $cleanTime = str_ireplace(['wib', 'wita', 'wit', '.'], ['', '', '', ':'], trim($waktu));
        $cleanTime = trim($cleanTime) ?: '10:00';

        try {
            return Carbon::parse(trim("{$normalizedDate} {$cleanTime}"));
        } catch (\Throwable) {
            return null;
        }
    }
}
