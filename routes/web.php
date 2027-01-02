<?php

use App\Http\Controllers\Admin\UserVerificationController;
use App\Http\Controllers\Bendahara\BendaharaPnbpController;
use App\Http\Controllers\Kasi\KasiDashboardController;
use App\Http\Controllers\Kasubbag\KasubbagMonitoringController;
use App\Http\Controllers\Kepala\KepalaDashboardController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\Madya\MadyaDashboardController;
use App\Http\Controllers\Muda\MudaDashboardController;
use App\Http\Controllers\NotificationInboxController;
use App\Http\Controllers\PermohonanWasiatController;
use App\Http\Controllers\Petugas\PetugasDashboardController;
use App\Http\Controllers\Petugas\PetugasGatewayController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SecureDocumentController;
use App\Http\Controllers\SidangRoomController;
use App\Http\Controllers\WilayahController;
use App\Models\Permohonan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::prefix('ajax/wilayah')->name('ajax.wilayah.')->group(function () {
    Route::get('/provinsi', [WilayahController::class, 'provinsi'])->name('provinsi');
    Route::get('/kabupaten/{provinsiKode}', [WilayahController::class, 'kabupaten'])->name('kabupaten');
});

Route::get('/dashboard', function () {
    if (auth()->user()->isMasterAdmin()) {
        return redirect()->route('admin.verifikasi.index');
    }

    if (auth()->user()->isKepalaBhp()) {
        return redirect()->route('kepala.dashboard');
    }

    if (auth()->user()->isKasi()) {
        return redirect()->route('kasi.dashboard');
    }

    if (auth()->user()->isKasubbag()) {
        return redirect()->route('kasubbag.monitoring.index');
    }

    if (auth()->user()->isBendahara()) {
        return redirect()->route('bendahara.verifikasi.index');
    }

    if (auth()->user()->isKuratorMadya()) {
        return redirect()->route('madya.dashboard');
    }

    if (auth()->user()->isKuratorMuda()) {
        return redirect()->route('muda.dashboard');
    }

    if (auth()->user()->isPetugas()) {
        return redirect()->route('petugas.dashboard');
    }

    $user = auth()->user();
    $userPermohonans = Permohonan::with(['pewasiat', 'voucher', 'sidangRoom'])
        ->where('user_id', $user->id)
        ->latest()
        ->get();

    $stats = [
        'total' => $userPermohonans->count(),
        'verifikasi' => $userPermohonans->whereIn('status', ['menunggu_verifikasi', 'disetujui_pertama', 'proses_muda', 'proses_madya'])->count(),
        'voucher' => $userPermohonans->where('status', 'menunggu_voucher')->count(),
        'siap' => $userPermohonans->where('status', 'selesai')->count(),
    ];

    $permohonanPerluTindakan = $userPermohonans->first(fn ($p) => in_array($p->status, ['menunggu_voucher', 'revisi']));
    $permohonanPerluJadwal = $userPermohonans->first(fn (Permohonan $p) => $p->canPemohonChooseSchedule() && $p->jadwal_pembukaan === null);
    $permohonanSidangAktif = $userPermohonans->first(fn (Permohonan $p) => ($p->jadwal_pembukaan !== null || $p->sidangRoom?->status === 'berlangsung') && in_array($p->status, ['proses_muda', 'proses_madya'], true));
    $permohonanSiapSidang = $userPermohonans->firstWhere('status', 'selesai');

    return view('dashboard', compact('userPermohonans', 'stats', 'permohonanPerluTindakan', 'permohonanPerluJadwal', 'permohonanSidangAktif', 'permohonanSiapSidang'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'role:master_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/verifikasi', [UserVerificationController::class, 'index'])->name('verifikasi.index');
    Route::get('/verifikasi/{user}', [UserVerificationController::class, 'show'])->name('verifikasi.show');
    Route::post('/verifikasi/{user}/setujui', [UserVerificationController::class, 'approve'])->name('verifikasi.approve');
    Route::post('/verifikasi/{user}/tolak', [UserVerificationController::class, 'reject'])->name('verifikasi.reject');
    Route::post('/verifikasi/{user}/ubah-status', [UserVerificationController::class, 'updateStatus'])->name('verifikasi.update-status');
    Route::post('/verifikasi/{user}/reset-mfa', [UserVerificationController::class, 'resetMfa'])->name('verifikasi.reset-mfa');
    Route::delete('/verifikasi/{user}', [UserVerificationController::class, 'destroy'])->name('verifikasi.destroy');
});

Route::middleware(['auth', 'role:petugas,kurator_pertama'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', [PetugasDashboardController::class, 'index'])->name('dashboard');
    Route::get('/history', [PetugasDashboardController::class, 'history'])->name('history');
    Route::get('/verifikasi/{id}', [PetugasDashboardController::class, 'show'])->name('verifikasi.show');
    Route::post('/verifikasi/{id}/tindak-lanjut', [PetugasDashboardController::class, 'tindakLanjut'])->name('tindak-lanjut');

    // Gateway Layanan (Proses Barcode & e-TTD, Riwayat Pengiriman)
    Route::get('/gateway', [PetugasGatewayController::class, 'index'])->name('gateway.index');
    Route::get('/gateway/riwayat', [PetugasGatewayController::class, 'riwayat'])->name('gateway.riwayat');
    Route::get('/gateway/{id}/download', [PetugasGatewayController::class, 'download'])->name('gateway.download');
    Route::post('/gateway/{id}/upload-kirim', [PetugasGatewayController::class, 'uploadKirim'])->name('gateway.upload-kirim');
});

Route::middleware(['auth', 'role:kurator_muda,muda'])->prefix('muda')->name('muda.')->group(function () {
    Route::get('/dashboard', [MudaDashboardController::class, 'index'])->name('dashboard');
    Route::get('/history', [MudaDashboardController::class, 'history'])->name('history');
    Route::get('/verifikasi/{id}', [MudaDashboardController::class, 'show'])->name('verifikasi.show');
    Route::post('/verifikasi/{id}/tindak-lanjut', [MudaDashboardController::class, 'tindakLanjut'])->name('tindak-lanjut');

    // Penjadwalan Pembukaan -> Persetujuan Jadwal & Surat Kuasa
    Route::get('/jadwal/{id}', [MudaDashboardController::class, 'persetujuanJadwalShow'])->name('jadwal.show');
    Route::post('/jadwal/{id}/upload-persetujuan', [MudaDashboardController::class, 'uploadPersetujuanJadwal'])->name('jadwal.upload-persetujuan');
    Route::post('/jadwal/{id}/keputusan', [MudaDashboardController::class, 'simpanKeputusanJadwal'])->name('jadwal.keputusan');
    Route::post('/jadwal/{id}/pilih-kuasa', [MudaDashboardController::class, 'pilihTindakLanjutKuasa'])->name('jadwal.pilih-kuasa');
    Route::get('/jadwal/{id}/surat-kuasa', [MudaDashboardController::class, 'suratKuasaShow'])->name('jadwal.surat-kuasa');
    Route::post('/jadwal/{id}/surat-kuasa', [MudaDashboardController::class, 'simpanSuratKuasa'])->name('jadwal.surat-kuasa.store');
    Route::post('/jadwal/{id}/upload-surat-kuasa', [MudaDashboardController::class, 'uploadSuratKuasa'])->name('jadwal.upload-surat-kuasa');
    Route::post('/jadwal/{id}/lanjut-penerbitan', [MudaDashboardController::class, 'lanjutPenerbitan'])->name('jadwal.lanjut-penerbitan');

    // Buat Daftar Hadir
    Route::get('/daftar-hadir/{id}', [MudaDashboardController::class, 'daftarHadirShow'])->name('daftar-hadir.show');

    // Endpoint kompatibilitas tindak lanjut jadwal & penerbitan
    Route::post('/jadwal/{id}/tindak-lanjut', [MudaDashboardController::class, 'tindakLanjutJadwal'])->name('jadwal.tindak-lanjut');
    Route::post('/dokumen/{id}/terbitkan', [MudaDashboardController::class, 'terbitkanDokumen'])->name('dokumen.terbitkan');
});

Route::middleware(['auth', 'role:kurator_madya,madya'])->prefix('madya')->name('madya.')->group(function () {
    Route::get('/dashboard', [MadyaDashboardController::class, 'index'])->name('dashboard');
    Route::get('/history', [MadyaDashboardController::class, 'history'])->name('history');
    Route::get('/verifikasi/{id}', [MadyaDashboardController::class, 'show'])->name('verifikasi.show');
    Route::post('/verifikasi/{id}/tindak-lanjut', [MadyaDashboardController::class, 'tindakLanjut'])->name('tindak-lanjut');

    // Buat & Reviu Berita Acara dengan OTP
    Route::get('/layanan/{id}/buat-ba', [MadyaDashboardController::class, 'buatBaPage'])->name('layanan.buat-ba.page');
    Route::post('/layanan/{id}/kode-persetujuan', [MadyaDashboardController::class, 'requestKodePersetujuan'])->name('layanan.kode-persetujuan');
    Route::post('/layanan/{id}/verifikasi-kode', [MadyaDashboardController::class, 'verifikasiKodePersetujuan'])->name('layanan.verifikasi-kode');
    Route::post('/layanan/{id}/buat-ba', [MadyaDashboardController::class, 'buatBa'])->name('layanan.buat-ba');

    // Cetak Dokumen 2 Salinan
    Route::get('/layanan/{id}/cetak', [MadyaDashboardController::class, 'cetakPage'])->name('layanan.cetak.page');
    Route::post('/layanan/{id}/cetak-dokumen', [MadyaDashboardController::class, 'cetakDokumen'])->name('layanan.cetak-dokumen');

    // Pengelolaan & Unggah 6 Berkas Dokumen Sidang + Rekaman Video Sidang
    Route::get('/layanan/{id}/upload', [MadyaDashboardController::class, 'uploadPage'])->name('layanan.upload.page');
    Route::post('/layanan/{id}/upload-dokumen', [MadyaDashboardController::class, 'uploadDokumen'])->name('layanan.upload-dokumen');
    Route::delete('/dokumen/{id}', [MadyaDashboardController::class, 'deleteDokumen'])->name('dokumen.delete');
    Route::delete('/rekaman-sidang/{recording}', [SidangRoomController::class, 'deleteRecording'])->name('sidang-recording.delete');
    Route::post('/layanan/{id}/toggle-kunci-dokumen', [MadyaDashboardController::class, 'toggleKunciDokumen'])->name('layanan.toggle-kunci');

    // Selesaikan & Arsipkan / Aktifkan Kembali
    Route::post('/layanan/{id}/arsipkan', [MadyaDashboardController::class, 'arsipkan'])->name('layanan.arsipkan');
    Route::post('/layanan/{id}/aktifkan', [MadyaDashboardController::class, 'aktifkan'])->name('layanan.aktifkan');
});

Route::middleware(['auth', 'role:kasi,kepala_seksi'])->prefix('kasi')->name('kasi.')->group(function () {
    Route::get('/dashboard', [KasiDashboardController::class, 'index'])->name('dashboard');
    Route::get('/history', [KasiDashboardController::class, 'history'])->name('history');
    Route::post('/disposisi/{id}', [KasiDashboardController::class, 'disposisi'])->name('disposisi');
    Route::post('/tindak-lanjut/{id}', [KasiDashboardController::class, 'tindakLanjut'])->name('tindak-lanjut');
});

Route::middleware(['auth', 'role:kasubbag'])->prefix('kasubbag')->name('kasubbag.')->group(function () {
    Route::get('/monitoring', [KasubbagMonitoringController::class, 'index'])->name('monitoring.index');
    Route::post('/monitoring/{auditLog}/peringatan', [KasubbagMonitoringController::class, 'sendAlert'])->name('monitoring.alert');
});

Route::middleware(['auth', 'role:kepala_bhp,kepala_balai'])->prefix('kepala')->name('kepala.')->group(function () {
    Route::get('/dashboard', [KepalaDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tindak-lanjut', [KepalaDashboardController::class, 'tindakLanjut'])->name('tindak-lanjut');
    Route::post('/tindak-lanjut/{id}', [KepalaDashboardController::class, 'simpanTindakLanjut'])->name('tindak-lanjut.store');
    Route::post('/tindak-lanjut/{id}/setujui', [KepalaDashboardController::class, 'setujuiDokumen'])->name('tindak-lanjut.setujui');
    Route::get('/history', [KepalaDashboardController::class, 'history'])->name('history');
});

Route::middleware(['auth', 'role:bendahara,bendahara_penerimaan'])->prefix('bendahara')->name('bendahara.')->group(function () {
    Route::get('/verifikasi-pnbp', [BendaharaPnbpController::class, 'index'])->name('verifikasi.index');
    Route::post('/verifikasi-pnbp/{id}/tindak-lanjut', [BendaharaPnbpController::class, 'tindakLanjut'])->name('verifikasi.tindak-lanjut');
    Route::post('/verifikasi-pnbp/{id}/reminder', [BendaharaPnbpController::class, 'sendReminder'])->name('verifikasi.reminder');
    Route::get('/riwayat-pnbp', [BendaharaPnbpController::class, 'history'])->name('history.index');
    Route::get('/riwayat-pnbp/export', [BendaharaPnbpController::class, 'export'])->name('history.export');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifikasi', [NotificationInboxController::class, 'index'])->name('notifications.index');
    Route::get('/inbox', [NotificationInboxController::class, 'index'])->name('inbox.index');
    Route::post('/notifikasi/dibaca-semua', [NotificationInboxController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/dibaca', [NotificationInboxController::class, 'markAsRead'])->name('notifications.read');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/manual-guide', 'manual-guide')->name('manual-guide');

    Route::get('/permohonan', [PermohonanWasiatController::class, 'index'])->name('permohonan.index');
    Route::get('/permohonan/buat', [PermohonanWasiatController::class, 'create'])->name('permohonan.create');
    Route::post('/permohonan/buat', [PermohonanWasiatController::class, 'store'])->name('permohonan.store');
    Route::get('/permohonan/{permohonan}/tahap-2', [PermohonanWasiatController::class, 'tahap2'])->name('permohonan.tahap2');
    Route::post('/permohonan/{permohonan}/tahap-2', [PermohonanWasiatController::class, 'storeTahap2'])->name('permohonan.tahap2.store');
    Route::get('/permohonan/{permohonan}/tahap-3', [PermohonanWasiatController::class, 'tahap3'])->name('permohonan.tahap3');
    Route::post('/permohonan/{permohonan}/tahap-3', [PermohonanWasiatController::class, 'storeTahap3'])->name('permohonan.tahap3.store');
    Route::get('/permohonan/{permohonan}/tahap-4', [PermohonanWasiatController::class, 'tahap4'])->name('permohonan.tahap4');
    Route::post('/permohonan/{permohonan}/tahap-4', [PermohonanWasiatController::class, 'storeTahap4'])->name('permohonan.tahap4.store');
    Route::get('/permohonan/{permohonan}/revisi', [PermohonanWasiatController::class, 'revisi'])->name('permohonan.revisi');
    Route::post('/permohonan/{permohonan}/revisi', [PermohonanWasiatController::class, 'storeRevisi'])->name('permohonan.revisi.store');
    Route::get('/permohonan/{permohonan}/unduh-dokumen', [PermohonanWasiatController::class, 'unduhDokumen'])->name('permohonan.unduh-dokumen');
    Route::post('/permohonan/{permohonan}/bukti-bayar', [PermohonanWasiatController::class, 'uploadBuktiBayar'])->name('permohonan.bukti-bayar');
    Route::get('/permohonan/{permohonan}/jadwal', [PermohonanWasiatController::class, 'jadwal'])->name('permohonan.jadwal');
    Route::post('/permohonan/{permohonan}/jadwal', [PermohonanWasiatController::class, 'storeJadwal'])->name('permohonan.jadwal.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/layanan/{slug}', [LayananController::class, 'show'])->name('layanan.pengembangan');

    // Secure Document Delivery Routes (Private Storage Streaming & Protected Downloads)
    Route::prefix('secure')->name('secure.')->group(function () {
        Route::get('/dokumen/{id}', [SecureDocumentController::class, 'showDokumen'])->name('dokumen.show');
        Route::get('/dokumen/{id}/download', [SecureDocumentController::class, 'downloadDokumen'])->name('dokumen.download');
        Route::get('/voucher/{id}', [SecureDocumentController::class, 'showVoucher'])->name('voucher.show');
        Route::get('/user-dokumen/{userId}/{type}', [SecureDocumentController::class, 'showUserDokumen'])->name('user-dokumen.show');
        Route::get('/sidang-recording/{recording}', [SidangRoomController::class, 'streamRecording'])->name('sidang-recording.stream');
        Route::get('/sidang-recording/{recording}/download', [SidangRoomController::class, 'downloadRecording'])->name('sidang-recording.download');
    });

    // Ruang Sidang Virtual Built-In (WebRTC + Perekaman Server)
    Route::get('/sidang/permohonan/{permohonan}', [SidangRoomController::class, 'show'])->name('sidang.room');
    Route::post('/sidang/rooms/{room}/guest-link', [SidangRoomController::class, 'manageGuestLink'])->name('sidang.api.guest-link');
    Route::post('/sidang/rooms/{room}/end', [SidangRoomController::class, 'endRoom'])->name('sidang.api.end');
    Route::post('/sidang/rooms/{room}/reopen', [SidangRoomController::class, 'reopenRoom'])->name('sidang.api.reopen');
    Route::post('/sidang/rooms/{room}/recordings/start', [SidangRoomController::class, 'startRecording'])->name('sidang.recordings.start');
    Route::post('/sidang/rooms/{room}/recordings/{recording}/chunk', [SidangRoomController::class, 'appendRecordingChunk'])->name('sidang.recordings.chunk');
    Route::post('/sidang/rooms/{room}/recordings/{recording}/finish', [SidangRoomController::class, 'finishRecording'])->name('sidang.recordings.finish');
});

// Link Tamu Ruang Sidang (Saksi / Ahli Waris tanpa login) + Signaling API bersama (auth atau sesi tamu terotorisasi)
Route::get('/sidang/tamu/{token}', [SidangRoomController::class, 'guestShow'])->name('sidang.guest.show');
Route::post('/sidang/tamu/{token}', [SidangRoomController::class, 'guestEnter'])->middleware('throttle:20,1')->name('sidang.guest.enter');
Route::post('/sidang/rooms/{room}/join', [SidangRoomController::class, 'join'])->name('sidang.api.join');
Route::post('/sidang/rooms/{room}/poll', [SidangRoomController::class, 'poll'])->name('sidang.api.poll');
Route::post('/sidang/rooms/{room}/signal', [SidangRoomController::class, 'sendSignal'])->name('sidang.api.signal');
Route::post('/sidang/rooms/{room}/leave', [SidangRoomController::class, 'leave'])->name('sidang.api.leave');

require __DIR__.'/auth.php';
