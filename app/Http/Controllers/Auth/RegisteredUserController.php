<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WilayahIndonesiaService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $isNotaris = $request->pekerjaan_select === 'Notaris' || $request->pekerjaan === 'Notaris';
        $isPengacara = in_array($request->pekerjaan_select, ['Pengacara', 'Advokat']) || in_array($request->pekerjaan, ['Pengacara', 'Advokat']);

        $hasStructuredKantor = $isNotaris && $request->filled('kantor_provinsi_kode');
        $validProvinceCodes = array_column(WilayahIndonesiaService::provinces(), 'kode');

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'nik' => ['required', 'string', 'max:16'],
            'phone' => ['required', 'string', 'max:20'],
            'pekerjaan' => ['nullable', 'string', 'max:255'],
            'pekerjaan_select' => ['required_without:pekerjaan', 'nullable', 'string', 'max:100'],
            'pekerjaan_custom' => ['nullable', 'required_if:pekerjaan_select,Lainnya', 'string', 'max:255'],
            'sk_notaris' => [Rule::requiredIf($isNotaris), 'nullable', 'file', 'mimes:pdf', 'max:25600'],
            'ba_sumpah_notaris' => [Rule::requiredIf($isNotaris), 'nullable', 'file', 'mimes:pdf', 'max:25600'],
            'berita_acara_sumpah' => [Rule::requiredIf($isPengacara), 'nullable', 'file', 'mimes:pdf', 'max:25600'],
            'id_card_pengacara' => [Rule::requiredIf($isPengacara), 'nullable', 'file', 'mimes:pdf', 'max:25600'],
            'kantor_provinsi_kode' => [Rule::requiredIf($isNotaris && ! $request->filled('alamat_kantor')), 'nullable', 'string', Rule::in($validProvinceCodes)],
            'kantor_kabupaten_kode' => [Rule::requiredIf($hasStructuredKantor), 'nullable', 'string', 'max:10'],
            'kantor_kecamatan' => ['nullable', 'string', 'max:150'],
            'kantor_kelurahan' => ['nullable', 'string', 'max:150'],
            'kantor_detail_alamat' => [Rule::requiredIf($hasStructuredKantor), 'nullable', 'string', 'max:500'],
            'alamat_kantor' => [Rule::requiredIf(($isNotaris && ! $hasStructuredKantor) || $isPengacara), 'nullable', 'string', 'max:1000'],
            'alamat_ktp' => ['required', 'string'],
            'alamat_domisili' => ['required_without:domisili_sama_ktp', 'nullable', 'string'],
            'domisili_sama_ktp' => ['nullable'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'pekerjaan_select.required_without' => 'Jenis akun / pekerjaan wajib dipilih.',
            'alamat_ktp.required' => 'Alamat lengkap sesuai KTP wajib diisi.',
            'alamat_domisili.required_without' => 'Alamat domisili wajib diisi.',
            'terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan serta Kebijakan Privasi.',
            'sk_notaris.required' => 'Berkas SK Notaris wajib diunggah untuk pendaftar Notaris.',
            'sk_notaris.file' => 'Berkas SK Notaris harus berupa file dokumen valid.',
            'sk_notaris.mimes' => 'Format berkas SK Notaris wajib berupa PDF.',
            'sk_notaris.max' => 'Ukuran berkas SK Notaris maksimal 25MB.',
            'sk_notaris.uploaded' => 'Berkas SK Notaris gagal diunggah. Pastikan ukuran berkas di bawah 25MB dan file tidak rusak.',
            'ba_sumpah_notaris.required' => 'Berkas BA Sumpah Notaris wajib diunggah untuk pendaftar Notaris.',
            'ba_sumpah_notaris.file' => 'Berkas BA Sumpah Notaris harus berupa file dokumen valid.',
            'ba_sumpah_notaris.mimes' => 'Format berkas BA Sumpah Notaris wajib berupa PDF.',
            'ba_sumpah_notaris.max' => 'Ukuran berkas BA Sumpah Notaris maksimal 25MB.',
            'ba_sumpah_notaris.uploaded' => 'Berkas BA Sumpah Notaris gagal diunggah. Pastikan ukuran berkas di bawah 25MB dan file tidak rusak.',
            'berita_acara_sumpah.required' => 'Berkas Berita Acara Sumpah dari Pengadilan Tinggi wajib diunggah untuk pendaftar Pengacara.',
            'berita_acara_sumpah.file' => 'Berkas Berita Acara Sumpah harus berupa file dokumen valid.',
            'berita_acara_sumpah.mimes' => 'Format berkas Berita Acara Sumpah wajib berupa PDF.',
            'berita_acara_sumpah.max' => 'Ukuran berkas Berita Acara Sumpah maksimal 25MB.',
            'berita_acara_sumpah.uploaded' => 'Berkas Berita Acara Sumpah gagal diunggah. Pastikan ukuran berkas di bawah 25MB dan file tidak rusak.',
            'id_card_pengacara.required' => 'Berkas ID Card Pengacara wajib diunggah untuk pendaftar Pengacara.',
            'id_card_pengacara.file' => 'Berkas ID Card Pengacara harus berupa file dokumen valid.',
            'id_card_pengacara.mimes' => 'Format berkas ID Card Pengacara wajib berupa PDF.',
            'id_card_pengacara.max' => 'Ukuran berkas ID Card Pengacara maksimal 25MB.',
            'id_card_pengacara.uploaded' => 'Berkas ID Card Pengacara gagal diunggah. Pastikan ukuran berkas di bawah 25MB dan file tidak rusak.',
            'kantor_provinsi_kode.required' => 'Provinsi alamat kantor notaris wajib dipilih.',
            'kantor_kabupaten_kode.required' => 'Kabupaten / Kota alamat kantor notaris wajib dipilih.',
            'kantor_detail_alamat.required' => 'Detail jalan/nomor alamat kantor notaris wajib diisi.',
            'alamat_kantor.required' => 'Alamat kantor wajib diisi untuk pendaftar Notaris atau Pengacara.',
        ]);

        $kantorProvinsiKode = null;
        $kantorProvinsiNama = null;
        $kantorKabupatenKode = null;
        $kantorKabupatenNama = null;
        $kantorKecamatan = null;
        $kantorKelurahan = null;
        $kantorDetailAlamat = null;
        $kantorWilayahVisit = null;

        if ($hasStructuredKantor) {
            $provinsi = WilayahIndonesiaService::findProvince((string) $request->input('kantor_provinsi_kode'));
            $kabupaten = WilayahIndonesiaService::findRegency(
                (string) $request->input('kantor_provinsi_kode'),
                (string) $request->input('kantor_kabupaten_kode')
            );

            if ($kabupaten === null) {
                throw ValidationException::withMessages([
                    'kantor_kabupaten_kode' => 'Kabupaten / Kota yang dipilih tidak sesuai dengan provinsi.',
                ]);
            }

            $kantorProvinsiKode = $provinsi['kode'];
            $kantorProvinsiNama = $provinsi['nama'];
            $kantorKabupatenKode = $kabupaten['kode'];
            $kantorKabupatenNama = $kabupaten['nama'];
            $kantorKecamatan = trim((string) $request->input('kantor_kecamatan')) ?: null;
            $kantorKelurahan = trim((string) $request->input('kantor_kelurahan')) ?: null;
            $kantorDetailAlamat = trim((string) $request->input('kantor_detail_alamat'));
            $kantorWilayahVisit = $provinsi['wilayah_visit'];
        }

        $pekerjaan = $request->pekerjaan;
        if (blank($pekerjaan)) {
            $pekerjaan = $request->pekerjaan_select === 'Lainnya'
                ? $request->pekerjaan_custom
                : $request->pekerjaan_select;
        }

        $alamatKtp = $request->alamat_ktp;
        $alamatDomisili = $request->alamat_domisili;
        if ($request->boolean('domisili_sama_ktp') || ($request->has('domisili_sama_ktp') && blank($alamatDomisili))) {
            $alamatDomisili = $alamatKtp;
        }

        $skNotarisPath = null;
        if ($request->hasFile('sk_notaris')) {
            $skNotarisPath = $request->file('sk_notaris')->store('sk_notaris', 'local');
        }

        $baSumpahPath = null;
        if ($request->hasFile('ba_sumpah_notaris')) {
            $baSumpahPath = $request->file('ba_sumpah_notaris')->store('berita_acara_sumpah', 'local');
        } elseif ($request->hasFile('berita_acara_sumpah')) {
            $baSumpahPath = $request->file('berita_acara_sumpah')->store('berita_acara_sumpah', 'local');
        }

        $idCardPengacaraPath = null;
        if ($request->hasFile('id_card_pengacara')) {
            $idCardPengacaraPath = $request->file('id_card_pengacara')->store('id_card_pengacara', 'local');
        }

        if ($hasStructuredKantor) {
            $alamatKantor = WilayahIndonesiaService::formatFullAddress(
                $kantorDetailAlamat,
                $kantorKelurahan,
                $kantorKecamatan,
                $kantorKabupatenNama,
                $kantorProvinsiNama,
            );
        } elseif ($isNotaris || $isPengacara) {
            $alamatKantor = $request->alamat_kantor;
            if ($isNotaris && filled($alamatKantor)) {
                $kantorWilayahVisit = WilayahIndonesiaService::inferWilayahVisitFromAddress($alamatKantor);
            }
        } else {
            $alamatKantor = null;
        }

        $jenisAkun = 'perorangan';
        $statusVerifikasi = 'terverifikasi';
        $statusAkun = 'perorangan';

        if ($isNotaris) {
            $jenisAkun = 'notaris';
            $statusVerifikasi = 'menunggu_verifikasi';
            $statusAkun = 'perorangan';
        } elseif ($isPengacara) {
            $jenisAkun = 'pengacara';
            $statusVerifikasi = 'menunggu_verifikasi';
            $statusAkun = 'perorangan';
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'nik' => $request->nik,
            'phone' => $request->phone,
            'pekerjaan' => $pekerjaan,
            'jenis_akun' => $jenisAkun,
            'status_akun' => $statusAkun,
            'status_verifikasi' => $statusVerifikasi,
            'alamat_ktp' => $alamatKtp,
            'alamat_domisili' => $alamatDomisili,
            'sk_notaris' => $skNotarisPath,
            'sk_ppat' => null,
            'berita_acara_sumpah' => $baSumpahPath,
            'id_card_pengacara' => $idCardPengacaraPath,
            'alamat_kantor' => $alamatKantor,
            'kantor_provinsi_kode' => $kantorProvinsiKode,
            'kantor_provinsi_nama' => $kantorProvinsiNama,
            'kantor_kabupaten_kode' => $kantorKabupatenKode,
            'kantor_kabupaten_nama' => $kantorKabupatenNama,
            'kantor_kecamatan' => $kantorKecamatan,
            'kantor_kelurahan' => $kantorKelurahan,
            'kantor_detail_alamat' => $kantorDetailAlamat,
            'kantor_wilayah_visit' => $kantorWilayahVisit,
            'password' => Hash::make($request->password),
            'role' => 'pemohon',
        ]);

        event(new Registered($user));

        $statusMsg = ($isNotaris || $isPengacara)
            ? 'Registrasi berhasil! Tautan aktivasi akun telah dikirimkan ke email '.$user->email.'. Silakan aktifkan email Anda. Pengajuan verifikasi profesi '.ucfirst($jenisAkun).' akan ditinjau oleh Master Admin.'
            : 'Registrasi berhasil! Tautan aktivasi akun telah dikirimkan ke email '.$user->email.'. Silakan periksa kotak masuk atau spam email Anda untuk mengaktifkan akun.';

        return redirect()->route('login')->with('status', $statusMsg);
    }
}
