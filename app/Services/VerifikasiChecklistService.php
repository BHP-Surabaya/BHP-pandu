<?php

namespace App\Services;

use App\Models\Permohonan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VerifikasiChecklistService
{
    /**
     * Daftar seksi dan 13 poin pemeriksaan resmi verifikasi permohonan wasiat tertutup.
     *
     * @return list<array{
     *     number: string,
     *     title: string,
     *     html: string,
     *     items: list<array{
     *         key: string,
     *         code: string,
     *         full_code: string,
     *         label: string,
     *         html: string
     *     }>
     * }>
     */
    public static function sections(): array
    {
        return [
            [
                'number' => '1',
                'title' => 'Verifikasi Umum Permohonan Pembukaan dan Pembacaan Wasiat',
                'html' => 'Verifikasi Umum Permohonan Pembukaan dan Pembacaan Wasiat',
                'items' => [
                    [
                        'key' => 'p_1_a',
                        'code' => 'a',
                        'full_code' => '1.a',
                        'label' => 'Permohonan diajukan oleh Notaris',
                        'html' => 'Permohonan diajukan oleh Notaris',
                    ],
                    [
                        'key' => 'p_1_b',
                        'code' => 'b',
                        'full_code' => '1.b',
                        'label' => 'Selain yang sudah barcode, seluruh dokumen persyaratan yang diupload wajib dilakukan Legalisasi (legalisasir)',
                        'html' => 'Selain yang sudah barcode, seluruh dokumen persyaratan yang diupload wajib dilakukan Legalisasi (<em>legalisasir</em>)',
                    ],
                ],
            ],
            [
                'number' => '2',
                'title' => 'Verifikasi Data Pewasiat',
                'html' => 'Verifikasi Data Pewasiat',
                'items' => [
                    [
                        'key' => 'p_2_a',
                        'code' => 'a',
                        'full_code' => '2.a',
                        'label' => 'Permohonan telah dilengkapi Surat Kematian dengan memastikan barcode dari Surat Kematian dapat discan dan hasil scan sesuai dengan data dan informasi kematian Pewasiat',
                        'html' => 'Permohonan telah dilengkapi Surat Kematian dengan memastikan barcode dari Surat Kematian dapat discan dan hasil scan sesuai dengan data dan informasi kematian Pewasiat',
                    ],
                    [
                        'key' => 'p_2_b',
                        'code' => 'b',
                        'full_code' => '2.b',
                        'label' => 'Nama Pewasiat sesuai di input data dan semua Dokumen Persyaratan, apabila terdapat perbedaan nama/ganti nama telah dilengkapi Penetapan/Putusan dari Pengadilan oleh Pemohon',
                        'html' => 'Nama Pewasiat sesuai di input data dan semua Dokumen Persyaratan, apabila terdapat perbedaan nama/ganti nama telah dilengkapi Penetapan/Putusan dari Pengadilan oleh Pemohon',
                    ],
                    [
                        'key' => 'p_2_c',
                        'code' => 'c',
                        'full_code' => '2.c',
                        'label' => 'NIK Pewasiat sesuai dengan input data dan semua Dokumen Persyaratan dari Pemohon',
                        'html' => 'NIK Pewasiat sesuai dengan input data dan semua Dokumen Persyaratan dari Pemohon',
                    ],
                    [
                        'key' => 'p_2_d',
                        'code' => 'd',
                        'full_code' => '2.d',
                        'label' => 'Tempat Tanggal Lahir dan/atau Tempat Tanggal Meninggal Pewasiat sesuai dengan input data dan semua Dokumen Persyaratan dari Pemohon',
                        'html' => 'Tempat Tanggal Lahir dan/atau Tempat Tanggal Meninggal Pewasiat sesuai dengan input data dan semua Dokumen Persyaratan dari Pemohon',
                    ],
                ],
            ],
            [
                'number' => '3',
                'title' => 'Verifikasi Akta Penyimpanan (Akta van depot / Superscriptie) dari Pemohon',
                'html' => 'Verifikasi Akta Penyimpanan (Akta <em>van depot</em> / <em>Superscriptie</em>) dari Pemohon',
                'items' => [
                    [
                        'key' => 'p_3_a',
                        'code' => 'a',
                        'full_code' => '3.a',
                        'label' => 'Permohonan telah dilengkapi Akta Penyimpanan (Akta van depot / Superscriptie)',
                        'html' => 'Permohonan telah dilengkapi Akta Penyimpanan (Akta <em>van depot</em> / <em>Superscriptie</em>)',
                    ],
                    [
                        'key' => 'p_3_b',
                        'code' => 'b',
                        'full_code' => '3.b',
                        'label' => 'Permohonan telah dilengkapi Surat Keterangan dari Daftar Pusat Wasiat, Ditjen AHU, Kemenkum RI',
                        'html' => 'Permohonan telah dilengkapi Surat Keterangan dari Daftar Pusat Wasiat, Ditjen AHU, Kemenkum RI',
                    ],
                    [
                        'key' => 'p_3_c',
                        'code' => 'c',
                        'full_code' => '3.c',
                        'label' => 'Akta Penyimpanan (Akta van depot / Superscriptie) telah terdaftar/tercatat di Daftar Pusat Wasiat, Ditjen AHU, Kemenkum RI',
                        'html' => 'Akta Penyimpanan (Akta <em>van depot</em> / <em>Superscriptie</em>) telah terdaftar/tercatat di Daftar Pusat Wasiat, Ditjen AHU, Kemenkum RI',
                    ],
                ],
            ],
            [
                'number' => '4',
                'title' => 'Verifikasi data dan informasi para Ahli Waris',
                'html' => 'Verifikasi data dan informasi para Ahli Waris',
                'items' => [
                    [
                        'key' => 'p_4_a',
                        'code' => 'a',
                        'full_code' => '4.a',
                        'label' => 'Apabila Pewasiat telah menikah, Permohonan telah dilengkapi dengan Buku Nikah/Akta Perkawinan',
                        'html' => 'Apabila Pewasiat telah menikah, Permohonan telah dilengkapi dengan Buku Nikah/Akta Perkawinan',
                    ],
                    [
                        'key' => 'p_4_b',
                        'code' => 'b',
                        'full_code' => '4.b',
                        'label' => 'Apabila Pewasiat memiliki anak, Permohonan telah dilengkapi dengan Akta Lahir, KK dan KTP dari Anak',
                        'html' => 'Apabila Pewasiat memiliki anak, Permohonan telah dilengkapi dengan Akta Lahir, KK dan KTP dari Anak',
                    ],
                    [
                        'key' => 'p_4_c',
                        'code' => 'c',
                        'full_code' => '4.c',
                        'label' => 'Nama para Ahli Waris sesuai di input data dan semua Dokumen Persyaratan, apabila terdapat perbedaan nama/ganti nama telah dilengkapi Penetapan/Putusan dari Pengadilan oleh Pemohon',
                        'html' => 'Nama para Ahli Waris sesuai di input data dan semua Dokumen Persyaratan, apabila terdapat perbedaan nama/ganti nama telah dilengkapi Penetapan/Putusan dari Pengadilan oleh Pemohon',
                    ],
                    [
                        'key' => 'p_4_d',
                        'code' => 'd',
                        'full_code' => '4.d',
                        'label' => 'Apabila terdapat Ahli Waris yang meninggal dunia terlebih dahulu, Permohonan telah dilengkapi dengan Akta Kematian Ahli Waris',
                        'html' => 'Apabila terdapat Ahli Waris yang meninggal dunia terlebih dahulu, Permohonan telah dilengkapi dengan Akta Kematian Ahli Waris',
                    ],
                ],
            ],
        ];
    }

    /**
     * Peta datar 13 poin pemeriksaan berindeks kunci input.
     *
     * @return array<string, array{
     *     key: string,
     *     code: string,
     *     full_code: string,
     *     label: string,
     *     html: string
     * }>
     */
    public static function flatItems(): array
    {
        $items = [];

        foreach (self::sections() as $section) {
            foreach ($section['items'] as $item) {
                $items[$item['key']] = $item;
            }
        }

        return $items;
    }

    /**
     * Nilai awal jawaban checklist (mempertahankan old input bila validasi gagal).
     *
     * @return array<string, string|null>
     */
    public static function oldAnswers(?string $default = null): array
    {
        $answers = [];
        $hasOldInput = session()->hasOldInput();
        $resolvedDefault = in_array($default, ['iya', 'tidak'], true) ? $default : null;

        foreach (array_keys(self::flatItems()) as $key) {
            if ($hasOldInput) {
                $oldValue = old($key);
                $answers[$key] = in_array($oldValue, ['iya', 'tidak'], true) ? $oldValue : null;
            } else {
                $answers[$key] = $resolvedDefault;
            }
        }

        return $answers;
    }

    /**
     * Nilai awal keterangan perbaikan per poin (mempertahankan old input bila validasi gagal).
     *
     * @return array<string, string>
     */
    public static function oldRevisionNotes(): array
    {
        $notes = [];

        foreach (array_keys(self::flatItems()) as $key) {
            $notes[$key] = (string) (old("perbaikan.{$key}") ?? '');
        }

        return $notes;
    }

    /**
     * Metadata ringkas poin pemeriksaan untuk inisialisasi Alpine.js di UI.
     *
     * @return array<string, array{code: string, label: string}>
     */
    public static function itemMetaForJs(): array
    {
        $meta = [];

        foreach (self::flatItems() as $key => $item) {
            $meta[$key] = [
                'code' => $item['full_code'],
                'label' => $item['label'],
            ];
        }

        return $meta;
    }

    /**
     * Validasi dan resolusi hasil telaah checklist, keterangan perbaikan, dan catatan akhir.
     *
     * @return array{
     *     status: string,
     *     catatan_umum: string|null,
     *     catatan_revisi: string|null,
     *     checklist: array<string, string|null>,
     *     perbaikan: array<string, string>
     * }
     *
     * @throws ValidationException
     */
    public static function resolveTindakLanjut(Request $request): array
    {
        $items = self::flatItems();
        $rules = [
            'status' => ['required', 'in:disetujui,revisi,ditolak'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'perbaikan' => ['nullable', 'array'],
            'perbaikan.*' => ['nullable', 'string', 'max:500'],
        ];

        foreach (array_keys($items) as $key) {
            $rules[$key] = ['nullable', 'in:iya,tidak'];
        }

        $validated = $request->validate($rules);

        $hasChecklistSubmission = $request->hasAny(array_keys($items));
        $checklist = [];
        $tidakErrors = [];
        $revisiLines = [];
        $perbaikanDetails = [];
        $uncheckedCodes = [];

        foreach ($items as $key => $item) {
            $value = $validated[$key] ?? null;
            $checklist[$key] = $value;

            if ($value === 'tidak') {
                $note = trim((string) ($validated['perbaikan'][$key] ?? ''));

                if ($note === '') {
                    $tidakErrors["perbaikan.{$key}"] = "Keterangan perbaikan untuk Poin {$item['full_code']} wajib diisi.";
                } else {
                    $revisiLines[] = "- Poin {$item['full_code']} ({$item['label']}): {$note}";
                    $perbaikanDetails[$key] = $note;
                }
            } elseif ($value !== 'iya') {
                $uncheckedCodes[] = $item['full_code'];
            }
        }

        if ($tidakErrors !== []) {
            throw ValidationException::withMessages($tidakErrors);
        }

        $catatanUmum = trim((string) ($validated['catatan'] ?? ''));

        if ($revisiLines !== []) {
            if ($validated['status'] === 'disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan tidak dapat disetujui karena masih terdapat poin pemeriksaan bertanda Tidak.',
                ]);
            }

            $catatanRevisi = "Perlu perbaikan dari Pemohon pada poin berikut:\n".implode("\n", $revisiLines);

            if ($catatanUmum !== '') {
                $catatanRevisi .= "\n\nCatatan tambahan verifikator: ".$catatanUmum;
            }
        } else {
            if ($validated['status'] === 'disetujui' && $hasChecklistSubmission && $uncheckedCodes !== []) {
                throw ValidationException::withMessages([
                    'status' => 'Seluruh 13 poin pemeriksaan harus berstatus Iya sebelum melanjutkan ke tahap berikutnya.',
                ]);
            }

            $catatanRevisi = $catatanUmum !== '' ? $catatanUmum : null;
        }

        return [
            'status' => $validated['status'],
            'catatan_umum' => $catatanUmum !== '' ? $catatanUmum : null,
            'catatan_revisi' => $catatanRevisi,
            'checklist' => $checklist,
            'perbaikan' => $perbaikanDetails,
        ];
    }

    /**
     * Peta daftar dokumen persyaratan permohonan untuk panel daftar dan pratinjau verifikasi.
     *
     * @param  array<string, string>  $extraLabels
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
    public static function mapDokumenList(Permohonan $permohonan, array $extraLabels = []): array
    {
        $docLabels = array_merge([
            'surat_kuasa' => 'Surat Kuasa Notaris.pdf',
            'akta_kematian' => 'Kutipan Akta Kematian Pewasiat.pdf',
            'surat_keterangan_wasiat' => 'Surat Keterangan Wasiat DPW.pdf',
            'akta_penyimpanan_wasiat' => 'Akta Penyimpanan Wasiat Notaris.pdf',
            'buku_nikah' => 'Buku Nikah / Akta Perkawinan.pdf',
            'akta_lahir_ktp_kk' => 'Kartu Keluarga & KTP Ahli Waris.pdf',
            'penetapan_ganti_beda_nama' => 'Penetapan Ganti Nama / Beda Nama.pdf',
            'akta_kematian_pasangan' => 'Akta Kematian Pasangan Mendiang.pdf',
            'akta_kematian_anak' => 'Akta Kematian Anak Pewasiat.pdf',
            'dokumen_lainnya' => 'Dokumen Tambahan.pdf',
            'dokumen_final' => 'Dokumen Final Layanan.pdf',
        ], $extraLabels);

        $list = [];

        foreach ($permohonan->dokumens->sortByDesc('is_active')->sortByDesc('revisi_ke') as $dok) {
            $filePath = (string) ($dok->file_path ?? '');
            $ext = strtoupper(pathinfo($filePath, PATHINFO_EXTENSION) ?: 'PDF');
            $namaFile = $docLabels[$dok->jenis_dokumen] ?? ($dok->original_name ?: (basename($filePath) ?: 'Dokumen Persyaratan.pdf'));

            if ($dok->is_revisi && (int) $dok->revisi_ke > 0) {
                $namaFile .= " [Revisi #{$dok->revisi_ke}]";
            } elseif ($dok->is_active === false) {
                $namaFile .= ' [Sebelum Revisi]';
            }

            $disk = null;
            if ($filePath !== '' && Storage::disk('local')->exists($filePath)) {
                $disk = 'local';
            } elseif ($filePath !== '' && Storage::disk('public')->exists($filePath)) {
                $disk = 'public';
            }

            $ukuran = $disk !== null
                ? self::formatBytes((int) Storage::disk($disk)->size($filePath))
                : 'Berkas tidak ditemukan';

            $list[] = [
                'nama' => $namaFile,
                'ukuran' => $ukuran,
                'tipe' => $ext,
                'url' => route('secure.dokumen.show', $dok->id),
                'download_url' => route('secure.dokumen.download', $dok->id),
                'has_file' => $disk !== null,
                'is_image' => in_array($ext, ['JPG', 'JPEG', 'PNG', 'WEBP', 'GIF'], true),
                'is_pdf' => $ext === 'PDF',
            ];
        }

        if ($list === []) {
            $fallbacks = [
                ['nama' => 'Kutipan Akta Kematian Pewasiat.pdf', 'ukuran' => '1,8 MB'],
                ['nama' => 'Surat Keterangan Wasiat DPW.pdf', 'ukuran' => '2,1 MB'],
                ['nama' => 'Akta Penyimpanan Wasiat Notaris.pdf', 'ukuran' => '2,5 MB'],
                ['nama' => 'Kartu Keluarga & KTP Ahli Waris.pdf', 'ukuran' => '1,2 MB'],
            ];

            foreach ($fallbacks as $item) {
                $list[] = [
                    'nama' => $item['nama'],
                    'ukuran' => $item['ukuran'],
                    'tipe' => 'PDF',
                    'url' => '#',
                    'download_url' => '#',
                    'has_file' => false,
                    'is_image' => false,
                    'is_pdf' => true,
                ];
            }
        }

        return $list;
    }

    /**
     * Format seluruh data input Tahap 1 (Pewasiat, Kematian, DPW, Akta Penyimpanan, Perkawinan/Pasangan, Anak/Ahli Waris).
     *
     * @return array{
     *     has_data: bool,
     *     nama_lengkap: string,
     *     dahulu_bernama: string,
     *     alias: string,
     *     nik: string,
     *     jenis_kelamin: string,
     *     tempat_lahir: string,
     *     tanggal_lahir: string,
     *     tempat_tanggal_lahir: string,
     *     tempat_tinggal_terakhir: string,
     *     tempat_kematian: string,
     *     tanggal_kematian: string,
     *     nomor_akta_kematian: string,
     *     tanggal_akta_kematian: string,
     *     pejabat_pembuat_akta_kematian: string,
     *     nomor_surat_dpw: string,
     *     tanggal_surat_dpw: string,
     *     status_pencatatan: string,
     *     nomor_akta_penyimpanan: string,
     *     tanggal_akta_penyimpanan: string,
     *     nama_notaris: string,
     *     kedudukan_notaris: string,
     *     status_kawin: string,
     *     status_kawin_label: string,
     *     bukti_perkawinan: string,
     *     nomor_bukti_perkawinan: string,
     *     tanggal_kawin: string,
     *     tempat_kawin: string,
     *     pejabat_pembuat_bukti: string,
     *     pasangans: list<array{nama_lengkap: string, nik: string, jenis_kelamin: string}>,
     *     ahli_waris: list<array{nama_lengkap: string, nik: string, jenis_kelamin: string, tempat_lahir: string, alamat: string}>
     * }
     */
    public static function formatTahap1Data(Permohonan $permohonan): array
    {
        $pewasiat = $permohonan->pewasiat;

        if (! $pewasiat) {
            return [
                'has_data' => false,
                'nama_lengkap' => '-',
                'dahulu_bernama' => '-',
                'alias' => '-',
                'nik' => '-',
                'jenis_kelamin' => '-',
                'tempat_lahir' => '-',
                'tanggal_lahir' => '-',
                'tempat_tanggal_lahir' => '-',
                'tempat_tinggal_terakhir' => '-',
                'tempat_kematian' => '-',
                'tanggal_kematian' => '-',
                'nomor_akta_kematian' => '-',
                'tanggal_akta_kematian' => '-',
                'pejabat_pembuat_akta_kematian' => '-',
                'nomor_surat_dpw' => '-',
                'tanggal_surat_dpw' => '-',
                'status_pencatatan' => '-',
                'nomor_akta_penyimpanan' => '-',
                'tanggal_akta_penyimpanan' => '-',
                'nama_notaris' => '-',
                'kedudukan_notaris' => '-',
                'status_kawin' => 'tidak_kawin',
                'status_kawin_label' => 'Belum diisi',
                'bukti_perkawinan' => '-',
                'nomor_bukti_perkawinan' => '-',
                'tanggal_kawin' => '-',
                'tempat_kawin' => '-',
                'pejabat_pembuat_bukti' => '-',
                'pasangans' => [],
                'ahli_waris' => [],
            ];
        }

        $pasangans = $pewasiat->relationLoaded('pasangans')
            ? $pewasiat->pasangans
            : $pewasiat->pasangans()->get();

        $ahliWaris = $pewasiat->relationLoaded('ahliWaris')
            ? $pewasiat->ahliWaris
            : $pewasiat->ahliWaris()->get();

        $firstPasangan = $pasangans->first();

        $tempatLahir = filled($pewasiat->tempat_lahir) ? (string) $pewasiat->tempat_lahir : '-';
        $tanggalLahir = $pewasiat->tanggal_lahir?->translatedFormat('d F Y') ?? '-';
        $ttl = ($tempatLahir !== '-' && $tanggalLahir !== '-')
            ? "{$tempatLahir}, {$tanggalLahir}"
            : ($tempatLahir !== '-' ? $tempatLahir : $tanggalLahir);

        return [
            'has_data' => true,
            'nama_lengkap' => filled($pewasiat->nama_lengkap) ? (string) $pewasiat->nama_lengkap : '-',
            'dahulu_bernama' => filled($pewasiat->dahulu_bernama) ? (string) $pewasiat->dahulu_bernama : '-',
            'alias' => filled($pewasiat->alias) ? (string) $pewasiat->alias : '-',
            'nik' => filled($pewasiat->nik) ? (string) $pewasiat->nik : '-',
            'jenis_kelamin' => match ($pewasiat->jenis_kelamin) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => '-',
            },
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'tempat_tanggal_lahir' => $ttl,
            'tempat_tinggal_terakhir' => filled($pewasiat->tempat_tinggal_terakhir) ? (string) $pewasiat->tempat_tinggal_terakhir : '-',
            'tempat_kematian' => filled($pewasiat->tempat_kematian) ? (string) $pewasiat->tempat_kematian : '-',
            'tanggal_kematian' => $pewasiat->tanggal_kematian?->translatedFormat('d F Y') ?? '-',
            'nomor_akta_kematian' => filled($pewasiat->nomor_akta_kematian) ? (string) $pewasiat->nomor_akta_kematian : '-',
            'tanggal_akta_kematian' => $pewasiat->tanggal_akta_kematian?->translatedFormat('d F Y') ?? '-',
            'pejabat_pembuat_akta_kematian' => filled($pewasiat->pejabat_pembuat_akta_kematian) ? (string) $pewasiat->pejabat_pembuat_akta_kematian : '-',
            'nomor_surat_dpw' => filled($pewasiat->nomor_surat_dpw) ? (string) $pewasiat->nomor_surat_dpw : '-',
            'tanggal_surat_dpw' => $pewasiat->tanggal_surat_dpw?->translatedFormat('d F Y') ?? '-',
            'status_pencatatan' => filled($pewasiat->status_pencatatan) ? (string) $pewasiat->status_pencatatan : '-',
            'nomor_akta_penyimpanan' => filled($pewasiat->nomor_akta_penyimpanan) ? (string) $pewasiat->nomor_akta_penyimpanan : '-',
            'tanggal_akta_penyimpanan' => $pewasiat->tanggal_akta_penyimpanan?->translatedFormat('d F Y') ?? '-',
            'nama_notaris' => filled($pewasiat->nama_notaris) ? (string) $pewasiat->nama_notaris : '-',
            'kedudukan_notaris' => filled($pewasiat->kedudukan_notaris) ? (string) $pewasiat->kedudukan_notaris : '-',
            'status_kawin' => (string) ($pewasiat->status_kawin ?? 'tidak_kawin'),
            'status_kawin_label' => $pewasiat->status_kawin === 'kawin' ? 'Kawin (Menikah)' : 'Tidak Kawin / Belum Kawin',
            'bukti_perkawinan' => filled($firstPasangan?->bukti_perkawinan) ? (string) $firstPasangan->bukti_perkawinan : '-',
            'nomor_bukti_perkawinan' => filled($firstPasangan?->nomor_bukti_perkawinan) ? (string) $firstPasangan->nomor_bukti_perkawinan : '-',
            'tanggal_kawin' => $firstPasangan?->tanggal_kawin?->translatedFormat('d F Y') ?? '-',
            'tempat_kawin' => filled($firstPasangan?->tempat_kawin) ? (string) $firstPasangan->tempat_kawin : '-',
            'pejabat_pembuat_bukti' => filled($firstPasangan?->pejabat_pembuat_bukti) ? (string) $firstPasangan->pejabat_pembuat_bukti : '-',
            'pasangans' => $pasangans->map(fn ($p): array => [
                'nama_lengkap' => filled($p->nama_lengkap) ? (string) $p->nama_lengkap : '-',
                'nik' => filled($p->nik) ? (string) $p->nik : '-',
                'jenis_kelamin' => match ($p->jenis_kelamin) {
                    'L' => 'Laki-laki',
                    'P' => 'Perempuan',
                    default => '-',
                },
            ])->values()->all(),
            'ahli_waris' => $ahliWaris->map(fn ($a): array => [
                'nama_lengkap' => filled($a->nama_lengkap) ? (string) $a->nama_lengkap : '-',
                'nik' => filled($a->nik) ? (string) $a->nik : '-',
                'jenis_kelamin' => match ($a->jenis_kelamin) {
                    'L' => 'Laki-laki',
                    'P' => 'Perempuan',
                    default => '-',
                },
                'tempat_lahir' => filled($a->tempat_lahir) ? (string) $a->tempat_lahir : '-',
                'alamat' => filled($a->alamat) ? (string) $a->alamat : '-',
            ])->values()->all(),
        ];
    }

    /**
     * Format ukuran byte menjadi teks yang mudah dibaca.
     */
    protected static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 0, ',', '.').' KB';
        }

        return number_format($bytes / 1048576, 1, ',', '.').' MB';
    }
}
