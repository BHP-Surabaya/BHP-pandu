<?php

namespace App\Services;

use App\Models\AuditLog;

class ActivityDescription
{
    public static function actionLabel(AuditLog $log): string
    {
        return match ($log->action) {
            'activity.view' => 'Melihat menu',
            'activity.action' => 'Menjalankan proses',
            'security.login_failed' => 'Percobaan masuk gagal',
            'security.access_attempt' => 'Percobaan akses',
            'security.alert_sent' => 'Peringatan admin',
            default => 'Aktivitas layanan',
        };
    }

    public static function forLog(AuditLog $log): string
    {
        $details = $log->details ?? [];
        $route = $details['route'] ?? null;

        if ($log->action === 'security.access_attempt') {
            $reason = self::suspiciousReason($log) ?? 'Percobaan akses tanpa sesi akun yang dikenali';

            return "{$reason}; akun yang mencoba akses tidak dapat dipastikan.";
        }

        if (! in_array($log->action, ['activity.view', 'activity.action', 'security.login_failed'], true)) {
            return $log->description;
        }

        if ($log->action === 'security.login_failed') {
            $targetName = $log->getRelation('targetUser')?->name;

            return $targetName
                ? "Percobaan masuk ke akun {$targetName} tidak berhasil."
                : 'Percobaan masuk tidak berhasil; akun tujuan tidak ditemukan.';
        }

        if ($route === 'login' || ($details['path'] ?? null) === '/login') {
            return 'Berhasil masuk ke akun.';
        }

        if ($route === 'logout' || ($details['path'] ?? null) === '/logout') {
            return 'Keluar dari akun.';
        }

        $area = self::areaLabel($route, $details['path'] ?? null);
        $status = (int) ($details['status'] ?? 200);

        if ($status === 404) {
            return "Halaman atau data yang dicari pada {$area} tidak ditemukan.";
        }

        if ($status === 403) {
            return "Percobaan membuka {$area} ditolak karena akun tidak memiliki akses.";
        }

        if ($status === 429) {
            return "Akses ke {$area} dibatasi karena terlalu banyak percobaan.";
        }

        if ($status === 419) {
            return "Permintaan pada {$area} tidak dapat diproses karena sesi sudah berakhir.";
        }

        if ($status === 422) {
            return "Data pada {$area} belum sesuai atau masih perlu dilengkapi.";
        }

        if ($status >= 500) {
            return "Terjadi kendala sistem saat akun mengakses {$area}.";
        }

        $knownDescriptions = [
            'dashboard' => 'Membuka halaman utama akun.',
            'manual-guide' => 'Membuka panduan penggunaan aplikasi.',
            'admin.verifikasi.index' => 'Melihat daftar akun dan antrean verifikasi.',
            'admin.verifikasi.show' => 'Memeriksa detail dan berkas akun.',
            'admin.verifikasi.approve' => 'Menyetujui pengajuan verifikasi akun.',
            'admin.verifikasi.reject' => 'Menolak pengajuan verifikasi akun.',
            'admin.verifikasi.update-status' => 'Mengubah status akun pengguna.',
            'admin.verifikasi.reset-mfa' => 'Mereset MFA Google Authenticator pengguna.',
            'admin.verifikasi.destroy' => 'Menghapus akun pengguna.',
            'kasubbag.monitoring.index' => 'Membuka dashboard monitoring seluruh layanan.',
            'kasubbag.monitoring.alert' => 'Mengirim peringatan aktivitas ke akun terkait.',
            'notifications.index' => 'Membuka notifikasi akun.',
            'notifications.read' => 'Menandai notifikasi sebagai sudah dibaca.',
            'profile.edit' => 'Membuka profil akun.',
            'profile.update' => 'Memperbarui informasi profil akun.',
            'profile.destroy' => 'Menghapus akun sendiri.',
            'password.update' => 'Mengubah kata sandi akun.',
            'two-factor.recovery.send' => 'Meminta tautan reset MFA Google Authenticator via email.',
            'two-factor.recovery.show' => 'Membuka halaman konfirmasi reset MFA Google Authenticator.',
            'two-factor.recovery.confirm' => 'Mengonfirmasi reset MFA Google Authenticator.',
            'permohonan.index' => 'Melihat daftar permohonan layanan.',
            'permohonan.create' => 'Membuka formulir permohonan layanan.',
            'permohonan.store' => 'Mengirim permohonan layanan baru.',
            'permohonan.tahap2' => 'Membuka tahap unggah dokumen persyaratan.',
            'permohonan.tahap2.store' => 'Menyimpan dokumen persyaratan permohonan.',
            'permohonan.tahap3' => 'Membuka tahap pembayaran dan voucher.',
            'permohonan.tahap3.store' => 'Menyimpan informasi voucher pembayaran.',
            'permohonan.tahap4' => 'Memeriksa ringkasan permohonan sebelum dikirim.',
            'permohonan.tahap4.store' => 'Mengirim permohonan untuk diproses.',
            'permohonan.bukti-bayar' => 'Mengunggah bukti pembayaran permohonan.',
            'permohonan.jadwal' => 'Membuka kalender pemilihan jadwal pembukaan wasiat.',
            'permohonan.jadwal.store' => 'Menyimpan pilihan jadwal pembukaan wasiat.',
            'layanan.pengembangan' => 'Membuka informasi persyaratan layanan.',
            'bendahara.verifikasi.index' => 'Melihat antrean verifikasi pembayaran PNBP.',
            'bendahara.verifikasi.tindak-lanjut' => 'Memproses verifikasi pembayaran PNBP.',
            'bendahara.verifikasi.reminder' => 'Mengirim pengingat pembayaran PNBP.',
            'bendahara.history.index' => 'Melihat riwayat pemeriksaan pembayaran.',
            'bendahara.history.export' => 'Mengunduh laporan riwayat pembayaran.',
            'petugas.dashboard' => 'Membuka daftar tugas petugas.',
            'petugas.history' => 'Melihat riwayat penanganan tugas.',
            'petugas.verifikasi.show' => 'Memeriksa detail berkas permohonan.',
            'petugas.tindak-lanjut' => 'Memproses tindak lanjut berkas layanan.',
            'petugas.gateway.index' => 'Melihat daftar dokumen pada gateway layanan.',
            'petugas.gateway.riwayat' => 'Melihat riwayat pengiriman dokumen.',
            'petugas.gateway.download' => 'Mengunduh dokumen dari gateway layanan.',
            'petugas.gateway.upload-kirim' => 'Mengirim dokumen melalui gateway layanan.',
            'muda.dashboard' => 'Membuka antrean tugas Kurator Muda.',
            'muda.history' => 'Melihat riwayat penanganan Kurator Muda.',
            'muda.verifikasi.show' => 'Memeriksa detail permohonan pada tahap Kurator Muda.',
            'muda.tindak-lanjut' => 'Memproses pemeriksaan permohonan sebagai Kurator Muda.',
            'muda.jadwal.show' => 'Membuka halaman persetujuan jadwal pembukaan wasiat.',
            'muda.jadwal.upload-persetujuan' => 'Mengunggah lembar persetujuan jadwal pembukaan wasiat.',
            'muda.jadwal.keputusan' => 'Menyimpan keputusan persetujuan jadwal pembukaan wasiat.',
            'muda.jadwal.pilih-kuasa' => 'Menentukan kebutuhan surat kuasa pembukaan wasiat.',
            'muda.jadwal.surat-kuasa' => 'Membuka formulir surat kuasa pembukaan wasiat.',
            'muda.jadwal.surat-kuasa.store' => 'Menyimpan rincian surat kuasa pembukaan wasiat.',
            'muda.jadwal.upload-surat-kuasa' => 'Mengunggah pindaian surat kuasa bertandatangan.',
            'muda.jadwal.lanjut-penerbitan' => 'Melanjutkan penjadwalan ke tahap daftar hadir.',
            'muda.daftar-hadir.show' => 'Membuka daftar hadir sidang pembukaan wasiat.',
            'muda.jadwal.tindak-lanjut' => 'Memperbarui jadwal layanan.',
            'muda.dokumen.terbitkan' => 'Menerbitkan dokumen layanan.',
            'madya.dashboard' => 'Membuka antrean tugas Kurator Madya.',
            'madya.history' => 'Melihat riwayat penanganan Kurator Madya.',
            'madya.verifikasi.show' => 'Memeriksa detail permohonan pada tahap Kurator Madya.',
            'madya.tindak-lanjut' => 'Memproses pemeriksaan permohonan sebagai Kurator Madya.',
            'madya.layanan.buat-ba.page' => 'Membuka formulir pembuatan berita acara.',
            'madya.layanan.kode-persetujuan' => 'Meminta kode persetujuan berita acara.',
            'madya.layanan.verifikasi-kode' => 'Memverifikasi kode persetujuan berita acara.',
            'madya.layanan.buat-ba' => 'Menyimpan berita acara layanan.',
            'madya.layanan.cetak.page' => 'Membuka halaman pencetakan dokumen layanan.',
            'madya.layanan.cetak-dokumen' => 'Mencatat pencetakan dokumen layanan.',
            'madya.layanan.upload.page' => 'Membuka pengelolaan dokumen sidang.',
            'madya.layanan.upload-dokumen' => 'Mengunggah dokumen sidang.',
            'madya.dokumen.delete' => 'Menghapus dokumen sidang.',
            'madya.sidang-recording.delete' => 'Menghapus rekaman video sidang.',
            'madya.layanan.toggle-kunci' => 'Mengubah penguncian dokumen sidang.',
            'madya.layanan.arsipkan' => 'Mengarsipkan layanan yang selesai.',
            'madya.layanan.aktifkan' => 'Mengaktifkan kembali layanan.',
            'kasi.dashboard' => 'Membuka antrean kerja Kepala Seksi.',
            'kasi.history' => 'Melihat riwayat tindak lanjut Kepala Seksi.',
            'kepala.dashboard' => 'Melihat ringkasan layanan Kepala BHP.',
            'kepala.tindak-lanjut' => 'Melihat daftar layanan yang memerlukan arahan Kepala BHP.',
            'kepala.tindak-lanjut.store' => 'Menyimpan arahan tindak lanjut layanan.',
            'kepala.tindak-lanjut.setujui' => 'Menyetujui dokumen pada tahap Kepala BHP.',
            'kepala.history' => 'Melihat riwayat pemantauan Kepala BHP.',
            'kasi.disposisi' => 'Mendisposisikan permohonan ke petugas.',
            'kasi.tindak-lanjut' => 'Memproses tindak lanjut Kepala Seksi.',
            'secure.dokumen.show' => 'Melihat dokumen persyaratan layanan.',
            'secure.dokumen.download' => 'Mengunduh dokumen persyaratan layanan.',
            'secure.voucher.show' => 'Melihat bukti pembayaran layanan.',
            'secure.user-dokumen.show' => 'Melihat dokumen legalitas akun.',
            'secure.sidang-recording.stream' => 'Memutar rekaman video sidang.',
            'secure.sidang-recording.download' => 'Mengunduh rekaman video sidang.',
            'sidang.room' => 'Membuka ruang sidang virtual.',
            'sidang.api.guest-link' => 'Mengelola tautan tamu ruang sidang virtual.',
            'sidang.api.end' => 'Mengakhiri sesi ruang sidang virtual.',
            'sidang.api.reopen' => 'Membuka kembali sesi ruang sidang virtual.',
            'sidang.recordings.start' => 'Memulai perekaman video ruang sidang.',
            'sidang.recordings.finish' => 'Menyimpan rekaman video ruang sidang.',
        ];

        if (isset($knownDescriptions[$route])) {
            return $knownDescriptions[$route];
        }

        $method = strtoupper((string) ($details['method'] ?? 'GET'));

        $verb = match ($method) {
            'GET', 'HEAD' => 'Membuka',
            'POST' => 'Mengirim atau memproses data pada',
            'PUT', 'PATCH' => 'Memperbarui data pada',
            'DELETE' => 'Menghapus data pada',
            default => 'Mengakses',
        };

        return "{$verb} {$area}.";
    }

