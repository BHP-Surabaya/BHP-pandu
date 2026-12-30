<?php

namespace App\Http\Controllers;

use App\Models\AhliWaris;
use App\Models\Dokumen;
use App\Models\Pasangan;
use App\Models\Permohonan;
use App\Models\PermohonanRevisi;
use App\Models\Pewasiat;
use App\Models\Voucher;
use App\Services\AuditLogger;
use App\Services\JadwalPembukaanService;
use App\Services\WorkingDaySlaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermohonanWasiatController extends Controller
{
    /**
     * Display a listing of user's permohonan.
     */
    public function index(): View
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        $permohonans = Permohonan::with([
            'pewasiat.pasangans',
            'pewasiat.ahliWaris',
            'voucher',
            'activeDokumens',
            'revisis',
            'sidangRoom',
        ])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        $pnbpReminders = Permohonan::with(['pewasiat', 'voucher'])
            ->where('user_id', auth()->id())
            ->whereHas('voucher', function ($query) {
                $query->whereNotNull('reminder_sent_at')
                    ->whereNotIn('status_pembayaran', ['lunas', 'sudah_bayar']);
            })
            ->latest()
            ->get();

        $permohonanPerluJadwal = Permohonan::with('pewasiat')
            ->where('user_id', auth()->id())
            ->where('status', 'proses_muda')
            ->whereNull('jadwal_pembukaan')
            ->where('dokumen_terkunci', false)
            ->latest()
            ->get();

        return view('permohonan.index', compact('permohonans', 'pnbpReminders', 'permohonanPerluJadwal'));
    }

    /**
     * Show the form for creating a new permohonan (Tahap 1: Data Pewasiat).
     */
    public function create(): View|RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        return view('permohonan.create');
    }

    /**
     * Store a newly created permohonan (Tahap 1) in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        $requiresPenetapanNama = $request->filled('ganti_nama') || $request->filled('beda_nama');

        $validated = $request->validate([
            // Seksi I: Informasi Pewasiat
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'ganti_nama' => ['nullable', 'string', 'max:255'],
            'beda_nama' => ['nullable', 'string', 'max:255'],
            'dahulu_bernama' => ['nullable', 'string', 'max:255'],
            'alias' => ['nullable', 'string', 'max:255'],
            'dokumen_penetapan_nama' => [Rule::requiredIf($requiresPenetapanNama), 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'nik' => ['required', 'string', 'max:16'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date'],
            'tempat_tinggal_terakhir' => ['required', 'string'],

            // Seksi II: Informasi Kematian Pewasiat
            'tempat_kematian' => ['required', 'string', 'max:255'],
            'tanggal_kematian' => ['required', 'date'],
            'nomor_akta_kematian' => ['required', 'string', 'max:255'],
            'tanggal_akta_kematian' => ['required', 'date'],
            'pejabat_pembuat_akta_kematian' => ['required', 'string', 'max:255'],

            // Seksi III: Informasi Pencatatan Wasiat
            'nomor_surat_dpw' => ['required', 'string', 'max:255'],
            'tanggal_surat_dpw' => ['required', 'date'],
            'status_pencatatan' => ['required', 'string', 'max:255'],

            // Seksi IV: Informasi Akta Penyimpanan Wasiat
            'nomor_akta_penyimpanan' => ['required', 'string', 'max:255'],
            'tanggal_akta_penyimpanan' => ['required', 'date'],
            'nama_notaris' => ['required', 'string', 'max:255'],
            'kedudukan_notaris' => ['required', 'string', 'max:255'],

            // Seksi V: Informasi Perkawinan Mendiang
            'status_kawin' => ['required', 'in:tidak_kawin,kawin'],
            'jenis_dokumen_perkawinan' => ['required_if:status_kawin,kawin', 'nullable', 'string', 'max:255'],
            'nomor_dokumen_perkawinan' => ['required_if:status_kawin,kawin', 'nullable', 'string', 'max:255'],
            'tanggal_perkawinan' => ['required_if:status_kawin,kawin', 'nullable', 'date'],
            'tempat_perkawinan' => ['nullable', 'string', 'max:255'],
            'instansi_penerbit_perkawinan' => ['nullable', 'string', 'max:255'],
            'pasangans' => ['nullable', 'array'],
            'pasangans.*.status_kehidupan' => ['nullable', 'in:hidup,meninggal'],
            'pasangans.*.nama_lengkap' => ['nullable', 'string', 'max:255'],
            'pasangans.*.nik' => ['nullable', 'string', 'max:16'],
            'pasangans.*.jenis_kelamin' => ['nullable', 'in:L,P'],

            // Seksi VI: Informasi Anak Pewasiat
            'memiliki_anak' => ['required', 'in:tidak_ada,ada'],
            'anak' => ['nullable', 'array'],
            'anak.*.status_kehidupan' => ['nullable', 'in:hidup,meninggal'],
            'anak.*.nama_lengkap' => ['nullable', 'string', 'max:255'],
            'anak.*.nik' => ['nullable', 'string', 'max:16'],
            'anak.*.jenis_kelamin' => ['nullable', 'in:L,P'],
            'anak.*.tempat_tanggal_lahir' => ['nullable', 'string', 'max:255'],
            'anak.*.alamat' => ['nullable', 'string'],
        ], [
            'dokumen_penetapan_nama.required' => 'Dokumen Penetapan Beda Nama atau Ganti Nama wajib diunggah apabila kolom Ganti Nama atau Beda Nama diisi.',
            'dokumen_penetapan_nama.mimes' => 'Dokumen Penetapan Beda Nama atau Ganti Nama wajib berformat PDF (.pdf).',
            'dokumen_penetapan_nama.max' => 'Ukuran Dokumen Penetapan Beda Nama atau Ganti Nama maksimal 10 MB.',
        ]);

        DB::transaction(function () use ($request, $validated, &$permohonan) {
            $nomorPermohonan = 'WST-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));

            $permohonan = Permohonan::create([
                'user_id' => auth()->id(),
                'nomor_permohonan' => $nomorPermohonan,
                'status' => 'draft',
            ]);

            $gantiNama = $validated['ganti_nama'] ?? $validated['dahulu_bernama'] ?? null;
            $bedaNama = $validated['beda_nama'] ?? $validated['alias'] ?? null;

            $pewasiat = Pewasiat::create([
                'permohonan_id' => $permohonan->id,
                'nama_lengkap' => $validated['nama_lengkap'],
                'dahulu_bernama' => $validated['dahulu_bernama'] ?? $gantiNama,
                'ganti_nama' => $gantiNama,
                'alias' => $validated['alias'] ?? $bedaNama,
                'beda_nama' => $bedaNama,
                'nik' => $validated['nik'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tempat_lahir' => $validated['tempat_lahir'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'tempat_tinggal_terakhir' => $validated['tempat_tinggal_terakhir'],
                'tempat_kematian' => $validated['tempat_kematian'],
                'tanggal_kematian' => $validated['tanggal_kematian'],
                'nomor_akta_kematian' => $validated['nomor_akta_kematian'],
                'tanggal_akta_kematian' => $validated['tanggal_akta_kematian'],
                'pejabat_pembuat_akta_kematian' => $validated['pejabat_pembuat_akta_kematian'],
                'nomor_surat_dpw' => $validated['nomor_surat_dpw'],
                'tanggal_surat_dpw' => $validated['tanggal_surat_dpw'],
                'status_pencatatan' => $validated['status_pencatatan'],
                'nomor_akta_penyimpanan' => $validated['nomor_akta_penyimpanan'],
                'tanggal_akta_penyimpanan' => $validated['tanggal_akta_penyimpanan'],
                'nama_notaris' => $validated['nama_notaris'],
                'kedudukan_notaris' => $validated['kedudukan_notaris'],
                'status_kawin' => $validated['status_kawin'],
            ]);

            if ($request->hasFile('dokumen_penetapan_nama')) {
                $file = $request->file('dokumen_penetapan_nama');
                $path = $file->store("dokumens/{$permohonan->id}", 'local');

                $permohonan->dokumens()->create([
                    'jenis_dokumen' => 'penetapan_ganti_beda_nama',
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'status' => 'diunggah',
                    'is_revisi' => false,
                    'revisi_ke' => 0,
                    'is_active' => true,
                ]);
            }

            if ($validated['status_kawin'] === 'kawin' && ! empty($validated['pasangans'])) {
                foreach ($validated['pasangans'] as $pasanganData) {
                    if (! empty($pasanganData['nama_lengkap'])) {
                        $isMeninggal = ($pasanganData['status_kehidupan'] ?? 'hidup') === 'meninggal';
                        Pasangan::create([
                            'pewasiat_id' => $pewasiat->id,
                            'nama_lengkap' => $pasanganData['nama_lengkap'],
                            'status_kehidupan' => $isMeninggal ? 'meninggal' : 'hidup',
                            'nik' => $isMeninggal ? null : ($pasanganData['nik'] ?? ''),
                            'jenis_kelamin' => $isMeninggal ? null : ($pasanganData['jenis_kelamin'] ?? 'P'),
                            'bukti_perkawinan' => $validated['jenis_dokumen_perkawinan'] ?? null,
                            'nomor_bukti_perkawinan' => $validated['nomor_dokumen_perkawinan'] ?? null,
                            'tanggal_kawin' => $validated['tanggal_perkawinan'] ?? null,
                            'tempat_kawin' => $validated['tempat_perkawinan'] ?? null,
                            'pejabat_pembuat_bukti' => $validated['instansi_penerbit_perkawinan'] ?? null,
                        ]);
                    }
                }
            }

            if ($validated['memiliki_anak'] === 'ada' && ! empty($validated['anak'])) {
                foreach ($validated['anak'] as $anakData) {
                    if (! empty($anakData['nama_lengkap'])) {
                        $isMeninggal = ($anakData['status_kehidupan'] ?? 'hidup') === 'meninggal';
                        AhliWaris::create([
                            'pewasiat_id' => $pewasiat->id,
                            'nama_lengkap' => $anakData['nama_lengkap'],
                            'status_kehidupan' => $isMeninggal ? 'meninggal' : 'hidup',
                            'nik' => $isMeninggal ? null : ($anakData['nik'] ?? null),
                            'jenis_kelamin' => $isMeninggal ? null : ($anakData['jenis_kelamin'] ?? 'L'),
                            'tempat_lahir' => $isMeninggal ? null : ($anakData['tempat_tanggal_lahir'] ?? null),
                            'alamat' => $isMeninggal ? null : ($anakData['alamat'] ?? null),
                        ]);
                    }
                }
            }
        });

        return redirect()->route('permohonan.tahap2', $permohonan->id)->with('status', 'Data Pewasiat (Tahap 1) berhasil disimpan. Silakan lanjutkan ke Tahap 2 (Upload Berkas).');
    }

    /**
     * Show the form for Tahap 2: Upload Berkas.
     */
    public function tahap2(Permohonan $permohonan): View|RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);

        $permohonan->load(['activeDokumens', 'pewasiat.pasangans', 'pewasiat.ahliWaris']);
        $dokumens = $permohonan->activeDokumens->keyBy('jenis_dokumen');

        return view('permohonan.tahap2', compact('permohonan', 'dokumens'));
    }

    /**
     * Store uploaded files for Tahap 2.
     */
    public function storeTahap2(Request $request, Permohonan $permohonan): RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);
        $this->ensurePermohonanEditableByPemohon($permohonan);

        $permohonan->load(['pewasiat.pasangans', 'pewasiat.ahliWaris', 'activeDokumens']);

        $documentAttributes = $this->documentAttributeLabels();
        $requiredKeys = $permohonan->requiredDocumentKeys();
        $existingDocs = $permohonan->activeDokumens->pluck('jenis_dokumen')->all();
        $documentKeys = array_keys($documentAttributes);
        $rules = [];

        foreach ($documentKeys as $key) {
            $isRequired = in_array($key, $requiredKeys, true) && ! in_array($key, $existingDocs, true);
            $rules[$key] = [$isRequired ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:10240'];
        }

        $request->validate(
            $rules,
            [
                'required' => 'Berkas :attribute wajib diunggah.',
                'file' => 'Berkas :attribute harus berupa dokumen yang valid.',
                'mimes' => 'Format :attribute wajib berupa PDF (.pdf).',
                'max.file' => 'Ukuran berkas :attribute maksimal 10 MB.',
            ],
            $documentAttributes
        );

        foreach ($documentKeys as $key) {
            if ($request->hasFile($key)) {
                $existingDoc = $permohonan->activeDokumens()->where('jenis_dokumen', $key)->first();
                if ($existingDoc?->file_path && $permohonan->status === 'draft') {
                    Storage::disk('local')->delete($existingDoc->file_path);
                }

                $file = $request->file($key);
                $path = $file->store("dokumens/{$permohonan->id}", 'local');

                if ($existingDoc && $permohonan->status === 'draft') {
                    $existingDoc->update([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'status' => 'diunggah',
                    ]);
                } else {
                    if ($existingDoc) {
                        $existingDoc->update(['is_active' => false]);
                    }
                    $permohonan->dokumens()->create([
                        'jenis_dokumen' => $key,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'status' => 'diunggah',
                        'is_revisi' => $permohonan->status === 'revisi',
                        'revisi_ke' => $permohonan->status === 'revisi' ? ((int) $permohonan->revisis()->max('revisi_ke') + 1) : 0,
                        'is_active' => true,
                    ]);
                }
            }
        }

        return redirect()->route('permohonan.tahap3', $permohonan->id)->with('status', 'Berkas berhasil disimpan. Silakan ikuti panduan pemesanan voucher pada Tahap 3.');
    }

    /**
     * Show the form for Tahap 3: Panduan Pemesanan di SIMPADHU AHU.
     */
    public function tahap3(Permohonan $permohonan): View|RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);

        $permohonan->load('voucher');
        $user = auth()->user();

        return view('permohonan.tahap3', compact('permohonan', 'user'));
    }

    /**
     * Complete Tahap 3 and proceed to Tahap 4 (Preview Data).
     */
    public function storeTahap3(Request $request, Permohonan $permohonan): RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);
        $this->ensurePermohonanEditableByPemohon($permohonan);

        $requiresBuktiBayar = empty($permohonan->voucher?->file_voucher);

        $request->validate([
            'nomor_voucher' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('vouchers', 'nomor_voucher')->ignore($permohonan->voucher?->id),
            ],
            'bukti_bayar' => $this->buktiBayarRules(required: $requiresBuktiBayar),
        ], array_merge([
            'nomor_voucher.unique' => 'Nomor voucher ini sudah terdaftar pada permohonan lain. Silakan gunakan nomor voucher yang berbeda atau gunakan tombol acak dummy unik.',
        ], $this->buktiBayarMessages()));

        $hasVoucherNumber = $request->filled('nomor_voucher');
        $hasPaymentProof = $request->hasFile('bukti_bayar');

        if ($hasVoucherNumber) {
            $permohonan->voucher()->updateOrCreate(
                ['permohonan_id' => $permohonan->id],
                [
                    'nomor_voucher' => trim((string) $request->nomor_voucher),
                    'nominal' => $permohonan->voucher?->nominal ?: Voucher::DEFAULT_TARIF_PNBP,
                    'status_pembayaran' => $permohonan->voucher?->status_pembayaran ?? 'belum_bayar',
                ]
            );
            $permohonan->unsetRelation('voucher');
        }

        if ($hasPaymentProof) {
            $this->storeBuktiBayarForPermohonan($request, $permohonan);
        }

        $statusMessage = match (true) {
            $hasVoucherNumber && $hasPaymentProof => 'Nomor voucher dan bukti pembayaran berhasil disimpan. Silakan periksa kembali seluruh data pengajuan pada Tahap 4 (Pratinjau Data).',
            $hasPaymentProof => 'Bukti pembayaran berhasil disimpan. Silakan periksa kembali seluruh data pengajuan pada Tahap 4 (Pratinjau Data).',
            default => 'Nomor voucher berhasil disimpan. Silakan periksa kembali seluruh data pengajuan pada Tahap 4 (Pratinjau Data).',
        };

        return redirect()->route('permohonan.tahap4', $permohonan->id)
            ->with('status', $statusMessage);
    }

    /**
     * Show the preview of all data (Tahap 4: Pratinjau Semua Data).
     */
    public function tahap4(Permohonan $permohonan): View|RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);

        $permohonan->load(['pewasiat.pasangans', 'pewasiat.ahliWaris', 'activeDokumens', 'dokumens', 'voucher', 'user']);
        $dokumens = $permohonan->activeDokumens->keyBy('jenis_dokumen');

        return view('permohonan.tahap4', compact('permohonan', 'dokumens'));
    }

    /**
     * Submit permohonan final at Tahap 4 and set status to menunggu_verifikasi.
     */
    public function storeTahap4(Request $request, Permohonan $permohonan): RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);
        $this->ensurePermohonanEditableByPemohon($permohonan);

        $request->validate([
            'konfirmasi_kebenaran' => ['required', 'accepted'],
        ], [
            'konfirmasi_kebenaran.required' => 'Anda wajib menyetujui pernyataan kebenaran data dan keabsahan dokumen sebelum mengirim permohonan.',
            'konfirmasi_kebenaran.accepted' => 'Anda wajib menyetujui pernyataan kebenaran data dan keabsahan dokumen sebelum mengirim permohonan.',
        ]);

        if (in_array($permohonan->status, ['draft', 'revisi'], true)) {
            $permohonan->update([
                'status' => 'menunggu_verifikasi',
            ]);
        }

        return redirect()->route('permohonan.index')
            ->with('status', 'Pengajuan Wasiat Tertutup berhasil dikirim! Silakan pantau status verifikasi berkas Anda.');
    }

    /**
     * Show the dedicated revision page with revision reasons and preserved pre-revision data/documents.
     */
    public function revisi(Permohonan $permohonan): View|RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);

        if ($permohonan->status !== 'revisi') {
            return redirect()->route('permohonan.index')
                ->with('error', 'Permohonan ini tidak sedang berada dalam status revisi.');
        }

        $permohonan->load([
            'pewasiat.pasangans',
            'pewasiat.ahliWaris',
            'dokumens',
            'activeDokumens',
            'voucher',
            'revisis',
        ]);

        $activeDokumens = $permohonan->activeDokumens->keyBy('jenis_dokumen');
        $dokumenHistory = $permohonan->dokumens
            ->sortByDesc('revisi_ke')
            ->groupBy('jenis_dokumen');
        $documentLabels = $this->documentAttributeLabels();

        return view('permohonan.revisi', compact(
            'permohonan',
            'activeDokumens',
            'dokumenHistory',
            'documentLabels'
        ));
    }

    /**
     * Store applicant's revision data and documents WITHOUT overwriting pre-revision data or files.
     */
    public function storeRevisi(Request $request, Permohonan $permohonan): RedirectResponse
    {
        if (! auth()->user()->canAccessNotarisServices()) {
            return redirect()->route('dashboard')
                ->with('error', 'Layanan Pembukaan Wasiat hanya dapat diakses oleh akun Notaris yang telah terverifikasi.');
        }

        abort_unless($permohonan->user_id === auth()->id(), 403);
        abort_if(
            $permohonan->dokumen_terkunci || $permohonan->status !== 'revisi',
            403,
            'Permohonan tidak dalam status revisi atau telah dikunci.'
        );

        $documentAttributes = $this->documentAttributeLabels();
        $documentKeys = array_keys($documentAttributes);

        $rules = [
            'catatan_pemohon' => ['nullable', 'string', 'max:1000'],
            'nama_lengkap' => ['nullable', 'string', 'max:255'],
            'ganti_nama' => ['nullable', 'string', 'max:255'],
            'beda_nama' => ['nullable', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:16'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'tempat_tinggal_terakhir' => ['nullable', 'string'],
            'tempat_kematian' => ['nullable', 'string', 'max:255'],
            'tanggal_kematian' => ['nullable', 'date'],
            'nomor_akta_kematian' => ['nullable', 'string', 'max:255'],
            'tanggal_akta_kematian' => ['nullable', 'date'],
            'pejabat_pembuat_akta_kematian' => ['nullable', 'string', 'max:255'],
            'nomor_surat_dpw' => ['nullable', 'string', 'max:255'],
            'tanggal_surat_dpw' => ['nullable', 'date'],
            'status_pencatatan' => ['nullable', 'string', 'max:255'],
            'nomor_akta_penyimpanan' => ['nullable', 'string', 'max:255'],
            'tanggal_akta_penyimpanan' => ['nullable', 'date'],
            'nama_notaris' => ['nullable', 'string', 'max:255'],
            'kedudukan_notaris' => ['nullable', 'string', 'max:255'],
            'status_kawin' => ['nullable', 'in:tidak_kawin,kawin'],
            'jenis_dokumen_perkawinan' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen_perkawinan' => ['nullable', 'string', 'max:255'],
            'tanggal_perkawinan' => ['nullable', 'date'],
            'tempat_perkawinan' => ['nullable', 'string', 'max:255'],
            'instansi_penerbit_perkawinan' => ['nullable', 'string', 'max:255'],
            'pasangans' => ['nullable', 'array'],
            'pasangans.*.status_kehidupan' => ['nullable', 'in:hidup,meninggal'],
            'pasangans.*.nama_lengkap' => ['nullable', 'string', 'max:255'],
            'pasangans.*.nik' => ['nullable', 'string', 'max:16'],
            'pasangans.*.jenis_kelamin' => ['nullable', 'in:L,P'],
            'memiliki_anak' => ['nullable', 'in:tidak_ada,ada'],
            'anak' => ['nullable', 'array'],
            'anak.*.status_kehidupan' => ['nullable', 'in:hidup,meninggal'],
            'anak.*.nama_lengkap' => ['nullable', 'string', 'max:255'],
            'anak.*.nik' => ['nullable', 'string', 'max:16'],
            'anak.*.jenis_kelamin' => ['nullable', 'in:L,P'],
            'anak.*.tempat_tanggal_lahir' => ['nullable', 'string', 'max:255'],
            'anak.*.alamat' => ['nullable', 'string'],
        ];

        foreach ($documentKeys as $key) {
            $rules[$key] = ['nullable', 'file', 'mimes:pdf', 'max:10240'];
        }

        $validated = $request->validate(
            $rules,
            [
                'file' => 'Berkas :attribute harus berupa dokumen yang valid.',
                'mimes' => 'Format :attribute wajib berupa PDF (.pdf).',
                'max.file' => 'Ukuran berkas :attribute maksimal 10 MB.',
            ],
            $documentAttributes
        );

        $permohonan->load(['pewasiat.pasangans', 'pewasiat.ahliWaris', 'activeDokumens', 'revisis']);

        $nextRevisiKe = ((int) $permohonan->revisis->max('revisi_ke')) + 1;

        DB::transaction(function () use ($request, $validated, $permohonan, $documentKeys, $nextRevisiKe) {
            $pewasiat = $permohonan->pewasiat;

            $dataSebelum = $this->snapshotPewasiatData($pewasiat);
            $dokumenSebelum = $permohonan->activeDokumens->map(fn (Dokumen $d): array => [
                'id' => $d->id,
                'jenis_dokumen' => $d->jenis_dokumen,
                'file_path' => $d->file_path,
                'original_name' => $d->original_name ?: basename($d->file_path),
                'revisi_ke' => (int) $d->revisi_ke,
            ])->values()->all();

            if ($pewasiat) {
                $pewasiatUpdates = [];
                foreach ([
                    'nama_lengkap',
                    'ganti_nama',
                    'beda_nama',
                    'nik',
                    'jenis_kelamin',
                    'tempat_lahir',
                    'tanggal_lahir',
                    'tempat_tinggal_terakhir',
                    'tempat_kematian',
                    'tanggal_kematian',
                    'nomor_akta_kematian',
                    'tanggal_akta_kematian',
                    'pejabat_pembuat_akta_kematian',
                    'nomor_surat_dpw',
                    'tanggal_surat_dpw',
                    'status_pencatatan',
                    'nomor_akta_penyimpanan',
                    'tanggal_akta_penyimpanan',
                    'nama_notaris',
                    'kedudukan_notaris',
                    'status_kawin',
                ] as $field) {
                    if ($request->has($field)) {
                        $val = $validated[$field] ?? null;
                        if (in_array($field, ['ganti_nama', 'beda_nama'], true) || filled($val)) {
                            $pewasiatUpdates[$field] = $val;
                        }
                    }
                }

                if (array_key_exists('ganti_nama', $pewasiatUpdates)) {
                    $pewasiatUpdates['dahulu_bernama'] = $pewasiatUpdates['ganti_nama'];
                }
                if (array_key_exists('beda_nama', $pewasiatUpdates)) {
                    $pewasiatUpdates['alias'] = $pewasiatUpdates['beda_nama'];
                }

                if ($pewasiatUpdates !== []) {
                    $pewasiat->update($pewasiatUpdates);
                }

                if ($request->has('status_kawin')) {
                    if (($validated['status_kawin'] ?? 'tidak_kawin') === 'kawin' && ! empty($validated['pasangans'])) {
                        $pewasiat->pasangans()->delete();
                        foreach ($validated['pasangans'] as $pasanganData) {
                            if (! empty($pasanganData['nama_lengkap'])) {
                                $isMeninggal = ($pasanganData['status_kehidupan'] ?? 'hidup') === 'meninggal';
                                Pasangan::create([
                                    'pewasiat_id' => $pewasiat->id,
                                    'nama_lengkap' => $pasanganData['nama_lengkap'],
                                    'status_kehidupan' => $isMeninggal ? 'meninggal' : 'hidup',
                                    'nik' => $isMeninggal ? null : ($pasanganData['nik'] ?? ''),
                                    'jenis_kelamin' => $isMeninggal ? null : ($pasanganData['jenis_kelamin'] ?? 'P'),
                                    'bukti_perkawinan' => $validated['jenis_dokumen_perkawinan'] ?? null,
                                    'nomor_bukti_perkawinan' => $validated['nomor_dokumen_perkawinan'] ?? null,
                                    'tanggal_kawin' => $validated['tanggal_perkawinan'] ?? null,
                                    'tempat_kawin' => $validated['tempat_perkawinan'] ?? null,
                                    'pejabat_pembuat_bukti' => $validated['instansi_penerbit_perkawinan'] ?? null,
                                ]);
                            }
                        }
                    } elseif (($validated['status_kawin'] ?? null) === 'tidak_kawin') {
                        $pewasiat->pasangans()->delete();
                    }
                }

                if ($request->has('memiliki_anak')) {
                    if (($validated['memiliki_anak'] ?? 'tidak_ada') === 'ada' && ! empty($validated['anak'])) {
                        $pewasiat->ahliWaris()->delete();
                        foreach ($validated['anak'] as $anakData) {
                            if (! empty($anakData['nama_lengkap'])) {
                                $isMeninggal = ($anakData['status_kehidupan'] ?? 'hidup') === 'meninggal';
                                AhliWaris::create([
                                    'pewasiat_id' => $pewasiat->id,
                                    'nama_lengkap' => $anakData['nama_lengkap'],
                                    'status_kehidupan' => $isMeninggal ? 'meninggal' : 'hidup',
                                    'nik' => $isMeninggal ? null : ($anakData['nik'] ?? null),
                                    'jenis_kelamin' => $isMeninggal ? null : ($anakData['jenis_kelamin'] ?? 'L'),
                                    'tempat_lahir' => $isMeninggal ? null : ($anakData['tempat_tanggal_lahir'] ?? null),
                                    'alamat' => $isMeninggal ? null : ($anakData['alamat'] ?? null),
                                ]);
                            }
                        }
                    } elseif (($validated['memiliki_anak'] ?? null) === 'tidak_ada') {
                        $pewasiat->ahliWaris()->delete();
                    }
                }

                $pewasiat->refresh()->load(['pasangans', 'ahliWaris']);
            }

            $dokumenBaru = [];
            foreach ($documentKeys as $key) {
                if ($request->hasFile($key)) {
                    // Arsipkan dokumen versi sebelumnya tanpa menghapus record ataupun file fisiknya
                    $permohonan->dokumens()
                        ->where('jenis_dokumen', $key)
                        ->where('is_active', true)
                        ->update(['is_active' => false]);

                    $file = $request->file($key);
                    $path = $file->store("dokumens/{$permohonan->id}/revisi_{$nextRevisiKe}", 'local');

                    $newDoc = $permohonan->dokumens()->create([
                        'jenis_dokumen' => $key,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'status' => 'diunggah',
                        'is_revisi' => true,
                        'revisi_ke' => $nextRevisiKe,
                        'is_active' => true,
                    ]);

                    $dokumenBaru[] = [
                        'id' => $newDoc->id,
                        'jenis_dokumen' => $newDoc->jenis_dokumen,
                        'file_path' => $newDoc->file_path,
                        'original_name' => $newDoc->original_name,
                        'revisi_ke' => $nextRevisiKe,
                    ];
                }
            }

            $dataSesudah = $this->snapshotPewasiatData($pewasiat);

            PermohonanRevisi::create([
                'permohonan_id' => $permohonan->id,
                'user_id' => auth()->id(),
                'revisi_ke' => $nextRevisiKe,
                'alasan_revisi' => $permohonan->catatan_revisi,
                'diminta_oleh' => $permohonan->diverifikasi_oleh,
                'catatan_pemohon' => $validated['catatan_pemohon'] ?? null,
                'data_sebelum_revisi' => $dataSebelum,
                'data_sesudah_revisi' => $dataSesudah,
                'dokumen_sebelum_revisi' => $dokumenSebelum,
                'dokumen_revisi_baru' => $dokumenBaru,
                'submitted_at' => now(),
            ]);

            $permohonan->update([
                'status' => 'menunggu_verifikasi',
                'catatan_petugas' => "Pemohon telah mengirimkan perbaikan revisi ke-{$nextRevisiKe}. Data dan dokumen sebelum revisi tetap tersimpan pada riwayat.",
            ]);
        });

        AuditLogger::log(
            action: 'submit_revisi_pemohon',
            permohonan: $permohonan,
            description: "Pemohon {$request->user()->name} mengirimkan revisi ke-{$nextRevisiKe} untuk permohonan {$permohonan->nomor_permohonan} dengan tetap menyimpan data sebelum revisi.",
            resource: $permohonan,
            details: ['revisi_ke' => $nextRevisiKe]
        );

        return redirect()->route('permohonan.index')
            ->with('status', "Revisi ke-{$nextRevisiKe} untuk permohonan {$permohonan->nomor_permohonan} berhasil dikirim! Data dan dokumen sebelum revisi tetap tersimpan dengan aman.");
    }

    /**
     * Download the completed service document for a finished permohonan.
     */
    public function unduhDokumen(Request $request, Permohonan $permohonan): BinaryFileResponse|StreamedResponse
    {
        $user = $request->user();
        $isOwner = (int) $permohonan->user_id === (int) $user->id;
        $isStaff = $user->isBhpStaff();

        abort_unless($isOwner || $isStaff, 403, 'Anda tidak memiliki akses untuk mengunduh dokumen permohonan ini.');
        abort_unless($permohonan->status === 'selesai', 403, 'Dokumen hanya dapat diunduh apabila status layanan telah selesai.');

        $permohonan->load(['pewasiat', 'dokumens']);

        AuditLogger::log(
            action: 'unduh_dokumen_selesai',
            permohonan: $permohonan,
            description: "Pengguna {$user->name} mengunduh dokumen hasil layanan selesai untuk permohonan {$permohonan->nomor_permohonan}.",
            resource: $permohonan
        );

        $priorityTypes = ['dokumen_final', 'berita_acara', 'wasiat_tertutup', 'daftar_hadir', 'persetujuan_jadwal'];
        foreach ($priorityTypes as $type) {
            $doc = $permohonan->dokumens
                ->where('jenis_dokumen', $type)
                ->sortByDesc('id')
                ->first();

            if ($doc && filled($doc->file_path)) {
                $downloadResponse = $this->tryDownloadFromDisk($doc->file_path, $doc->original_name);
                if ($downloadResponse !== null) {
                    return $downloadResponse;
                }
            }
        }

        if (filled($permohonan->file_berita_acara)) {
            $downloadResponse = $this->tryDownloadFromDisk($permohonan->file_berita_acara, "Berita_Acara_{$permohonan->nomor_permohonan}.pdf");
            if ($downloadResponse !== null) {
                return $downloadResponse;
            }
        }

        $nomorLayanan = $permohonan->nomor_permohonan ?: "WST-{$permohonan->id}";
        $nomorBa = $permohonan->nomor_berita_acara ?: ($permohonan->data_berita_acara['nomor_ba'] ?? '-');
        $namaPewasiat = $permohonan->pewasiat?->nama_lengkap ?? '-';
        $fileName = 'Dokumen_Selesai_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $nomorLayanan).'.pdf';

        $pdfContent = $this->buildCompletionPdf($nomorLayanan, $nomorBa, $namaPewasiat, $permohonan->jenis_layanan_label);

        return response()->streamDownload(function () use ($pdfContent) {
            echo $pdfContent;
        }, $fileName, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Upload or replace payment proof photo/PDF for a permohonan (both paid and unpaid).
     */
    public function uploadBuktiBayar(Request $request, Permohonan $permohonan): RedirectResponse
    {
        abort_unless($permohonan->user_id === auth()->id(), 403);
        abort_if(
            $permohonan->dokumen_terkunci || in_array($permohonan->status, ['selesai', 'ditolak'], true),
            403,
            'Permohonan telah dikunci atau selesai dan tidak dapat diubah.'
        );

        $request->validate([
            'bukti_bayar' => $this->buktiBayarRules(required: true),
        ], $this->buktiBayarMessages());

        $this->storeBuktiBayarForPermohonan($request, $permohonan);

        return redirect()->route('permohonan.index')
            ->with('status', "Foto bukti bayar untuk permohonan {$permohonan->nomor_permohonan} berhasil diunggah.");
    }

    /**
     * Tampilkan kalender interaktif bagi pemohon untuk memilih jadwal pembukaan wasiat.
     */
    public function jadwal(Permohonan $permohonan): View|RedirectResponse
    {
        abort_unless($permohonan->user_id === auth()->id(), 403);

        if (! $permohonan->canPemohonChooseSchedule() && $permohonan->jadwal_pembukaan === null) {
            return redirect()->route('permohonan.index')
                ->with('error', 'Pemilihan jadwal hanya tersedia setelah berkas permohonan diverifikasi oleh Kurator Muda.');
        }

        $permohonan->load(['pewasiat', 'voucher']);

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $verifiedAt = JadwalPembukaanService::mudaVerifiedAt($permohonan);
        $earliestDate = JadwalPembukaanService::earliestSelectableDate($permohonan);
        $latestDate = JadwalPembukaanService::latestSelectableDate($permohonan);
        $slaDeadline = WorkingDaySlaService::computeKasiSla($permohonan)['deadline'];
        $bookedDates = JadwalPembukaanService::bookedDatesMap($permohonan->id);
        $timeSlots = JadwalPembukaanService::availableTimeSlots();
        $canEdit = $permohonan->canPemohonChooseSchedule();

        $currentSelectedDate = $permohonan->jadwal_pembukaan
            ? $permohonan->jadwal_pembukaan->copy()->setTimezone($tz)->format('Y-m-d')
            : null;
        $currentSelectedTime = $permohonan->jadwal_pembukaan
            ? $permohonan->jadwal_pembukaan->copy()->setTimezone($tz)->format('H:i')
            : '10:00';

        if (! in_array($currentSelectedTime, $timeSlots, true)) {
            $currentSelectedTime = '10:00';
        }

        return view('permohonan.jadwal', [
            'permohonan' => $permohonan,
            'verifiedAt' => $verifiedAt,
            'earliestDate' => $earliestDate,
            'latestDate' => $latestDate,
            'slaDeadline' => $slaDeadline,
            'bookedDates' => $bookedDates,
            'timeSlots' => $timeSlots,
            'canEdit' => $canEdit,
            'currentSelectedDate' => $currentSelectedDate,
            'currentSelectedTime' => $currentSelectedTime,
        ]);
    }

    /**
     * Simpan jadwal pembukaan wasiat yang dipilih pemohon pada kalender.
     */
    public function storeJadwal(Request $request, Permohonan $permohonan): RedirectResponse
    {
        abort_unless($permohonan->user_id === auth()->id(), 403);

        if (! $permohonan->canPemohonChooseSchedule()) {
            return redirect()->route('permohonan.index')
                ->with('error', 'Jadwal permohonan ini belum dibuka atau sudah dikunci oleh verifikator.');
        }

        $timeSlots = JadwalPembukaanService::availableTimeSlots();

        $validated = $request->validate([
            'tanggal_jadwal' => ['required', 'date_format:Y-m-d'],
            'waktu_jadwal' => ['required', 'string', Rule::in($timeSlots)],
        ], [
            'tanggal_jadwal.required' => 'Silakan pilih tanggal yang tersedia pada kalender.',
            'tanggal_jadwal.date_format' => 'Format tanggal jadwal tidak valid.',
            'waktu_jadwal.required' => 'Silakan pilih jam pelaksanaan pembukaan wasiat.',
            'waktu_jadwal.in' => 'Pilihan jam pelaksanaan tidak valid.',
        ]);

        $dateCheck = JadwalPembukaanService::validateSelectedDate($permohonan, $validated['tanggal_jadwal']);
        if (! $dateCheck['valid']) {
            return back()
                ->withErrors(['tanggal_jadwal' => $dateCheck['message']])
                ->withInput();
        }

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $scheduledAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            "{$validated['tanggal_jadwal']} {$validated['waktu_jadwal']}",
            $tz
        );

        $conflict = false;

        DB::transaction(function () use ($permohonan, $validated, $scheduledAt, &$conflict): void {
            if (JadwalPembukaanService::isDateBooked($validated['tanggal_jadwal'], $permohonan->id)) {
                $conflict = true;

                return;
            }

            $penjadwalan = $permohonan->data_penjadwalan ?? [];
            $penjadwalan['jadwal_dipilih_pemohon_at'] = now()->toIso8601String();
            $penjadwalan['jadwal_dipilih_pemohon_tanggal'] = $scheduledAt->copy()->locale('id')->translatedFormat('l, d F Y');
            $penjadwalan['jadwal_dipilih_pemohon_waktu'] = $scheduledAt->format('H.i').' WIB';

            $permohonan->update([
                'jadwal_pembukaan' => $scheduledAt,
                'tempat_pembukaan' => $permohonan->tempat_pembukaan ?: JadwalPembukaanService::DEFAULT_LOCATION,
                'data_penjadwalan' => $penjadwalan,
            ]);
        });

        if ($conflict) {
            return back()
                ->withErrors(['tanggal_jadwal' => 'Tanggal tersebut baru saja dibooking pemohon lain. Silakan pilih tanggal kosong lainnya di kalender.'])
                ->withInput();
        }

        $user = $request->user();
        $formattedLabel = $scheduledAt->copy()->locale('id')->translatedFormat('l, d F Y').', '.$scheduledAt->format('H.i').' WIB';

        AuditLogger::log(
            action: 'pilih_jadwal_pemohon',
            permohonan: $permohonan,
            description: "Pemohon {$user->name} memilih jadwal pembukaan wasiat untuk {$permohonan->nomor_permohonan} pada {$formattedLabel}.",
            resource: $permohonan,
            details: [
                'tanggal_jadwal' => $validated['tanggal_jadwal'],
                'waktu_jadwal' => $validated['waktu_jadwal'],
                'jadwal_pembukaan' => $scheduledAt->toIso8601String(),
            ]
        );

        return redirect()->route('permohonan.index')
            ->with('status', "Jadwal pembukaan wasiat untuk {$permohonan->nomor_permohonan} berhasil disimpan ({$formattedLabel}) dan diteruskan ke dashboard penjadwalan BHP.");
    }

    /**
     * Document key labels for validation and UI consistency.
     *
     * @return array<string, string>
     */
    private function documentAttributeLabels(): array
    {
        return [
            'surat_kuasa' => 'Surat Kuasa',
            'akta_kematian' => 'Akta Kematian',
            'surat_keterangan_wasiat' => 'Surat Keterangan Wasiat',
            'akta_penyimpanan_wasiat' => 'Akta Penyimpanan Wasiat',
            'buku_nikah' => 'Akta Perkawinan / Buku Nikah pewasiat',
            'akta_lahir_ktp_kk' => 'Akta Lahir, KTP dan KK Pasangan dan anak Pewasiat',
            'akta_kematian_pasangan' => 'Akta Kematian Pasangan Mendiang',
            'akta_kematian_anak' => 'Akta Kematian Anak Pewasiat',
            'penetapan_ganti_beda_nama' => 'Dokumen Penetapan Beda Nama / Ganti Nama',
            'dokumen_lainnya' => 'Dokumen lainnya',
        ];
    }

    /**
     * Snapshot Pewasiat, Pasangan, and AhliWaris state for non-destructive revision history.
     *
     * @return array<string, mixed>
     */
    private function snapshotPewasiatData(?Pewasiat $pewasiat): array
    {
        if (! $pewasiat) {
            return [];
        }

        return [
            'nama_lengkap' => $pewasiat->nama_lengkap,
            'ganti_nama' => $pewasiat->ganti_nama,
            'beda_nama' => $pewasiat->beda_nama,
            'nik' => $pewasiat->nik,
            'jenis_kelamin' => $pewasiat->jenis_kelamin,
            'tempat_lahir' => $pewasiat->tempat_lahir,
            'tanggal_lahir' => $pewasiat->tanggal_lahir?->format('Y-m-d'),
            'tempat_tinggal_terakhir' => $pewasiat->tempat_tinggal_terakhir,
            'tempat_kematian' => $pewasiat->tempat_kematian,
            'tanggal_kematian' => $pewasiat->tanggal_kematian?->format('Y-m-d'),
            'nomor_akta_kematian' => $pewasiat->nomor_akta_kematian,
            'tanggal_akta_kematian' => $pewasiat->tanggal_akta_kematian?->format('Y-m-d'),
            'pejabat_pembuat_akta_kematian' => $pewasiat->pejabat_pembuat_akta_kematian,
            'nomor_surat_dpw' => $pewasiat->nomor_surat_dpw,
            'tanggal_surat_dpw' => $pewasiat->tanggal_surat_dpw?->format('Y-m-d'),
            'status_pencatatan' => $pewasiat->status_pencatatan,
            'nomor_akta_penyimpanan' => $pewasiat->nomor_akta_penyimpanan,
            'tanggal_akta_penyimpanan' => $pewasiat->tanggal_akta_penyimpanan?->format('Y-m-d'),
            'nama_notaris' => $pewasiat->nama_notaris,
            'kedudukan_notaris' => $pewasiat->kedudukan_notaris,
            'status_kawin' => $pewasiat->status_kawin,
            'pasangans' => $pewasiat->pasangans->map(fn (Pasangan $p): array => [
                'nama_lengkap' => $p->nama_lengkap,
                'status_kehidupan' => $p->status_kehidupan ?? 'hidup',
                'nik' => $p->nik,
                'jenis_kelamin' => $p->jenis_kelamin,
                'bukti_perkawinan' => $p->bukti_perkawinan,
                'nomor_bukti_perkawinan' => $p->nomor_bukti_perkawinan,
                'tanggal_kawin' => $p->tanggal_kawin?->format('Y-m-d'),
                'tempat_kawin' => $p->tempat_kawin,
                'pejabat_pembuat_bukti' => $p->pejabat_pembuat_bukti,
            ])->values()->all(),
            'ahli_waris' => $pewasiat->ahliWaris->map(fn (AhliWaris $a): array => [
                'nama_lengkap' => $a->nama_lengkap,
                'status_kehidupan' => $a->status_kehidupan ?? 'hidup',
                'nik' => $a->nik,
                'jenis_kelamin' => $a->jenis_kelamin,
                'tempat_lahir' => $a->tempat_lahir,
                'alamat' => $a->alamat,
            ])->values()->all(),
        ];
    }

    /**
     * Try downloading an existing file from local or public storage disk.
     */
    private function tryDownloadFromDisk(string $filePath, ?string $downloadName = null): ?BinaryFileResponse
    {
        $disk = null;
        if (Storage::disk('local')->exists($filePath)) {
            $disk = 'local';
        } elseif (Storage::disk('public')->exists($filePath)) {
            $disk = 'public';
        }

        if ($disk === null) {
            return null;
        }

        $fullPath = Storage::disk($disk)->path($filePath);
        $rawName = $downloadName ?: basename($filePath);
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $rawName) ?: 'dokumen.pdf';

        return response()->download($fullPath, $safeName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Build a minimal valid PDF certificate for completed services when no physical final file is attached yet.
     */
    private function buildCompletionPdf(string $nomorLayanan, string $nomorBa, string $namaPewasiat, string $jenisLayanan): string
    {
        $escape = static fn (string $value): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);

        $lines = [
            'KEMENTERIAN HUKUM REPUBLIK INDONESIA',
            'BALAI HARTA PENINGGALAN SURABAYA',
            'DOKUMEN HASIL LAYANAN SELESAI',
            'Nomor Permohonan : '.$escape($nomorLayanan),
            'Jenis Layanan    : '.$escape($jenisLayanan),
            'Nama Pewasiat    : '.$escape($namaPewasiat),
            'Nomor Berita Acara: '.$escape($nomorBa),
            'Status Layanan   : SELESAI',
        ];

        $stream = '';
        $y = 770;
        foreach ($lines as $idx => $line) {
            $fontSize = $idx < 2 ? 13 : ($idx === 2 ? 12 : 10);
            $stream .= "BT /F1 {$fontSize} Tf 50 {$y} Td ({$line}) Tj ET\n";
            $y -= ($idx < 3 ? 24 : 20);
        }

        $len = strlen($stream);

        return "%PDF-1.4\n"
            ."1 0 obj << /Title (Dokumen Selesai {$escape($nomorLayanan)}) /Creator (PanduBHP Surabaya) >> endobj\n"
            ."2 0 obj << /Type /Catalog /Pages 3 0 R >> endobj\n"
            ."3 0 obj << /Type /Pages /Kids [4 0 R] /Count 1 >> endobj\n"
            ."4 0 obj << /Type /Page /Parent 3 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 6 0 R >> >> /Contents 5 0 R >> endobj\n"
            ."5 0 obj << /Length {$len} >> stream\n{$stream}endstream\nendobj\n"
            ."6 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."xref\n0 7\n0000000000 65535 f \n"
            ."trailer << /Size 7 /Root 2 0 R >>\nstartxref\n500\n%%EOF";
    }

    /**
     * Guard against tampering with locked, rejected, completed, or actively processed applications.
     */
    private function ensurePermohonanEditableByPemohon(Permohonan $permohonan): void
    {
        if ($permohonan->dokumen_terkunci || ! in_array($permohonan->status, ['draft', 'revisi', 'menunggu_voucher'], true)) {
            abort(403, 'Berkas permohonan sedang diproses atau telah dikunci dan tidak dapat diubah.');
        }
    }

    /**
     * Validation rules for uploading payment proof files.
     *
     * @return array<int, string>
     */
    private function buktiBayarRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:jpg,jpeg,png,pdf',
            'max:5120',
        ];
    }

    /**
     * Validation messages for uploading payment proof files.
     *
     * @return array<string, string>
     */
    private function buktiBayarMessages(): array
    {
        return [
            'bukti_bayar.required' => 'Foto atau berkas bukti sudah bayar wajib diunggah.',
            'bukti_bayar.file' => 'Bukti bayar harus berupa file yang valid.',
            'bukti_bayar.mimes' => 'Format bukti bayar harus berupa foto (JPG, JPEG, PNG) atau PDF.',
            'bukti_bayar.max' => 'Ukuran file bukti bayar maksimal 5MB.',
        ];
    }

    /**
     * Store payment proof file on private disk, attach to voucher, and write audit log.
     */
    private function storeBuktiBayarForPermohonan(Request $request, Permohonan $permohonan): Voucher
    {
        $filePath = $request->file('bukti_bayar')->store("vouchers/{$permohonan->id}", 'local');

        $voucher = $permohonan->voucher()->first();

        if ($voucher) {
            if (! empty($voucher->file_voucher)) {
                Storage::disk('local')->delete($voucher->file_voucher);
            }

            $voucher->update([
                'file_voucher' => $filePath,
                'nominal' => $voucher->nominal ?: Voucher::DEFAULT_TARIF_PNBP,
            ]);
        } else {
            $voucher = $permohonan->voucher()->create([
                'nomor_voucher' => 'PENDING-'.$permohonan->id.'-'.strtoupper(bin2hex(random_bytes(3))),
                'nominal' => Voucher::DEFAULT_TARIF_PNBP,
                'status_pembayaran' => 'belum_bayar',
                'file_voucher' => $filePath,
            ]);
        }

        $user = $request->user();
        AuditLogger::log(
            action: 'upload_bukti_bayar',
            permohonan: $permohonan,
            description: "Pemohon {$user->name} mengunggah foto bukti bayar untuk permohonan {$permohonan->nomor_permohonan}.",
            resource: $voucher,
            details: ['file_voucher' => $filePath, 'status_pembayaran' => $voucher->status_pembayaran]
        );

        return $voucher;
    }
}
