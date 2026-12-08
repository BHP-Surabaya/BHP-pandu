<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeInterface;

class BhpSurabayaReferenceService
{
    /**
     * Data resmi Kepala Balai Harta Peninggalan Surabaya sebagai Pemberi Kuasa.
     *
     * @return array{
     *     nama: string,
     *     nik: string,
     *     ttl: string,
     *     jenis_kelamin: string,
     *     warga_negara: string,
     *     alamat: string,
     *     pekerjaan: string,
     *     jabatan: string,
     *     sk_pengangkatan: string
     * }
     */
    public static function kepalaBhp(): array
    {
        return [
            'nama' => 'Hendra Andy Satya Gurning',
            'nik' => '3276112905750001',
            'ttl' => 'Medan, 29-05-1975',
            'jenis_kelamin' => 'Laki-laki',
            'warga_negara' => 'Indonesia',
            'alamat' => 'Taman Serua Blok D2 No. 3, Bojongsari, Kota Depok',
            'pekerjaan' => 'PNS',
            'jabatan' => 'Kepala Balai Harta Peninggalan Surabaya',
            'sk_pengangkatan' => 'SEK-53.KP.03.03 Tahun 2022 tanggal 9 Desember 2022',
        ];
    }

    /**
     * Daftar pegawai resmi BHP Surabaya yang dapat ditunjuk sebagai Penerima Kuasa.
     *
     * @return list<array{
     *     id: string,
     *     nama: string,
     *     nip: string,
     *     nik: string,
     *     ttl: string,
     *     jenis_kelamin: string,
     *     warga_negara: string,
     *     alamat: string,
     *     pekerjaan: string,
     *     jabatan: string
     * }>
     */
    public static function pegawaiPenerimaKuasa(): array
    {
        return [
            [
                'id' => 'yaffed-septian-bernada',
                'nama' => 'Yaffed Septian Bernada',
                'nip' => '199108152015031002',
                'nik' => '3515181508910003',
                'ttl' => 'Surabaya, 15-08-1991',
                'jenis_kelamin' => 'Laki-laki',
                'warga_negara' => 'Indonesia',
                'alamat' => 'Jl. Raya Waru Permai Blok C-14, Waru, Sidoarjo',
                'pekerjaan' => 'PNS',
                'jabatan' => 'Kurator Keperdataan Ahli Muda',
            ],
            [
                'id' => 'andi-pratama',
                'nama' => 'Andi Pratama, S.H.',
                'nip' => '198705122010011004',
                'nik' => '3578041205870001',
                'ttl' => 'Sidoarjo, 12-05-1987',
                'jenis_kelamin' => 'Laki-laki',
                'warga_negara' => 'Indonesia',
                'alamat' => 'Perum Taman Pinang Indah Blok B-07, Sidoarjo',
                'pekerjaan' => 'PNS',
                'jabatan' => 'Penata Tk. I / Fungsional Muda',
            ],
            [
                'id' => 'rina-kusumawardani',
                'nama' => 'Rina Kusumawardani, S.H., M.H.',
                'nip' => '199003242014022006',
                'nik' => '3578106403900002',
                'ttl' => 'Malang, 24-03-1990',
                'jenis_kelamin' => 'Perempuan',
                'warga_negara' => 'Indonesia',
                'alamat' => 'Jl. Dharmahusada Indah Timur No. 42, Surabaya',
                'pekerjaan' => 'PNS',
                'jabatan' => 'Penata / Analis Hukum Ahli Muda',
            ],
            [
                'id' => 'bagus-setiawan',
                'nama' => 'Bagus Setiawan, S.H.',
                'nip' => '198811082012011003',
                'nik' => '3515070811880004',
                'ttl' => 'Surabaya, 08-11-1988',
                'jenis_kelamin' => 'Laki-laki',
                'warga_negara' => 'Indonesia',
                'alamat' => 'Jl. Ketintang Barat III No. 19, Surabaya',
                'pekerjaan' => 'PNS',
                'jabatan' => 'Penata / Fungsional Pertama',
            ],
            [
                'id' => 'dewi-anggraini',
                'nama' => 'Dewi Anggraini, S.H.',
                'nip' => '199205172018012002',
                'nik' => '3578085705920005',
                'ttl' => 'Gresik, 17-05-1992',
                'jenis_kelamin' => 'Perempuan',
                'warga_negara' => 'Indonesia',
                'alamat' => 'Jl. Dr. Wahidin Sudirohusodo No. 88, Gresik',
                'pekerjaan' => 'PNS',
                'jabatan' => 'Penata Muda Tk. I / Analis Hukum',
            ],
        ];
    }

    /**
     * Temukan data pegawai penerima kuasa berdasarkan ID.
     *
     * @return array<string, string>|null
     */
    public static function findPegawaiById(?string $id): ?array
    {
        if (empty($id)) {
            return null;
        }

        foreach (self::pegawaiPenerimaKuasa() as $pegawai) {
            if ($pegawai['id'] === $id) {
                return $pegawai;
            }
        }

        return null;
    }

    /**
     * Masking NIK (contoh: 3174••••••••1047) untuk privasi tampilan.
     */
    public static function maskNik(?string $nik, string $bullet = '•'): string
    {
        $clean = trim((string) $nik);
        if ($clean === '') {
            return '-';
        }

        if (strlen($clean) <= 8) {
            return $clean;
        }

        return substr($clean, 0, 4).str_repeat($bullet, 4).substr($clean, -4);
    }

    /**
     * Masking nomor telepon untuk ringkasan tabel.
     */
    public static function maskPhone(?string $phone): string
    {
        $clean = trim((string) $phone);
        if ($clean === '') {
            return '-';
        }

        if (strlen($clean) <= 8) {
            return $clean;
        }

        return substr($clean, 0, 4).' •••• '.substr($clean, -4);
    }

    /**
     * Hitung metrik SLA 14 hari kalender untuk permohonan.
     *
     * @return array{
     *     batas_sla: string,
     *     sla_total_hari: int,
     *     sla_hari_ke: int,
     *     sla_hari_tersisa: int,
     *     sla_level: string
     * }
     */
    public static function computeSla(?DateTimeInterface $createdAt): array
    {
        $slaTotalHari = 14;
        $created = $createdAt ? Carbon::instance($createdAt) : now();
        $slaHariKe = min(max(1, (int) $created->diffInDays(now()) + 1), $slaTotalHari);
        $slaHariTersisa = max(0, $slaTotalHari - $slaHariKe);
        $slaLevel = $slaHariTersisa <= 2 ? 'danger' : ($slaHariTersisa <= 6 ? 'warning' : 'safe');

        return [
            'batas_sla' => $created->copy()->addDays($slaTotalHari)->translatedFormat('d M Y'),
            'sla_total_hari' => $slaTotalHari,
            'sla_hari_ke' => $slaHariKe,
            'sla_hari_tersisa' => $slaHariTersisa,
            'sla_level' => $slaLevel,
        ];
    }

    /**
     * Hasilkan inisial dua huruf dari nama pemohon.
     */
    public static function initials(?string $name): string
    {
        $cleaned = preg_replace('/^((dr\.|h\.|hj\.|prof\.|drs\.|dra\.|ir\.)\s*)+/i', '', trim((string) $name));
        $words = preg_split('/\s+/', trim((string) $cleaned));

        if (is_array($words) && count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1).mb_substr((string) end($words), 0, 1));
        }

        return strtoupper(mb_substr((string) $name, 0, 2)) ?: 'PM';
    }
}
