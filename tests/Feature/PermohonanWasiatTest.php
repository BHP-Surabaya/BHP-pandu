<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Permohonan;
use App\Models\Pewasiat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermohonanWasiatTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_permohonan(): void
    {
        $response = $this->get('/permohonan/buat');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_permohonan_create_page(): void
    {
        $user = User::factory()->notaris()->create();

        $response = $this->actingAs($user)->get('/permohonan/buat');

        $response->assertStatus(200);
        $response->assertSee('Form Pengajuan Wasiat Tertutup');
        $response->assertSee('Informasi Pewasiat');
        $response->assertSee('Informasi Kematian Pewasiat');
        $response->assertSee('Informasi Pencatatan Wasiat');
        $response->assertSee('Informasi Akta Penyimpanan Wasiat');
        $response->assertSee('Informasi Perkawinan Mendiang');
        $response->assertSee('Informasi Anak Pewasiat');
    }

    public function test_perorangan_user_cannot_access_permohonan_create(): void
    {
        $user = User::factory()->perorangan()->create();

        $response = $this->actingAs($user)->get('/permohonan/buat');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    public function test_pengacara_user_cannot_access_permohonan_create(): void
    {
        $user = User::factory()->pengacara()->create();

        $response = $this->actingAs($user)->get('/permohonan/buat');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    public function test_user_can_submit_permohonan_tahap_1_single_no_children(): void
    {
        $user = User::factory()->notaris()->create();

        $payload = [
            'nama_lengkap' => 'Almarhum Ahmad Subarjo',
            'dahulu_bernama' => null,
            'alias' => 'Mbah Barjo',
            'nik' => '3578011234560001',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1955-08-17',
            'tempat_tinggal_terakhir' => 'Jl. Darmo No. 45, Surabaya',
            'tempat_kematian' => 'Surabaya',
            'tanggal_kematian' => '2026-01-10',
            'nomor_akta_kematian' => 'AK-2026-0012',
            'tanggal_akta_kematian' => '2026-01-15',
            'pejabat_pembuat_akta_kematian' => 'Kota Surabaya',
            'nomor_surat_dpw' => 'AHU.2-00123/2026',
            'tanggal_surat_dpw' => '2026-02-01',
            'status_pencatatan' => 'Terdaftar',
            'nomor_akta_penyimpanan' => 'WST-14/2020',
            'tanggal_akta_penyimpanan' => '2020-05-12',
            'nama_notaris' => 'Hendra Wijaya, S.H., M.Kn.',
            'kedudukan_notaris' => 'Kota Surabaya',
            'status_kawin' => 'tidak_kawin',
            'memiliki_anak' => 'tidak_ada',
        ];

        $response = $this->actingAs($user)->post('/permohonan/buat', $payload);

        $permohonan = Permohonan::where('user_id', $user->id)->latest()->first();
        $response->assertRedirect(route('permohonan.tahap2', $permohonan->id));
        $this->assertDatabaseHas('permohonans', [
            'user_id' => $user->id,
            'status' => 'draft',
        ]);
        $this->assertDatabaseHas('pewasiats', [
            'nama_lengkap' => 'Almarhum Ahmad Subarjo',
            'status_kawin' => 'tidak_kawin',
        ]);
        $this->assertSame('3578011234560001', $permohonan->pewasiat->nik);
    }

    public function test_user_can_submit_permohonan_tahap_1_with_spouse_and_children(): void
    {
        $user = User::factory()->notaris()->create();

        $payload = [
            'nama_lengkap' => 'Bambang Hartono',
            'dahulu_bernama' => 'Oei Wie Gwan',
            'alias' => 'Mbah Bambang',
            'nik' => '3578021234560002',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Semarang',
            'tanggal_lahir' => '1950-03-25',
            'tempat_tinggal_terakhir' => 'Jl. Diponegoro No. 88, Surabaya',
            'tempat_kematian' => 'Surabaya',
            'tanggal_kematian' => '2026-02-14',
            'nomor_akta_kematian' => 'AK-2026-0999',
            'tanggal_akta_kematian' => '2026-02-20',
            'pejabat_pembuat_akta_kematian' => 'Kota Surabaya',
            'nomor_surat_dpw' => 'AHU.2-00555/2026',
            'tanggal_surat_dpw' => '2026-03-01',
            'status_pencatatan' => 'Tercatat',
            'nomor_akta_penyimpanan' => 'WST-88/2018',
            'tanggal_akta_penyimpanan' => '2018-11-10',
            'nama_notaris' => 'Siti Nurhaliza, S.H., M.Kn.',
            'kedudukan_notaris' => 'Kota Surabaya',
            'status_kawin' => 'kawin',
            'jenis_dokumen_perkawinan' => 'Buku Nikah',
            'nomor_dokumen_perkawinan' => 'KUA-2015-0988',
            'tanggal_perkawinan' => '2015-06-12',
            'tempat_perkawinan' => 'Kota Surabaya',
            'instansi_penerbit_perkawinan' => 'Kantor Urusan Agama (KUA) Wonokromo',
            'pasangans' => [
                [
                    'nama_lengkap' => 'Endang Rahayu',
                    'nik' => '3578025501700003',
                    'jenis_kelamin' => 'P',
                ],
            ],
            'memiliki_anak' => 'ada',
            'anak' => [
                [
                    'nama_lengkap' => 'Rian Hartono',
                    'nik' => '3578021005950004',
                    'jenis_kelamin' => 'L',
                    'tempat_tanggal_lahir' => 'Surabaya, 10-05-1995',
                    'alamat' => 'Jl. Diponegoro No. 88, Surabaya',
                ],
                [
                    'nama_lengkap' => 'Rina Hartono',
                    'nik' => '3578025008980005',
                    'jenis_kelamin' => 'P',
                    'tempat_tanggal_lahir' => 'Surabaya, 20-08-1998',
                    'alamat' => 'Jl. Manyar Kertoarjo No. 12, Surabaya',
                ],
            ],
        ];

        $response = $this->actingAs($user)->post('/permohonan/buat', $payload);

        $permohonan = Permohonan::where('user_id', $user->id)->latest()->first();
        $response->assertRedirect(route('permohonan.tahap2', $permohonan->id));

        $this->assertDatabaseHas('pewasiats', [
            'nama_lengkap' => 'Bambang Hartono',
            'status_kawin' => 'kawin',
        ]);

        $this->assertDatabaseHas('pasangans', [
            'nama_lengkap' => 'Endang Rahayu',
            'bukti_perkawinan' => 'Buku Nikah',
            'nomor_bukti_perkawinan' => 'KUA-2015-0988',
            'tempat_kawin' => 'Kota Surabaya',
            'pejabat_pembuat_bukti' => 'Kantor Urusan Agama (KUA) Wonokromo',
        ]);
        $this->assertSame('3578025501700003', $permohonan->pewasiat->pasangans->first()->nik);

        $this->assertDatabaseHas('ahli_waris', [
            'nama_lengkap' => 'Rian Hartono',
        ]);
        $this->assertDatabaseHas('ahli_waris', [
            'nama_lengkap' => 'Rina Hartono',
        ]);
    }

    public function test_user_can_view_permohonan_index_list(): void
    {
        $user = User::factory()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260902-001',
            'status' => 'draft',
        ]);
        Pewasiat::create([
            'permohonan_id' => $permohonan->id,
            'nama_lengkap' => 'Pewasiat Contoh',
            'nik' => '3578012345678901',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1960-01-01',
            'tempat_tinggal_terakhir' => 'Surabaya',
            'tempat_kematian' => 'Surabaya',
            'tanggal_kematian' => '2026-01-01',
            'nomor_akta_kematian' => 'AK-01',
            'tanggal_akta_kematian' => '2026-01-02',
            'pejabat_pembuat_akta_kematian' => 'Surabaya',
            'nomor_surat_dpw' => 'DPW-01',
            'tanggal_surat_dpw' => '2026-01-03',
            'status_pencatatan' => 'Terdaftar',
            'nomor_akta_penyimpanan' => 'WST-01',
            'tanggal_akta_penyimpanan' => '2020-01-01',
            'nama_notaris' => 'Notaris A',
            'kedudukan_notaris' => 'Surabaya',
            'status_kawin' => 'tidak_kawin',
        ]);

        $response = $this->actingAs($user)->get('/permohonan');

        $response->assertStatus(200);
        $response->assertSee('WST-20260902-001');
        $response->assertSee('Pewasiat Contoh');
    }

    public function test_user_can_view_tahap_2_form(): void
    {
        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-001',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->get(route('permohonan.tahap2', $permohonan->id));

        $response->assertStatus(200);
        $response->assertSee('Form Pengajuan Wasiat Tertutup');
        $response->assertSee('Surat Kuasa');
        $response->assertSee('Akta Kematian');
        $response->assertSee('Surat Keterangan Wasiat');
        $response->assertSee('Akta Penyimpanan Wasiat');
        $response->assertSee('Akta Perkawinan / Buku Nikah pewasiat');
        $response->assertSee('Akta Lahir, KTP dan KK Pasangan dan anak Pewasiat');
        $response->assertSee('Dokumen lainnya');
        $response->assertSee('accept=".pdf,application/pdf"', false);
        $this->assertSame(7, substr_count($response->getContent(), '<span>Belum Diunggah</span>'));
    }

    public function test_user_cannot_view_other_users_tahap_2(): void
    {
        $owner = User::factory()->notaris()->create();
        $otherUser = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $owner->id,
            'nomor_permohonan' => 'WST-20260907-002',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($otherUser)->get(route('permohonan.tahap2', $permohonan->id));

        $response->assertStatus(403);
    }

    public function test_user_can_upload_documents_in_tahap_2(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-003',
            'status' => 'draft',
        ]);

        $payload = [
            'surat_kuasa' => UploadedFile::fake()->create('surat_kuasa.pdf', 500, 'application/pdf'),
            'akta_kematian' => UploadedFile::fake()->create('akta_kematian.pdf', 500, 'application/pdf'),
            'surat_keterangan_wasiat' => UploadedFile::fake()->create('surat_keterangan_wasiat.pdf', 500, 'application/pdf'),
            'akta_penyimpanan_wasiat' => UploadedFile::fake()->create('akta_penyimpanan_wasiat.pdf', 500, 'application/pdf'),
            'buku_nikah' => UploadedFile::fake()->create('buku_nikah.pdf', 500, 'application/pdf'),
            'akta_lahir_ktp_kk' => UploadedFile::fake()->create('akta_lahir_ktp_kk.pdf', 500, 'application/pdf'),
        ];

        $response = $this->actingAs($user)->post(route('permohonan.tahap2.store', $permohonan->id), $payload);

        $response->assertRedirect(route('permohonan.tahap3', $permohonan->id));

        foreach (array_keys($payload) as $jenisDokumen) {
            $this->assertDatabaseHas('dokumens', [
                'permohonan_id' => $permohonan->id,
                'jenis_dokumen' => $jenisDokumen,
                'status' => 'diunggah',
            ]);
        }

        $doc = Dokumen::where('permohonan_id', $permohonan->id)->where('jenis_dokumen', 'surat_kuasa')->first();
        Storage::disk('local')->assertExists($doc->file_path);
    }

    public function test_user_cannot_continue_tahap_2_when_required_documents_are_missing(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-098',
            'status' => 'draft',
        ]);

        $response = $this->from(route('permohonan.tahap2', $permohonan->id))
            ->actingAs($user)
            ->post(route('permohonan.tahap2.store', $permohonan->id), [
                'surat_kuasa' => UploadedFile::fake()->create('surat_kuasa.pdf', 500, 'application/pdf'),
            ]);

        $response->assertRedirect(route('permohonan.tahap2', $permohonan->id));
        $response->assertSessionHasErrors([
            'akta_kematian',
            'surat_keterangan_wasiat',
            'akta_penyimpanan_wasiat',
            'buku_nikah',
            'akta_lahir_ktp_kk',
        ]);
        $response->assertSessionDoesntHaveErrors(['surat_kuasa', 'dokumen_lainnya']);
        $this->assertDatabaseCount('dokumens', 0);
    }

    public function test_user_can_continue_tahap_2_when_all_required_documents_were_already_uploaded(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-097',
            'status' => 'draft',
        ]);

        foreach (['surat_kuasa', 'akta_kematian', 'surat_keterangan_wasiat', 'akta_penyimpanan_wasiat', 'buku_nikah', 'akta_lahir_ktp_kk'] as $key) {
            $permohonan->dokumens()->create([
                'jenis_dokumen' => $key,
                'file_path' => "dokumens/{$permohonan->id}/{$key}.pdf",
                'status' => 'diunggah',
            ]);
        }

        $response = $this->actingAs($user)->post(route('permohonan.tahap2.store', $permohonan->id), [
            'dokumen_lainnya' => UploadedFile::fake()->create('tambahan.pdf', 300, 'application/pdf'),
        ]);

        $response->assertRedirect(route('permohonan.tahap3', $permohonan->id));
        $this->assertDatabaseHas('dokumens', [
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'dokumen_lainnya',
            'status' => 'diunggah',
        ]);
    }

    public function test_user_cannot_upload_non_pdf_documents_in_tahap_2(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-099',
            'status' => 'draft',
        ]);

        $response = $this->from(route('permohonan.tahap2', $permohonan->id))
            ->actingAs($user)
            ->post(route('permohonan.tahap2.store', $permohonan->id), [
                'surat_kuasa' => UploadedFile::fake()->image('screenshot.png'),
                'akta_kematian' => UploadedFile::fake()->image('foto.jpg'),
                'surat_keterangan_wasiat' => UploadedFile::fake()->create('surat_keterangan_wasiat.pdf', 500, 'application/pdf'),
                'akta_penyimpanan_wasiat' => UploadedFile::fake()->create('akta_penyimpanan_wasiat.pdf', 500, 'application/pdf'),
                'buku_nikah' => UploadedFile::fake()->create('buku_nikah.pdf', 500, 'application/pdf'),
                'akta_lahir_ktp_kk' => UploadedFile::fake()->create('akta_lahir_ktp_kk.pdf', 500, 'application/pdf'),
            ]);

        $response->assertRedirect(route('permohonan.tahap2', $permohonan->id));
        $response->assertSessionHasErrors(['surat_kuasa', 'akta_kematian']);
        $this->assertDatabaseCount('dokumens', 0);
    }

    public function test_user_can_view_tahap_3_guide(): void
    {
        $user = User::factory()->notaris()->create([
            'name' => 'Bambang Hartono',
            'nik' => '3578011234560001',
            'phone' => '08123456789',
        ]);
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-004',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->get(route('permohonan.tahap3', $permohonan->id));

        $response->assertStatus(200);
        $response->assertSee('Panduan Pemesanan di SIMPADHU AHU');
        $response->assertSee('Buka Portal SIMPADHU AHU');
        $response->assertSee('Bambang Hartono');
        $response->assertSee('3578011234560001');
        $response->assertSee('08123456789');
        $response->assertSee('Unggah Bukti Sudah Bayar');
    }

    public function test_user_cannot_view_other_users_tahap_3(): void
    {
        $owner = User::factory()->notaris()->create();
        $otherUser = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $owner->id,
            'nomor_permohonan' => 'WST-20260907-005',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($otherUser)->get(route('permohonan.tahap3', $permohonan->id));

        $response->assertStatus(403);
    }

    public function test_tahap_3_requires_bukti_bayar_when_not_yet_uploaded(): void
    {
        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-006',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)
            ->from(route('permohonan.tahap3', $permohonan->id))
            ->post(route('permohonan.tahap3.store', $permohonan->id));

        $response->assertRedirect(route('permohonan.tahap3', $permohonan->id));
        $response->assertSessionHasErrors('bukti_bayar');
    }

    public function test_user_can_proceed_to_tahap_4_without_reuploading_when_bukti_bayar_already_exists(): void
    {
        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-006B',
            'status' => 'draft',
        ]);
        $permohonan->voucher()->create([
            'nomor_voucher' => 'AHU-001008002-EXISTING',
            'status_pembayaran' => 'belum_bayar',
            'file_voucher' => 'vouchers/'.$permohonan->id.'/existing.jpg',
        ]);

        $response = $this->actingAs($user)->post(route('permohonan.tahap3.store', $permohonan->id));

        $response->assertRedirect(route('permohonan.tahap4', $permohonan->id));
        $this->assertSame('vouchers/'.$permohonan->id.'/existing.jpg', $permohonan->fresh()->voucher->file_voucher);
    }

    public function test_user_can_submit_nomor_voucher_in_tahap_3(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-007',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->post(route('permohonan.tahap3.store', $permohonan->id), [
            'nomor_voucher' => 'AHU-001008002-99887766',
            'bukti_bayar' => UploadedFile::fake()->image('bukti-bayar.jpg'),
        ]);

        $response->assertRedirect(route('permohonan.tahap4', $permohonan->id));

        $this->assertDatabaseHas('vouchers', [
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'AHU-001008002-99887766',
            'status_pembayaran' => 'belum_bayar',
        ]);
        Storage::disk('local')->assertExists($permohonan->fresh()->voucher->file_voucher);
    }

    public function test_tahap_3_validates_duplicate_nomor_voucher(): void
    {
        Storage::fake('local');

        $user1 = User::factory()->notaris()->create();
        $permohonan1 = Permohonan::create([
            'user_id' => $user1->id,
            'nomor_permohonan' => 'WST-20260907-007A',
            'status' => 'draft',
        ]);
        $permohonan1->voucher()->create([
            'nomor_voucher' => 'AHU-001008002-DUPLICATE',
            'status_pembayaran' => 'belum_bayar',
        ]);

        $user2 = User::factory()->notaris()->create();
        $permohonan2 = Permohonan::create([
            'user_id' => $user2->id,
            'nomor_permohonan' => 'WST-20260907-007B',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user2)->post(route('permohonan.tahap3.store', $permohonan2->id), [
            'nomor_voucher' => 'AHU-001008002-DUPLICATE',
            'bukti_bayar' => UploadedFile::fake()->image('bukti-bayar.jpg'),
        ]);

        $response->assertSessionHasErrors('nomor_voucher');
    }

    public function test_user_can_upload_jpeg_bukti_bayar_with_nomor_voucher_in_tahap_3(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-007C',
            'status' => 'draft',
        ]);

        $proof = UploadedFile::fake()->image('bukti-bayar.jpeg');

        $response = $this->actingAs($user)->post(route('permohonan.tahap3.store', $permohonan->id), [
            'nomor_voucher' => 'AHU-001008002-55667788',
            'bukti_bayar' => $proof,
        ]);

        $response->assertRedirect(route('permohonan.tahap4', $permohonan->id));

        $permohonan->refresh();
        $this->assertNotNull($permohonan->voucher);
        $this->assertSame('AHU-001008002-55667788', $permohonan->voucher->nomor_voucher);
        $this->assertNotNull($permohonan->voucher->file_voucher);
        Storage::disk('local')->assertExists($permohonan->voucher->file_voucher);

        $this->actingAs($user)
            ->get(route('permohonan.tahap3', $permohonan->id))
            ->assertOk()
            ->assertSee('Sudah Diunggah')
            ->assertSee('Lihat Bukti Saat Ini');

        $this->actingAs($user)
            ->get(route('permohonan.tahap4', $permohonan->id))
            ->assertOk()
            ->assertSee('AHU-001008002-55667788')
            ->assertSee('Lihat Bukti');
    }

    public function test_user_can_upload_jpg_bukti_bayar_without_nomor_voucher_in_tahap_3(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-007D',
            'status' => 'draft',
        ]);

        $proof = UploadedFile::fake()->image('struk-pembayaran.jpg');

        $response = $this->actingAs($user)->post(route('permohonan.tahap3.store', $permohonan->id), [
            'bukti_bayar' => $proof,
        ]);

        $response->assertRedirect(route('permohonan.tahap4', $permohonan->id));

        $permohonan->refresh();
        $this->assertNotNull($permohonan->voucher);
        $this->assertStringStartsWith('PENDING-', $permohonan->voucher->nomor_voucher);
        $this->assertSame('belum_bayar', $permohonan->voucher->status_pembayaran);
        $this->assertNotNull($permohonan->voucher->file_voucher);
        Storage::disk('local')->assertExists($permohonan->voucher->file_voucher);

        $this->actingAs($user)
            ->get(route('permohonan.tahap4', $permohonan->id))
            ->assertOk()
            ->assertSee('Belum Diisi (Akan Disusulkan)')
            ->assertSee('Lihat Bukti');
    }

    public function test_tahap_3_rejects_invalid_bukti_bayar_file_format(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-007E',
            'status' => 'draft',
        ]);

        $invalidFile = UploadedFile::fake()->create('catatan.txt', 20, 'text/plain');

        $response = $this->actingAs($user)
            ->from(route('permohonan.tahap3', $permohonan->id))
            ->post(route('permohonan.tahap3.store', $permohonan->id), [
                'bukti_bayar' => $invalidFile,
            ]);

        $response->assertSessionHasErrors('bukti_bayar');
        $this->assertNull($permohonan->fresh()->voucher);
    }

    public function test_user_can_view_tahap_4_preview_page(): void
    {
        $user = User::factory()->notaris()->create([
            'name' => 'Bambang Hartono',
            'nik' => '3578011234560001',
        ]);
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-008',
            'status' => 'draft',
        ]);
        Pewasiat::create([
            'permohonan_id' => $permohonan->id,
            'nama_lengkap' => 'Almarhum Ahmad Subarjo',
            'nik' => '3578011234560009',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1955-08-17',
            'tempat_tinggal_terakhir' => 'Jl. Darmo No. 45, Surabaya',
            'tempat_kematian' => 'Surabaya',
            'tanggal_kematian' => '2026-01-10',
            'nomor_akta_kematian' => 'AK-2026-0012',
            'tanggal_akta_kematian' => '2026-01-15',
            'pejabat_pembuat_akta_kematian' => 'Kota Surabaya',
            'nomor_surat_dpw' => 'AHU.2-00123/2026',
            'tanggal_surat_dpw' => '2026-02-01',
            'status_pencatatan' => 'Terdaftar',
            'nomor_akta_penyimpanan' => 'WST-14/2020',
            'tanggal_akta_penyimpanan' => '2020-05-12',
            'nama_notaris' => 'Hendra Wijaya, S.H., M.Kn.',
            'kedudukan_notaris' => 'Kota Surabaya',
            'status_kawin' => 'tidak_kawin',
        ]);

        $response = $this->actingAs($user)->get(route('permohonan.tahap4', $permohonan->id));

        $response->assertStatus(200);
        $response->assertSee('Pratinjau Data Permohonan');
        $response->assertSee('WST-20260907-008');
        $response->assertSee('Almarhum Ahmad Subarjo');
        $response->assertSee('3578011234560009');
        $response->assertSee('Hendra Wijaya, S.H., M.Kn.');
        $response->assertSee('Tahap 4');
        $response->assertSee('Preview Data');
        $response->assertSee('Kirim Permohonan Sekarang');
    }

    public function test_user_cannot_view_other_users_tahap_4(): void
    {
        $owner = User::factory()->notaris()->create();
        $otherUser = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $owner->id,
            'nomor_permohonan' => 'WST-20260907-009',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($otherUser)->get(route('permohonan.tahap4', $permohonan->id));

        $response->assertStatus(403);
    }

    public function test_user_must_accept_confirmation_to_submit_tahap_4(): void
    {
        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-010',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->post(route('permohonan.tahap4.store', $permohonan->id), []);

        $response->assertSessionHasErrors('konfirmasi_kebenaran');
        $this->assertDatabaseHas('permohonans', [
            'id' => $permohonan->id,
            'status' => 'draft',
        ]);
    }

    public function test_user_can_submit_tahap_4_and_status_becomes_menunggu_verifikasi(): void
    {
        $user = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-20260907-011',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->post(route('permohonan.tahap4.store', $permohonan->id), [
            'konfirmasi_kebenaran' => '1',
        ]);

        $response->assertRedirect(route('permohonan.index'));

        $this->assertDatabaseHas('permohonans', [
            'id' => $permohonan->id,
            'status' => 'menunggu_verifikasi',
        ]);
    }

    public function test_permohonan_index_shows_verifikasi_pnbp_at_bendahara_and_verifikasi_berkas_from_kasi_to_madya(): void
    {
        $user = User::factory()->notaris()->create();

        // 1. At Bendahara stage (unpaid voucher)
        $atBendahara = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-STATUS-PNBP',
            'status' => 'menunggu_verifikasi',
        ]);
        $atBendahara->voucher()->create([
            'nomor_voucher' => 'AHU-TEST-001',
            'status_pembayaran' => 'belum_bayar',
        ]);

        // 2. Paid PNBP at KASI / Pertama / Muda / Madya stages
        $atKasi = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-STATUS-KASI',
            'status' => 'menunggu_verifikasi',
        ]);
        $atKasi->voucher()->create([
            'nomor_voucher' => 'AHU-TEST-002',
            'status_pembayaran' => 'lunas',
        ]);

        Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-STATUS-MUDA',
            'status' => 'proses_muda',
        ]);

        Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-STATUS-MADYA',
            'status' => 'proses_madya',
        ]);

        $response = $this->actingAs($user)->get(route('permohonan.index'));

        $response->assertOk();
        $response->assertSee('Verifikasi PNBP');
        $response->assertSee('Verifikasi Berkas');
        $response->assertDontSee('Upload Bukti Bayar');
        $response->assertDontSee('Tahap 2');
        $response->assertDontSee('Tahap 3');
        $response->assertDontSee('Tahap 4');
        $response->assertDontSee('Verifikasi Lanjutan & Penjadwalan');
        $response->assertDontSee('Sidang & Berita Acara');
    }

    public function test_pemohon_can_upload_bukti_bayar_for_both_unpaid_and_paid_permohonan(): void
    {
        Storage::fake('local');

        $user = User::factory()->notaris()->create();

        // 1. Unpaid permohonan without voucher yet
        $unpaid = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-BUKTI-001',
            'status' => 'draft',
        ]);

        $photo1 = UploadedFile::fake()->image('bukti-belum-bayar.jpg');

        $this->actingAs($user)
            ->post(route('permohonan.bukti-bayar', $unpaid->id), [
                'bukti_bayar' => $photo1,
            ])
            ->assertRedirect(route('permohonan.index'));

        $unpaid->refresh();
        $this->assertNotNull($unpaid->voucher);
        $this->assertSame('belum_bayar', $unpaid->voucher->status_pembayaran);
        $this->assertNotNull($unpaid->voucher->file_voucher);
        Storage::disk('local')->assertExists($unpaid->voucher->file_voucher);

        // 2. Paid permohonan (lunas) can also upload/replace payment proof photo
        $paid = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-BUKTI-002',
            'status' => 'proses_muda',
        ]);
        $paid->voucher()->create([
            'nomor_voucher' => 'AHU-LUNAS-002',
            'status_pembayaran' => 'lunas',
        ]);

        $photo2 = UploadedFile::fake()->image('bukti-lunas.png');

        $this->actingAs($user)
            ->post(route('permohonan.bukti-bayar', $paid->id), [
                'bukti_bayar' => $photo2,
            ])
            ->assertRedirect(route('permohonan.index'));

        $paid->refresh();
        $this->assertSame('lunas', $paid->voucher->status_pembayaran);
        $this->assertNotNull($paid->voucher->file_voucher);
        Storage::disk('local')->assertExists($paid->voucher->file_voucher);

        $this->actingAs($user)
            ->get(route('permohonan.index'))
            ->assertOk()
            ->assertSee('Lanjutkan Input')
            ->assertSee('Pilih Jadwal');
    }

    public function test_other_user_cannot_upload_bukti_bayar_to_someone_elses_permohonan(): void
    {
        Storage::fake('local');

        $owner = User::factory()->notaris()->create();
        $other = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $owner->id,
            'nomor_permohonan' => 'WST-BUKTI-403',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($other)
            ->post(route('permohonan.bukti-bayar', $permohonan->id), [
                'bukti_bayar' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertForbidden();
    }
}
