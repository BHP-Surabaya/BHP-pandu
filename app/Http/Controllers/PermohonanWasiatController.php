<?php

namespace App\Http\Controllers;

use App\Models\AhliWaris;
use App\Models\Pasangan;
use App\Models\Permohonan;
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

class PermohonanWasiatController extends Controller
{
    /**
     * Display a listing of user's permohonan.
     */
    public function index(): View
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        $permohonans = Permohonan::with(['pewasiat', 'voucher', 'sidangRoom'])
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

        $validated = $request->validate([
            // Seksi I: Informasi Pewasiat
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'dahulu_bernama' => ['nullable', 'string', 'max:255'],
            'alias' => ['nullable', 'string', 'max:255'],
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
            'pasangans.*.nama_lengkap' => ['nullable', 'string', 'max:255'],
            'pasangans.*.nik' => ['nullable', 'string', 'max:16'],
            'pasangans.*.jenis_kelamin' => ['nullable', 'in:L,P'],

            // Seksi VI: Informasi Anak Pewasiat
            'memiliki_anak' => ['required', 'in:tidak_ada,ada'],
            'anak' => ['nullable', 'array'],
            'anak.*.nama_lengkap' => ['nullable', 'string', 'max:255'],
            'anak.*.nik' => ['nullable', 'string', 'max:16'],
            'anak.*.jenis_kelamin' => ['nullable', 'in:L,P'],
            'anak.*.tempat_tanggal_lahir' => ['nullable', 'string', 'max:255'],
            'anak.*.alamat' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, &$permohonan) {
            // Generate Nomor Permohonan unik
            $nomorPermohonan = 'WST-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));

            $permohonan = Permohonan::create([
                'user_id' => auth()->id(),
                'nomor_permohonan' => $nomorPermohonan,
                'status' => 'draft',
            ]);

            $pewasiat = Pewasiat::create([
                'permohonan_id' => $permohonan->id,
                'nama_lengkap' => $validated['nama_lengkap'],
                'dahulu_bernama' => $validated['dahulu_bernama'] ?? null,
                'alias' => $validated['alias'] ?? null,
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

            // Simpan Data Pasangan jika status Kawin
            if ($validated['status_kawin'] === 'kawin' && ! empty($validated['pasangans'])) {
                foreach ($validated['pasangans'] as $pasanganData) {
                    if (! empty($pasanganData['nama_lengkap'])) {
                        Pasangan::create([
                            'pewasiat_id' => $pewasiat->id,
                            'nama_lengkap' => $pasanganData['nama_lengkap'],
                            'nik' => $pasanganData['nik'] ?? '',
                            'jenis_kelamin' => $pasanganData['jenis_kelamin'] ?? 'P',
                            'bukti_perkawinan' => $validated['jenis_dokumen_perkawinan'] ?? null,
                            'nomor_bukti_perkawinan' => $validated['nomor_dokumen_perkawinan'] ?? null,
                            'tanggal_kawin' => $validated['tanggal_perkawinan'] ?? null,
                            'tempat_kawin' => $validated['tempat_perkawinan'] ?? null,
                            'pejabat_pembuat_bukti' => $validated['instansi_penerbit_perkawinan'] ?? null,
                        ]);
                    }
                }
            }

            // Simpan Data Anak jika memiliki anak kandung
            if ($validated['memiliki_anak'] === 'ada' && ! empty($validated['anak'])) {
                foreach ($validated['anak'] as $anakData) {
                    if (! empty($anakData['nama_lengkap'])) {
                        AhliWaris::create([
                            'pewasiat_id' => $pewasiat->id,
                            'nama_lengkap' => $anakData['nama_lengkap'],
                            'nik' => $anakData['nik'] ?? null,
                            'jenis_kelamin' => $anakData['jenis_kelamin'] ?? 'L',
                            'tempat_lahir' => $anakData['tempat_tanggal_lahir'] ?? null,
                            'alamat' => $anakData['alamat'] ?? null,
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

        $permohonan->load(['dokumens', 'pewasiat']);
        $dokumens = $permohonan->dokumens->keyBy('jenis_dokumen');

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

        $documentAttributes = [
            'surat_kuasa' => 'Surat Kuasa',
            'akta_kematian' => 'Akta Kematian',
            'surat_keterangan_wasiat' => 'Surat Keterangan Wasiat',
            'akta_penyimpanan_wasiat' => 'Akta Penyimpanan Wasiat',
            'buku_nikah' => 'Akta Perkawinan / Buku Nikah pewasiat',
            'akta_lahir_ktp_kk' => 'Akta Lahir, KTP dan KK Pasangan dan anak Pewasiat',
            'dokumen_lainnya' => 'Dokumen lainnya',
        ];

        $requiredKeys = [
            'surat_kuasa',
            'akta_kematian',
            'surat_keterangan_wasiat',
            'akta_penyimpanan_wasiat',
            'buku_nikah',
            'akta_lahir_ktp_kk',
        ];

        $existingDocs = $permohonan->dokumens()->pluck('jenis_dokumen')->all();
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
                $existingDoc = $permohonan->dokumens()->where('jenis_dokumen', $key)->first();
                if ($existingDoc?->file_path) {
                    Storage::disk('local')->delete($existingDoc->file_path);
                }

                $file = $request->file($key);
                $path = $file->store("dokumens/{$permohonan->id}", 'local');

                $permohonan->dokumens()->updateOrCreate(
                    ['jenis_dokumen' => $key],
                    [
                        'file_path' => $path,
                        'status' => 'diunggah',
                    ]
                );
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

        $permohonan->load(['pewasiat.pasangans', 'pewasiat.ahliWaris', 'dokumens', 'voucher', 'user']);
        $dokumens = $permohonan->dokumens->keyBy('jenis_dokumen');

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
