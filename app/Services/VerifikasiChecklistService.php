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
    public static function oldAnswers(): array
    {
        $answers = [];

        foreach (array_keys(self::flatItems()) as $key) {
            $oldValue = old($key);
            $answers[$key] = in_array($oldValue, ['iya', 'tidak'], true) ? $oldValue : null;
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
            'dokumen_lainnya' => 'Dokumen Tambahan.pdf',
        ], $extraLabels);

        $list = [];

        foreach ($permohonan->dokumens as $dok) {
            $filePath = (string) ($dok->file_path ?? '');
            $ext = strtoupper(pathinfo($filePath, PATHINFO_EXTENSION) ?: 'PDF');
            $namaFile = $docLabels[$dok->jenis_dokumen] ?? (basename($filePath) ?: 'Dokumen Persyaratan.pdf');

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
