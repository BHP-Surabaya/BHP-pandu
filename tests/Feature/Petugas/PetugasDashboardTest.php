<?php

namespace Tests\Feature\Petugas;

use App\Models\AhliWaris;
use App\Models\Dokumen;
use App\Models\Pasangan;
use App\Models\Permohonan;
use App\Models\Pewasiat;
use App\Models\User;
use App\Services\VerifikasiChecklistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PetugasDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createPetugasUser(): User
    {
        return User::factory()->create([
            'name' => 'Iman, S.H.',
            'email' => 'jfkk.pertama@pandubhp.go.id',
            'role' => 'petugas',
            'pekerjaan' => 'Kurator Keperdataan Pertama',
            'status_akun' => 'petugas',
            'status_verifikasi' => 'terverifikasi',
            'email_verified_at' => now(),
        ]);
    }

    private function createPemohonUser(): User
    {
        return User::factory()->create([
            'name' => 'Nadia Prameswari',
            'role' => 'pemohon',
            'email_verified_at' => now(),
        ]);
    }

    private function createPermohonan(User $pemohon): Permohonan
    {
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'W15.AHU.AH.06.09-00024',
            'status' => 'menunggu_verifikasi',
        ]);

        Pewasiat::create([
            'permohonan_id' => $permohonan->id,
            'nama_lengkap' => 'Alm. Soetrisno',
            'nik' => '3578011708520001',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1952-08-17',
            'tempat_tinggal_terakhir' => 'Kota Surabaya',
            'tempat_kematian' => 'Surabaya',
            'tanggal_kematian' => '2025-01-12',
            'nomor_akta_kematian' => '3578-KM-2025-00891',
            'tanggal_akta_kematian' => '2025-01-15',
            'pejabat_pembuat_akta_kematian' => 'Disdukcapil Surabaya',
            'nomor_surat_dpw' => 'AHU.2.AH.04.01-14022025/DPW',
            'tanggal_surat_dpw' => '2025-02-14',
            'status_pencatatan' => 'Terdaftar',
            'nomor_akta_penyimpanan' => 'WST-12/NOT-SBY/2019',
            'tanggal_akta_penyimpanan' => '2019-11-05',
            'nama_notaris' => 'Bambang Sugiharto, S.H., M.Kn.',
            'kedudukan_notaris' => 'Surabaya',
            'status_kawin' => 'kawin',
        ]);

        return $permohonan;
    }

    public function test_petugas_dashboard_redirects_unauthenticated_user_to_login(): void
    {
        $response = $this->get(route('petugas.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_pemohon_cannot_access_petugas_dashboard(): void
    {
        $pemohon = $this->createPemohonUser();

        $response = $this->actingAs($pemohon)->get(route('petugas.dashboard'));

        $response->assertForbidden();
    }

    public function test_petugas_is_redirected_to_petugas_dashboard_from_root_dashboard(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)->get(route('dashboard'));

        $response->assertRedirect(route('petugas.dashboard'));
    }

    public function test_petugas_dashboard_renders_with_menu_utama_and_verifikasi_persyaratan(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $response->assertOk();
        $response->assertSee('MENU UTAMA');
        $response->assertSee('JFKK PERTAMA');
        $response->assertSee('Kurator Keperdataan Pertama');
        $response->assertDontSee('Iman, S.H.');
        $response->assertSeeInOrder([
            'Verifikasi Persyaratan',
            'Proses Barcode',
            'History Verifikasi',
            'History Barcode',
        ], false);
        $response->assertDontSee('Gateway End-Process');
        $response->assertDontSee('Pulihkan Data Awal');
        $response->assertDontSee('bg-blue-400 text-blue-950', false);
        $response->assertDontSee('bg-emerald-400 text-emerald-950', false);
    }

    public function test_petugas_history_page_renders_successfully(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)->get(route('petugas.history'));

        $response->assertOk();
        $response->assertSee('History Verifikasi');
        $response->assertSee('MENU UTAMA');
    }

    public function test_petugas_can_view_verifikasi_detail_page(): void
    {
        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($petugas)->get(route('petugas.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertOk();
        $response->assertSee('Data Input Pemohon');
        $response->assertSee('Dokumen Persyaratan');
        $response->assertSee('Verifikasi Data Input dan Persyaratan');
        $response->assertSee('Nadia Prameswari');
        $response->assertSee('Kutipan Akta Kematian Pewasiat.pdf');
        $response->assertSee('Permohonan diajukan oleh Notaris');
        $response->assertSee('Verifikasi Data Pewasiat');
        $response->assertSee('Daftar Pusat Wasiat, Ditjen AHU');
        $response->assertSee('Verifikasi data dan informasi para Ahli Waris');
        $response->assertSeeInOrder([
            'lg:h-[calc(100vh-3.75rem)]',
            'lg:grid-cols-12',
            'lg:col-span-7',
            'Data Input Pemohon',
            'lg:h-[380px]',
            'Dokumen Persyaratan',
            'Verifikasi Data Input dan Persyaratan',
            'lg:flex-1 lg:min-h-0 lg:overflow-y-auto',
            'lg:col-span-5',
        ], false);
        $response->assertSee('Keterangan Perbaikan (Poin 1.a)');
        $response->assertSee('Kirim Permintaan Perbaikan ke Pemohon');
        $response->assertSee('Lolos Semua (Iya) — Lanjutkan ke Kurator Muda');
        $response->assertSee('<input type="hidden" name="status"', false);
        $response->assertDontSee('Hasil Telaah Persyaratan');
        $response->assertDontSee('Setujui Persyaratan Dokumen');
        $response->assertDontSee('Minta Perbaikan / Revisi ke Pemohon');
        $response->assertDontSee('Otomatis diarahkan ke perbaikan pemohon');
        $response->assertDontSee('Catatan Tambahan Verifikator');
    }

    public function test_pemohon_cannot_view_verifikasi_detail_page(): void
    {
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($pemohon)->get(route('petugas.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertForbidden();
    }

    public function test_petugas_can_process_tindak_lanjut_verifikasi(): void
    {
        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($petugas)->post(route('petugas.tindak-lanjut', ['id' => $permohonan->id]), [
            'status' => 'disetujui',
            'catatan' => 'Berkas persyaratan lengkap.',
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_petugas_can_view_in_page_qr_scanner_elements_for_akta_kematian(): void
    {
        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($petugas)->get(route('petugas.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertOk();
        $response->assertSee('Pindai QR Akta Kematian (Web Scan)');
        $response->assertSee('Verifikasi Barcode Surat Kematian');
        $response->assertSee('Pindai Berkas Digital (Auto-Decode)');
        $response->assertSee('TTE DUKCAPIL VALID');
        $response->assertSee('Terapkan & Setujui Poin 2.a', false);
    }

    public function test_petugas_tindak_lanjut_with_tidak_compiles_revision_notes_for_pemohon(): void
    {
        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $payload = [
            'status' => 'revisi',
            'catatan' => 'Mohon lengkapi dalam 3 hari kerja.',
            'p_1_a' => 'iya',
            'p_2_a' => 'tidak',
            'perbaikan' => [
                'p_2_a' => 'Barcode surat kematian buram dan gagal discan.',
            ],
        ];

        $response = $this->actingAs($petugas)->post(route('petugas.tindak-lanjut', ['id' => $permohonan->id]), $payload);

        $response->assertRedirect(route('petugas.dashboard'));
        $response->assertSessionHas('success');

        $permohonan->refresh();
        $this->assertSame('revisi', $permohonan->status);
        $this->assertNull($permohonan->catatan_petugas);
        $this->assertStringContainsString('Poin 2.a', (string) $permohonan->catatan_revisi);
        $this->assertStringContainsString('Barcode surat kematian buram dan gagal discan.', (string) $permohonan->catatan_revisi);
        $this->assertStringContainsString('Mohon lengkapi dalam 3 hari kerja.', (string) $permohonan->catatan_revisi);
    }

    public function test_petugas_tindak_lanjut_requires_keterangan_perbaikan_when_tidak_is_selected(): void
    {
        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($petugas)
            ->from(route('petugas.verifikasi.show', ['id' => $permohonan->id]))
            ->post(route('petugas.tindak-lanjut', ['id' => $permohonan->id]), [
                'status' => 'revisi',
                'p_2_a' => 'tidak',
                'perbaikan' => [
                    'p_2_a' => '',
                ],
            ]);

        $response->assertRedirect(route('petugas.verifikasi.show', ['id' => $permohonan->id]));
        $response->assertSessionHasErrors('perbaikan.p_2_a');
    }

    public function test_petugas_tindak_lanjut_rejects_approval_when_checklist_has_tidak_or_is_incomplete(): void
    {
        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $withTidak = $this->actingAs($petugas)->post(route('petugas.tindak-lanjut', ['id' => $permohonan->id]), [
            'status' => 'disetujui',
            'p_1_a' => 'tidak',
            'perbaikan' => ['p_1_a' => 'Belum bermaterai'],
        ]);
        $withTidak->assertSessionHasErrors('status');

        $incomplete = $this->actingAs($petugas)->post(route('petugas.tindak-lanjut', ['id' => $permohonan->id]), [
            'status' => 'disetujui',
            'p_1_a' => 'iya',
            'p_1_b' => null,
        ]);
        $incomplete->assertSessionHasErrors('status');
    }

    public function test_petugas_tindak_lanjut_all_iya_forwards_permohonan_to_kurator_muda(): void
    {
        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);
        $muda = User::factory()->create([
            'name' => 'Lutfy, S.H.',
            'role' => 'kurator_muda',
            'email_verified_at' => now(),
        ]);

        $payload = ['status' => 'disetujui'];
        foreach (array_keys(VerifikasiChecklistService::flatItems()) as $key) {
            $payload[$key] = 'iya';
        }

        $response = $this->actingAs($petugas)->post(route('petugas.tindak-lanjut', ['id' => $permohonan->id]), $payload);

        $response->assertRedirect(route('petugas.dashboard'));
        $response->assertSessionHas('success');
        $this->assertStringContainsString('Kurator Muda', (string) session('success'));

        $permohonan->refresh();
        $this->assertSame('disetujui_pertama', $permohonan->status);
        $this->assertNull($permohonan->catatan_revisi);

        $mudaPage = $this->actingAs($muda)->get(route('muda.dashboard'));
        $mudaPage->assertOk();
        $mudaPage->assertSee($permohonan->nomor_permohonan);
    }

    public function test_petugas_verifikasi_detail_uses_real_uploaded_document_previews(): void
    {
        Storage::fake('local');

        $petugas = $this->createPetugasUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $storedPath = UploadedFile::fake()->createWithContent('akta_kematian.pdf', "%PDF-1.4\n".str_repeat('A', 2039))
            ->store("dokumens/{$permohonan->id}", 'local');

        $dokAda = Dokumen::create([
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'akta_kematian',
            'file_path' => $storedPath,
            'status' => 'diunggah',
        ]);

        $dokHilang = Dokumen::create([
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'surat_kuasa',
            'file_path' => "dokumens/{$permohonan->id}/hilang.pdf",
            'status' => 'diunggah',
        ]);

        $response = $this->actingAs($petugas)->get(route('petugas.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertOk();
        $response->assertSee('<iframe :src="currentDocPreviewUrl"', false);
        $response->assertSee('#navpanes=0&view=FitH', false);
        $response->assertSee(route('secure.dokumen.show', $dokAda->id));
        $response->assertSee(route('secure.dokumen.download', $dokAda->id));
        $response->assertDontSee('Drs. H. Hendro, M.Si');
        $response->assertDontSee('RSUD Dr. Soetomo Surabaya');
        $response->assertDontSee('Integritas Berkas Valid');

        $dokList = $response->viewData('layanan')['dokumen_list'];
        $this->assertCount(2, $dokList);
        $this->assertTrue($dokList[0]['has_file']);
        $this->assertSame('2 KB', $dokList[0]['ukuran']);
        $this->assertFalse($dokList[1]['has_file']);
        $this->assertSame('Berkas tidak ditemukan', $dokList[1]['ukuran']);
        $this->assertSame(route('secure.dokumen.show', $dokHilang->id), $dokList[1]['url']);
    }

    public function test_verifikasi_detail_displays_complete_tahap_1_input_across_pertama_muda_and_madya(): void
    {
        $petugas = $this->createPetugasUser();
        $muda = User::factory()->create([
            'role' => 'kurator_muda',
            'email_verified_at' => now(),
        ]);
        $madya = User::factory()->create([
            'role' => 'kurator_madya',
            'email_verified_at' => now(),
        ]);
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $pewasiat = $permohonan->pewasiat()->firstOrFail();
        $pewasiat->update([
            'dahulu_bernama' => 'Soetrisno Lama',
            'alias' => 'Pak Tris',
        ]);

        Pasangan::create([
            'pewasiat_id' => $pewasiat->id,
            'nama_lengkap' => 'Siti Aminah',
            'nik' => '3578015505600002',
            'jenis_kelamin' => 'P',
            'bukti_perkawinan' => 'Buku Nikah',
            'nomor_bukti_perkawinan' => 'BN-1980-001',
            'tanggal_kawin' => '1980-06-10',
            'tempat_kawin' => 'Surabaya',
            'pejabat_pembuat_bukti' => 'KUA Genteng Surabaya',
        ]);

        AhliWaris::create([
            'pewasiat_id' => $pewasiat->id,
            'nama_lengkap' => 'Raka Pratama',
            'nik' => '3578011203850003',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya, 12 Maret 1985',
            'alamat' => 'Jl. Darmo Permai No. 10, Surabaya',
        ]);

        $routes = [
            [$petugas, route('petugas.verifikasi.show', ['id' => $permohonan->id])],
            [$muda, route('muda.verifikasi.show', ['id' => $permohonan->id])],
            [$madya, route('madya.verifikasi.show', ['id' => $permohonan->id])],
        ];

        foreach ($routes as [$actor, $url]) {
            $this->actingAs($actor)
                ->get($url)
                ->assertOk()
                ->assertSee('Tahap 1 · Seksi I: Identitas Pewasiat')
                ->assertSee('Alm. Soetrisno')
                ->assertSee('Soetrisno Lama')
                ->assertSee('Pak Tris')
                ->assertSee('3578011708520001')
                ->assertSee('3578-KM-2025-00891')
                ->assertSee('Disdukcapil Surabaya')
                ->assertSee('AHU.2.AH.04.01-14022025/DPW')
                ->assertSee('WST-12/NOT-SBY/2019')
                ->assertSee('Bambang Sugiharto, S.H., M.Kn.')
                ->assertSee('Buku Nikah')
                ->assertSee('BN-1980-001')
                ->assertSee('KUA Genteng Surabaya')
                ->assertSee('Siti Aminah')
                ->assertSee('3578015505600002')
                ->assertSee('Raka Pratama')
                ->assertSee('3578011203850003')
                ->assertSee('Jl. Darmo Permai No. 10, Surabaya');
        }
    }
}