    public static function suspiciousReason(AuditLog $log): ?string
    {
        $details = $log->details ?? [];

        if ($log->action === 'security.login_failed') {
            return 'Percobaan masuk gagal';
        }

        $status = (int) ($details['status'] ?? 0);

        return match (true) {
            $status === 401 => 'Akses memerlukan login yang sah',
            $status === 403 => 'Percobaan akses ditolak',
            $status === 429 => 'Percobaan berulang dibatasi sistem',
            default => null,
        };
    }

    private static function areaLabel(?string $route, ?string $path): string
    {
        $firstSegment = explode('.', (string) $route)[0] ?? '';
        $labels = [
            'admin' => 'manajemen akun',
            'kasubbag' => 'monitoring layanan',
            'permohonan' => 'permohonan layanan',
            'petugas' => 'menu petugas',
            'muda' => 'menu Kurator Muda',
            'madya' => 'menu Kurator Madya',
            'kasi' => 'menu Kepala Seksi',
            'kepala' => 'menu Kepala BHP',
            'bendahara' => 'menu Bendahara',
            'profile' => 'profil akun',
            'secure' => 'dokumen layanan',
            'layanan' => 'informasi layanan',
            'auth' => 'keamanan akun',
            'verification' => 'verifikasi alamat email',
            'password' => 'pengaturan kata sandi',
            'notifications' => 'notifikasi akun',
        ];

        if (isset($labels[$firstSegment])) {
            return $labels[$firstSegment];
        }

        if ($firstSegment !== '') {
            return str_replace('_', ' ', $firstSegment);
        }

        return trim(str_replace('/', ' ', (string) $path)) ?: 'aplikasi';
    }
}
