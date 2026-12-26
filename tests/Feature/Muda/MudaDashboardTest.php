<?php

namespace Tests\Feature\Muda;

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

class MudaDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createKuratorMudaUser(): User
    {
        return User::factory()->jfkkMuda()->create();
    }

    private function createPemohonUser(): User
    {
        return User::factory()->create([
            'name' => 'Suryadi, S.H., M.Kn.',
            'role' => 'pemohon',
            'jenis_akun' => 'notaris',
            'status_akun' => 'notaris',
            'phone' => '0812 8876 2104',
            'alamat_kantor' => 'Jl. Raya Darmo No. 112, Kec. Wonokromo, Kota Surabaya',
            'email_verified_at' => now(),
        ]);
    }

    private function createPermohonan(User $pemohon, array $attributes = []): Permohonan
    {
        $permohonan = Permohonan::create(array_merge([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-2025-04098',
            'status' => 'disetujui_pertama',
        ], $attributes));

        $pewasiat = Pewasiat::create([
            'permohonan_id' => $permohonan->id,
            'nama_lengkap' => 'Drs. Bambang Mahendra',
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
            'nama_notaris' => 'Suryadi, S.H., M.Kn.',
            'kedudukan_notaris' => 'Surabaya',
            'status_kawin' => 'kawin',
        ]);

        Pasangan::create([
            'pewasiat_id' => $pewasiat->id,
            'nama_lengkap' => 'Ratna Puspitasari',
            'nik' => '3174011205601047',
            'jenis_kelamin' => 'P',
        ]);

        AhliWaris::create([
            'pewasiat_id' => $pewasiat->id,
            'nama_lengkap' => 'Dimas Mahendra',
            'nik' => '3174011205882104',
            'jenis_kelamin' => 'L',
        ]);

        return $permohonan;
    }

    public function test_muda_dashboard_redirects_unauthenticated_user_to_login(): void
    {
        $response = $this->get(route('muda.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_pemohon_cannot_access_muda_dashboard(): void
    {
        $pemohon = $this->createPemohonUser();

        $response = $this->actingAs($pemohon)->get(route('muda.dashboard'));

        $response->assertForbidden();
    }

    public function test_kurator_muda_is_redirected_to_muda_dashboard_from_root_dashboard(): void
    {
        $muda = $this->createKuratorMudaUser();

        $response = $this->actingAs($muda)->get(route('dashboard'));

        $response->assertRedirect(route('muda.dashboard'));
    }

    public function test_muda_dashboard_renders_with_three_tabs_and_buat_daftar_hadir(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->get(route('muda.dashboard'));

        $response->assertOk();
        $response->assertSee('RUANG KERJA');
        $response->assertSee('Verifikasi Lanjutan');
        $response->assertSee('Hasil Verifikasi Pertama');
        $response->assertSee('Penjadwalan Pembukaan');
        $response->assertSee('Buat Daftar Hadir');
        $response->assertSee('Jadwal Pembukaan Wasiat');
        $response->assertSee('Buat Daftar Hadir Pembukaan Wasiat');
        $response->assertSee('WST-2025-04098');
        $response->assertSee('Suryadi, S.H., M.Kn.');
        $response->assertSee('Cek Verifikasi');
        $response->assertSee('Lihat');
        $response->assertSee('JFKK MUDA');
        $response->assertSee('Kurator Keperdataan Muda');
    }

    public function test_muda_history_page_renders_with_daftar_dokumen_hukum_modal(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $this->createPermohonan($pemohon, ['status' => 'proses_madya']);

        $response = $this->actingAs($muda)->get(route('muda.history'));

        $response->assertOk();
        $response->assertSee('History Verifikasi');
        $response->assertSee('DASHBOARD KURATOR MUDA');
        $response->assertSee('Daftar Dokumen Hukum');
        $response->assertSee('Konsep daftar hadir pembukaan wasiat');
        $response->assertSee('JFKK MUDA');
    }

    public function test_muda_can_view_verifikasi_detail_page(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->get(route('muda.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertOk();
        $response->assertSee('Data Input Pemohon');
        $response->assertSee('Dokumen Persyaratan');
        $response->assertSee('Verifikasi Data Input dan Persyaratan');
        $response->assertSee('Suryadi, S.H., M.Kn.');
        $response->assertSee('Permohonan Pembukaan/Pembacaan Wasiat Tertutup Oleh Fungsional Muda');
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
        $response->assertSee('Kirim Permintaan Perbaikan ke Pemohon');
        $response->assertSee('Setujui Verifikasi Pertama dan Lanjutkan ke Penjadwalan');
        $response->assertSee('<input type="hidden" name="status"', false);
        $response->assertDontSee('Hasil Telaah Persyaratan');
        $response->assertDontSee('Setujui Persyaratan Dokumen');
        $response->assertDontSee('Minta Perbaikan / Revisi ke Pemohon');
        $response->assertDontSee('Catatan Tambahan Verifikator');
    }

    public function test_pemohon_cannot_view_muda_verifikasi_detail_page(): void
    {
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($pemohon)->get(route('muda.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertForbidden();
    }

    public function test_muda_can_process_tindak_lanjut_verifikasi(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->post(route('muda.tindak-lanjut', ['id' => $permohonan->id]), [
            'status' => 'disetujui',
            'catatan' => 'Berkas persyaratan lengkap diverifikasi Kurator Muda.',
        ]);

        $response->assertRedirect(route('muda.dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_muda_can_process_tindak_lanjut_jadwal(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->post(route('muda.jadwal.tindak-lanjut', ['id' => $permohonan->id]), [
            'status' => 'disetujui',
            'lokasi' => 'Ruang Sidang Utama BHP Surabaya',
            'catatan' => 'Jadwal pembukaan wasiat disetujui.',
        ]);

        $response->assertRedirect(route('muda.dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_muda_can_terbitkan_dokumen(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->post(route('muda.dokumen.terbitkan', ['id' => $permohonan->id]), [
            'status_dokumen' => 'Selesai & Terdistribusi',
            'catatan' => 'Berita acara telah diunggah resmi.',
        ]);

        $response->assertRedirect(route('muda.dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_muda_tindak_lanjut_tidak_stores_structured_revision_notes(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->post(route('muda.tindak-lanjut', ['id' => $permohonan->id]), [
            'status' => 'revisi',
            'p_3_b' => 'tidak',
            'perbaikan' => [
                'p_3_b' => 'Surat Keterangan DPW Ditjen AHU perlu diunggah ulang versi terbaru.',
            ],
        ]);

        $response->assertRedirect(route('muda.dashboard'));
        $permohonan->refresh();
        $this->assertSame('revisi', $permohonan->status);
        $this->assertStringContainsString('Poin 3.b', (string) $permohonan->catatan_revisi);
        $this->assertStringContainsString('Surat Keterangan DPW Ditjen AHU perlu diunggah ulang versi terbaru.', (string) $permohonan->catatan_revisi);
    }

    public function test_muda_verifikasi_detail_renders_real_uploaded_document_preview(): void
    {
        Storage::fake('local');

        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $storedPath = UploadedFile::fake()->create('dpw.pdf', 80, 'application/pdf')
            ->store("dokumens/{$permohonan->id}", 'local');

        $dokumen = Dokumen::create([
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'surat_keterangan_wasiat',
            'file_path' => $storedPath,
            'status' => 'diunggah',
        ]);

        $response = $this->actingAs($muda)->get(route('muda.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertOk();
        $response->assertSee('<iframe :src="currentDocPreviewUrl"', false);
        $response->assertSee('#navpanes=0&view=FitH', false);
        $response->assertSee(route('secure.dokumen.show', $dokumen->id));
        $response->assertDontSee('Drs. H. Hendro, M.Si');
        $response->assertDontSee('Integritas Berkas Valid');
    }

    public function test_muda_can_complete_persetujuan_jadwal_without_surat_kuasa_and_view_daftar_hadir(): void
    {
        Storage::fake('local');

        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon, ['status' => 'proses_muda']);

        $showResponse = $this->actingAs($muda)->get(route('muda.jadwal.show', $permohonan->id));
        $showResponse->assertOk();
        $showResponse->assertSee('Ringkasan Pengajuan Jadwal');
        $showResponse->assertSee('Pratinjau Persetujuan Jadwal');
        $showResponse->assertSee('Hendra Andy Satya Gurning');

        // Upload Persetujuan Jadwal
        $uploadResponse = $this->actingAs($muda)->post(route('muda.jadwal.upload-persetujuan', $permohonan->id), [
            'file' => UploadedFile::fake()->create('persetujuan_jadwal.pdf', 150, 'application/pdf'),
        ]);
        $uploadResponse->assertRedirect(route('muda.jadwal.show', $permohonan->id));
        $this->assertDatabaseHas('dokumens', [
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'persetujuan_jadwal',
        ]);

        // Simpan Perubahan Jadwal
        $keputusanResponse = $this->actingAs($muda)->post(route('muda.jadwal.keputusan', $permohonan->id), [
            'keputusan_jadwal' => 'perubahan',
            'jadwal_baru_hari_tanggal' => 'Senin, 26 Mei 2025',
            'jadwal_baru_waktu' => '10.00 WIB',
            'catatan_kesepakatan' => 'Pemohon menyetujui jadwal pengganti via telepon.',
        ]);
        $keputusanResponse->assertRedirect(route('muda.jadwal.show', $permohonan->id));

        // Pilih Tidak, Lanjut ke Penerbitan Dokumen (Hadir Langsung Kepala BHP)
        $pilihResponse = $this->actingAs($muda)->post(route('muda.jadwal.pilih-kuasa', $permohonan->id), [
            'perlu_surat_kuasa' => 'tidak',
        ]);
        $pilihResponse->assertRedirect(route('muda.dashboard', ['tab' => 'daftar_hadir']));

        $permohonan->refresh();
        $this->assertSame('proses_madya', $permohonan->status);
        $this->assertFalse((bool) ($permohonan->data_penjadwalan['perlu_surat_kuasa'] ?? true));

        $daftarHadirResponse = $this->actingAs($muda)->get(route('muda.daftar-hadir.show', $permohonan->id));
        $daftarHadirResponse->assertOk();
        $daftarHadirResponse->assertSee('DAFTAR HADIR PEMBUKAAN DAN PEMBACAAN WASIAT');
        $daftarHadirResponse->assertSee('Hadir Langsung:');
        $daftarHadirResponse->assertSee('Hendra Andy Satya Gurning');
        $daftarHadirResponse->assertSee('Ratna Puspitasari');
        $daftarHadirResponse->assertSee('Dimas Mahendra');
        $daftarHadirResponse->assertSee('SAKSI');
    }

    public function test_muda_can_complete_surat_kuasa_workflow_and_reflect_kuasa_in_daftar_hadir(): void
    {
        Storage::fake('local');

        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon, ['status' => 'proses_muda']);

        // 1. Upload Persetujuan Jadwal & Setujui Jadwal
        $this->actingAs($muda)->post(route('muda.jadwal.upload-persetujuan', $permohonan->id), [
            'file' => UploadedFile::fake()->create('persetujuan_jadwal.pdf', 150, 'application/pdf'),
        ]);
        $this->actingAs($muda)->post(route('muda.jadwal.keputusan', $permohonan->id), [
            'keputusan_jadwal' => 'disetujui',
        ]);

        // 2. Pilih Ya, Perlu Surat Kuasa
        $pilihYaResponse = $this->actingAs($muda)->post(route('muda.jadwal.pilih-kuasa', $permohonan->id), [
            'perlu_surat_kuasa' => 'ya',
        ]);
        $pilihYaResponse->assertRedirect(route('muda.jadwal.surat-kuasa', $permohonan->id));

        // 3. View Surat Kuasa page & simpan penerima kuasa + mark printed
        $suratKuasaPage = $this->actingAs($muda)->get(route('muda.jadwal.surat-kuasa', $permohonan->id));
        $suratKuasaPage->assertOk();
        $suratKuasaPage->assertSee('Surat Kuasa Pembukaan Wasiat');
        $suratKuasaPage->assertSee('Yaffed Septian Bernada');
        $suratKuasaPage->assertSee('Hendra Andy Satya Gurning');

        $storeKuasa = $this->actingAs($muda)->postJson(route('muda.jadwal.surat-kuasa.store', $permohonan->id), [
            'nomor_surat_kuasa' => 'W15.AHU.AHU.1.UM.01.01-0099',
            'nama_pewasiat' => 'Alm. Drs. Bambang Mahendra',
            'hari_tanggal_pembukaan' => 'Selasa, 20 Mei 2025, 10.00 WIB',
            'alamat_pelaksanaan' => 'Jl. Raya Darmo No. 112, Kec. Wonokromo, Kota Surabaya',
            'penerima_kuasa_id' => 'yaffed-septian-bernada',
            'mark_printed' => true,
        ]);
        $storeKuasa->assertOk()->assertJson(['success' => true, 'printed' => true]);

        // 4. Upload Surat Kuasa & Lanjutkan ke Penerbitan Dokumen
        $uploadKuasa = $this->actingAs($muda)->post(route('muda.jadwal.upload-surat-kuasa', $permohonan->id), [
            'file' => UploadedFile::fake()->create('surat_kuasa_ttd.pdf', 180, 'application/pdf'),
        ]);
        $uploadKuasa->assertRedirect(route('muda.jadwal.show', $permohonan->id));
        $this->assertDatabaseHas('dokumens', [
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'surat_kuasa_khusus',
        ]);

        $lanjut = $this->actingAs($muda)->post(route('muda.jadwal.lanjut-penerbitan', $permohonan->id));
        $lanjut->assertRedirect(route('muda.dashboard', ['tab' => 'daftar_hadir']));

        $permohonan->refresh();
        $this->assertSame('proses_madya', $permohonan->status);

        // 5. Verify Daftar Hadir shows selected Kuasa BHP
        $daftarHadirResponse = $this->actingAs($muda)->get(route('muda.daftar-hadir.show', $permohonan->id));
        $daftarHadirResponse->assertOk();
        $daftarHadirResponse->assertSee('Kuasa BHP:');
        $daftarHadirResponse->assertSee('Yaffed Septian Bernada');
        $daftarHadirResponse->assertSee('NIP. 199108152015031002');
        $daftarHadirResponse->assertSee('3174••••1047');

        // Also ensure Dokumen record created with surat_kuasa_khusus didn't overwrite unrelated doc types
        $this->assertNotNull(Dokumen::where('permohonan_id', $permohonan->id)->where('jenis_dokumen', 'surat_kuasa_khusus')->first());
    }

    public function test_muda_verifikasi_checklist_defaults_all_13_items_to_iya_and_allows_tidak_override_with_comment(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $permohonan = $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->get(route('muda.verifikasi.show', ['id' => $permohonan->id]));

        $response->assertOk();
        $response->assertSee('>13</span><span>/13</span>', false);
        foreach (array_keys(VerifikasiChecklistService::flatItems()) as $key) {
            $response->assertSee("\\u0022{$key}\\u0022:\\u0022iya\\u0022", false);
        }

        // Jika Kurator Muda memilih Tidak pada satu poin tanpa komentar -> validasi menolak
        $allIyaPayload = array_fill_keys(array_keys(VerifikasiChecklistService::flatItems()), 'iya');
        $allIyaPayload['p_2_b'] = 'tidak';

        $this->from(route('muda.verifikasi.show', ['id' => $permohonan->id]))
            ->actingAs($muda)
            ->post(route('muda.tindak-lanjut', ['id' => $permohonan->id]), array_merge($allIyaPayload, [
                'status' => 'revisi',
                'perbaikan' => ['p_2_b' => ''],
            ]))
            ->assertRedirect(route('muda.verifikasi.show', ['id' => $permohonan->id]))
            ->assertSessionHasErrors('perbaikan.p_2_b');

        // Jika diisi komentar perbaikan -> berhasil dikembalikan ke pemohon
        $this->actingAs($muda)
            ->post(route('muda.tindak-lanjut', ['id' => $permohonan->id]), array_merge($allIyaPayload, [
                'status' => 'revisi',
                'perbaikan' => ['p_2_b' => 'Ejaan nama pewasiat pada KTP berbeda dengan akta kematian.'],
            ]))
            ->assertRedirect(route('muda.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame('revisi', $permohonan->fresh()->status);
        $this->assertStringContainsString('Ejaan nama pewasiat pada KTP berbeda dengan akta kematian.', (string) $permohonan->fresh()->catatan_revisi);
    }

    public function test_muda_dashboard_tables_display_nama_pewasiat_column(): void
    {
        $muda = $this->createKuratorMudaUser();
        $pemohon = $this->createPemohonUser();
        $this->createPermohonan($pemohon);

        $response = $this->actingAs($muda)->get(route('muda.dashboard'));

        $response->assertOk();
        $response->assertSee('NAMA PEWASIAT');
        $response->assertSee('Drs. Bambang Mahendra');
    }
}
