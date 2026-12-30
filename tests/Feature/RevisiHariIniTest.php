<?php

namespace Tests\Feature;

use App\Models\AhliWaris;
use App\Models\Dokumen;
use App\Models\Pasangan;
use App\Models\Permohonan;
use App\Models\PermohonanRevisi;
use App\Models\Pewasiat;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisiHariIniTest extends TestCase
{
    use RefreshDatabase;

    private function createBasePewasiatPayload(array $overrides = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Almarhum Soetomo',
            'nik' => '3578011234560001',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1955-08-17',
            'tempat_tinggal_terakhir' => 'Jl. Darmo No. 10, Surabaya',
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
        ], $overrides);
    }

    public function test_wilayah_ajax_endpoints_return_provinces_and_regencies_with_jawa_classification(): void
    {
        $provResponse = $this->getJson(route('ajax.wilayah.provinsi'));
        $provResponse->assertOk()
            ->assertJsonFragment([
                'kode' => '35',
                'nama' => 'Jawa Timur',
                'wilayah_visit' => 'dalam_jawa',
                'wilayah_visit_label' => 'Dalam Pulau Jawa',
            ])
            ->assertJsonFragment([
                'kode' => '51',
                'nama' => 'Bali',
                'wilayah_visit' => 'luar_jawa',
                'wilayah_visit_label' => 'Luar Pulau Jawa',
            ]);

        $kabJatim = $this->getJson(route('ajax.wilayah.kabupaten', '35'));
        $kabJatim->assertOk()
            ->assertJsonPath('provinsi.wilayah_visit', 'dalam_jawa')
            ->assertJsonFragment(['kode' => '3578', 'nama' => 'Kota Surabaya']);

        $kabBali = $this->getJson(route('ajax.wilayah.kabupaten', '51'));
        $kabBali->assertOk()
            ->assertJsonPath('provinsi.wilayah_visit', 'luar_jawa')
            ->assertJsonFragment(['kode' => '5171', 'nama' => 'Kota Denpasar']);

        $this->getJson(route('ajax.wilayah.kabupaten', '99'))->assertNotFound();
    }

    public function test_notaris_registration_stores_structured_ajax_office_region_for_dalam_and_luar_jawa(): void
    {
        Storage::fake('local');

        $basePayload = [
            'nik' => '3578012345678901',
            'phone' => '081234567890',
            'pekerjaan_select' => 'Notaris',
            'alamat_ktp' => 'Jl. Pemuda No. 1, Surabaya',
            'alamat_domisili' => 'Jl. Pemuda No. 1, Surabaya',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ];

        $this->post('/register', array_merge($basePayload, [
            'name' => 'Notaris Jawa Timur',
            'email' => 'notaris.jatim@example.com',
            'sk_notaris' => UploadedFile::fake()->create('sk.pdf', 200, 'application/pdf'),
            'ba_sumpah_notaris' => UploadedFile::fake()->create('ba.pdf', 200, 'application/pdf'),
            'kantor_provinsi_kode' => '35',
            'kantor_kabupaten_kode' => '3578',
            'kantor_kecamatan' => 'Gubeng',
            'kantor_kelurahan' => 'Airlangga',
            'kantor_detail_alamat' => 'Jl. Dharmahusada No. 12',
        ]))->assertRedirect(route('login'));

        $notarisJawa = User::where('email', 'notaris.jatim@example.com')->firstOrFail();
        $this->assertSame('35', $notarisJawa->kantor_provinsi_kode);
        $this->assertSame('Jawa Timur', $notarisJawa->kantor_provinsi_nama);
        $this->assertSame('3578', $notarisJawa->kantor_kabupaten_kode);
        $this->assertSame('Kota Surabaya', $notarisJawa->kantor_kabupaten_nama);
        $this->assertSame('dalam_jawa', $notarisJawa->kantor_wilayah_visit);
        $this->assertStringContainsString('Kota Surabaya, Jawa Timur', $notarisJawa->alamat_kantor);

        $this->post('/register', array_merge($basePayload, [
            'name' => 'Notaris Luar Jawa',
            'email' => 'notaris.bali@example.com',
            'nik' => '5171012345678902',
            'sk_notaris' => UploadedFile::fake()->create('sk2.pdf', 200, 'application/pdf'),
            'ba_sumpah_notaris' => UploadedFile::fake()->create('ba2.pdf', 200, 'application/pdf'),
            'kantor_provinsi_kode' => '51',
            'kantor_kabupaten_kode' => '5171',
            'kantor_kecamatan' => 'Denpasar Timur',
            'kantor_detail_alamat' => 'Jl. Puputan No. 88',
        ]))->assertRedirect(route('login'));

        $notarisLuarJawa = User::where('email', 'notaris.bali@example.com')->firstOrFail();
        $this->assertSame('luar_jawa', $notarisLuarJawa->kantor_wilayah_visit);
        $this->assertSame('Kota Denpasar', $notarisLuarJawa->kantor_kabupaten_nama);

        // Verify Muda penjadwalan displays dalam/luar pulau jawa filter & badges
        $muda = User::factory()->create(['role' => 'kurator_muda', 'email_verified_at' => now()]);
        Permohonan::create([
            'user_id' => $notarisLuarJawa->id,
            'nomor_permohonan' => 'WST-VISIT-LUAR',
            'status' => 'proses_muda',
        ]);

        $this->actingAs($muda)
            ->get(route('muda.dashboard', ['tab' => 'jadwal']))
            ->assertOk()
            ->assertSee('Dalam Pulau Jawa')
            ->assertSee('Luar Pulau Jawa')
            ->assertSee('Kota Denpasar, Bali');
    }

    public function test_tahap_1_uses_ganti_nama_beda_nama_and_requires_penetapan_pdf_when_filled(): void
    {
        Storage::fake('local');
        $user = User::factory()->notaris()->create();

        $this->actingAs($user)
            ->get(route('permohonan.create'))
            ->assertOk()
            ->assertSee('Ganti Nama')
            ->assertSee('Beda Nama')
            ->assertSee('Dokumen Penetapan Beda Nama atau Ganti Nama')
            ->assertDontSee('Dahulu Bernama');

        // Missing penetapan PDF when ganti_nama filled must fail validation
        $this->actingAs($user)
            ->post(route('permohonan.store'), $this->createBasePewasiatPayload([
                'ganti_nama' => 'Tan Wie Gwan',
                'beda_nama' => 'Budi Tan',
            ]))
            ->assertSessionHasErrors('dokumen_penetapan_nama');

        // With penetapan PDF succeeds and creates dokumen record
        $response = $this->actingAs($user)
            ->post(route('permohonan.store'), $this->createBasePewasiatPayload([
                'ganti_nama' => 'Tan Wie Gwan',
                'beda_nama' => 'Budi Tan',
                'dokumen_penetapan_nama' => UploadedFile::fake()->create('penetapan_pengadilan.pdf', 300, 'application/pdf'),
            ]));

        $permohonan = Permohonan::where('user_id', $user->id)->latest()->firstOrFail();
        $response->assertRedirect(route('permohonan.tahap2', $permohonan->id));

        $this->assertDatabaseHas('pewasiats', [
            'permohonan_id' => $permohonan->id,
            'ganti_nama' => 'Tan Wie Gwan',
            'beda_nama' => 'Budi Tan',
        ]);
        $this->assertDatabaseHas('dokumens', [
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'penetapan_ganti_beda_nama',
            'is_active' => true,
        ]);
    }

    public function test_deceased_spouse_and_child_only_store_name_and_require_death_certificates_in_tahap_2(): void
    {
        Storage::fake('local');
        $user = User::factory()->notaris()->create();

        $response = $this->actingAs($user)->post(route('permohonan.store'), $this->createBasePewasiatPayload([
            'status_kawin' => 'kawin',
            'jenis_dokumen_perkawinan' => 'Buku Nikah',
            'nomor_dokumen_perkawinan' => 'KUA-1980-01',
            'tanggal_perkawinan' => '1980-05-10',
            'pasangans' => [
                [
                    'status_kehidupan' => 'meninggal',
                    'nama_lengkap' => 'Almh. Siti Aminah',
                ],
            ],
            'memiliki_anak' => 'ada',
            'anak' => [
                [
                    'status_kehidupan' => 'meninggal',
                    'nama_lengkap' => 'Alm. Andi Pratama',
                ],
            ],
        ]));

        $permohonan = Permohonan::where('user_id', $user->id)->latest()->firstOrFail();
        $response->assertRedirect(route('permohonan.tahap2', $permohonan->id));

        $pasangan = Pasangan::where('pewasiat_id', $permohonan->pewasiat->id)->firstOrFail();
        $this->assertSame('meninggal', $pasangan->status_kehidupan);
        $this->assertSame('Almh. Siti Aminah', $pasangan->nama_lengkap);
        $this->assertNull($pasangan->nik);
        $this->assertNull($pasangan->jenis_kelamin);

        $anak = AhliWaris::where('pewasiat_id', $permohonan->pewasiat->id)->firstOrFail();
        $this->assertSame('meninggal', $anak->status_kehidupan);
        $this->assertSame('Alm. Andi Pratama', $anak->nama_lengkap);
        $this->assertNull($anak->nik);
        $this->assertNull($anak->jenis_kelamin);
        $this->assertNull($anak->tempat_lahir);
        $this->assertNull($anak->alamat);

        // Tahap 2 must show Akta Kematian Pasangan Mendiang & Akta Kematian Anak Pewasiat + popup preview
        $this->actingAs($user)
            ->get(route('permohonan.tahap2', $permohonan->id))
            ->assertOk()
            ->assertSee('Akta Kematian Pasangan Mendiang')
            ->assertSee('Akta Kematian Anak Pewasiat')
            ->assertSee('open-document-preview', false);

        // Missing conditional death certificates fails validation
        $baseDocs = [
            'surat_kuasa' => UploadedFile::fake()->create('sk.pdf', 200, 'application/pdf'),
            'akta_kematian' => UploadedFile::fake()->create('ak.pdf', 200, 'application/pdf'),
            'surat_keterangan_wasiat' => UploadedFile::fake()->create('skw.pdf', 200, 'application/pdf'),
            'akta_penyimpanan_wasiat' => UploadedFile::fake()->create('apw.pdf', 200, 'application/pdf'),
            'buku_nikah' => UploadedFile::fake()->create('bn.pdf', 200, 'application/pdf'),
            'akta_lahir_ktp_kk' => UploadedFile::fake()->create('kk.pdf', 200, 'application/pdf'),
        ];

        $this->actingAs($user)
            ->post(route('permohonan.tahap2.store', $permohonan->id), $baseDocs)
            ->assertSessionHasErrors(['akta_kematian_pasangan', 'akta_kematian_anak']);

        // Including both death certificates succeeds
        $this->actingAs($user)
            ->post(route('permohonan.tahap2.store', $permohonan->id), array_merge($baseDocs, [
                'akta_kematian_pasangan' => UploadedFile::fake()->create('ak_pasangan.pdf', 200, 'application/pdf'),
                'akta_kematian_anak' => UploadedFile::fake()->create('ak_anak.pdf', 200, 'application/pdf'),
            ]))
            ->assertRedirect(route('permohonan.tahap3', $permohonan->id));

        $this->assertDatabaseHas('dokumens', [
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'akta_kematian_pasangan',
        ]);
        $this->assertDatabaseHas('dokumens', [
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'akta_kematian_anak',
        ]);
    }

    public function test_history_permohonan_displays_correct_actions_per_status_and_unduh_dokumen_works(): void
    {
        $user = User::factory()->notaris()->create();

        $draft = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-ACT-DRAFT',
            'status' => 'draft',
        ]);

        $verifPnbp = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-ACT-PNBP',
            'status' => 'menunggu_verifikasi',
        ]);
        $verifPnbp->voucher()->create([
            'nomor_voucher' => 'AHU-ACT-001',
            'status_pembayaran' => 'belum_bayar',
        ]);

        $verifBerkas = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-ACT-BERKAS',
            'status' => 'proses_muda',
        ]);

        $revisi = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-ACT-REVISI',
            'status' => 'revisi',
            'catatan_revisi' => 'Mohon lengkapi legalisir akta kematian.',
        ]);

        $selesai = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-ACT-SELESAI',
            'status' => 'selesai',
            'nomor_berita_acara' => 'W15.BHP.02-0001/BA-WT/12/2026',
        ]);

        $response = $this->actingAs($user)->get(route('permohonan.index'));
        $response->assertOk()
            ->assertSee('Lanjutkan Input')
            ->assertSee('Input Revisi')
            ->assertSee(route('permohonan.revisi', $revisi->id))
            ->assertSee('Unduh Dokumen')
            ->assertSee(route('permohonan.unduh-dokumen', $selesai->id));

        // Download completed document returns PDF attachment
        $downloadResponse = $this->actingAs($user)->get(route('permohonan.unduh-dokumen', $selesai->id));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $downloadResponse->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $downloadResponse->headers->get('content-disposition'));

        // Cannot download unfinished permohonan
        $this->actingAs($user)->get(route('permohonan.unduh-dokumen', $draft->id))->assertForbidden();
    }

    public function test_revision_page_shows_reason_and_preserves_pre_revision_data_and_documents_without_overwriting(): void
    {
        Storage::fake('local');
        $user = User::factory()->notaris()->create();

        $permohonan = Permohonan::create([
            'user_id' => $user->id,
            'nomor_permohonan' => 'WST-REV-001',
            'status' => 'revisi',
            'diverifikasi_oleh' => 'Iman, S.H.',
            'catatan_revisi' => 'Nomor akta kematian kurang tepat dan scan surat kuasa buram.',
        ]);

        Pewasiat::create(array_merge(
            ['permohonan_id' => $permohonan->id],
            collect($this->createBasePewasiatPayload([
                'nama_lengkap' => 'Nama Pewasiat Awal',
                'nomor_akta_kematian' => 'AK-SALAH-001',
            ]))->except(['memiliki_anak'])->all()
        ));

        $oldPath = UploadedFile::fake()->create('surat_kuasa_awal.pdf', 200, 'application/pdf')
            ->store("dokumens/{$permohonan->id}", 'local');
        $oldDoc = $permohonan->dokumens()->create([
            'jenis_dokumen' => 'surat_kuasa',
            'file_path' => $oldPath,
            'original_name' => 'surat_kuasa_awal.pdf',
            'status' => 'diunggah',
            'is_revisi' => false,
            'revisi_ke' => 0,
            'is_active' => true,
        ]);

        // Visit revision page and check reason + existing data are displayed
        $this->actingAs($user)
            ->get(route('permohonan.revisi', $permohonan->id))
            ->assertOk()
            ->assertSee('Nomor akta kematian kurang tepat dan scan surat kuasa buram.')
            ->assertSee('Nama Pewasiat Awal')
            ->assertSee('AK-SALAH-001');

        // Submit revision with updated field and revised PDF
        $this->actingAs($user)
            ->post(route('permohonan.revisi.store', $permohonan->id), [
                'nama_lengkap' => 'Nama Pewasiat Revisi',
                'nomor_akta_kematian' => 'AK-BENAR-999',
                'surat_kuasa' => UploadedFile::fake()->create('surat_kuasa_revisi.pdf', 300, 'application/pdf'),
                'catatan_pemohon' => 'Sudah diperbaiki sesuai catatan.',
            ])
            ->assertRedirect(route('permohonan.index'));

        $permohonan->refresh();
        $this->assertSame('menunggu_verifikasi', $permohonan->status);
        $this->assertSame('Nama Pewasiat Revisi', $permohonan->pewasiat->nama_lengkap);
        $this->assertSame('AK-BENAR-999', $permohonan->pewasiat->nomor_akta_kematian);

        // Pre-revision data snapshot must be preserved intact in permohonan_revisis
        $revisiRecord = PermohonanRevisi::where('permohonan_id', $permohonan->id)->firstOrFail();
        $this->assertSame(1, $revisiRecord->revisi_ke);
        $this->assertSame('Nama Pewasiat Awal', $revisiRecord->data_sebelum_revisi['nama_lengkap']);
        $this->assertSame('AK-SALAH-001', $revisiRecord->data_sebelum_revisi['nomor_akta_kematian']);
        $this->assertSame('AK-BENAR-999', $revisiRecord->data_sesudah_revisi['nomor_akta_kematian']);
        $this->assertSame('Nomor akta kematian kurang tepat dan scan surat kuasa buram.', $revisiRecord->alasan_revisi);

        // Original document row and physical file MUST NOT be overwritten or deleted
        $oldDoc->refresh();
        $this->assertFalse($oldDoc->is_active);
        $this->assertSame(0, $oldDoc->revisi_ke);
        Storage::disk('local')->assertExists($oldPath);

        $newDoc = Dokumen::where('permohonan_id', $permohonan->id)
            ->where('jenis_dokumen', 'surat_kuasa')
            ->where('is_active', true)
            ->firstOrFail();
        $this->assertNotSame($oldDoc->id, $newDoc->id);
        $this->assertTrue($newDoc->is_revisi);
        $this->assertSame(1, $newDoc->revisi_ke);
        Storage::disk('local')->assertExists($newDoc->file_path);
    }

    public function test_inbox_receives_pnbp_reminder_revisi_reminder_and_layanan_selesai_notifications(): void
    {
        Mail::fake();

        $pemohon = User::factory()->notaris()->create();
        $bendahara = User::factory()->create(['role' => 'bendahara', 'email_verified_at' => now()]);
        $petugas = User::factory()->create(['role' => 'petugas', 'email_verified_at' => now()]);
        $madya = User::factory()->create(['role' => 'kurator_madya', 'email_verified_at' => now()]);

        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-INBOX-001',
            'status' => 'menunggu_verifikasi',
        ]);
        $voucher = Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'AHU-INBOX-001',
            'status_pembayaran' => 'belum_bayar',
            'nominal' => 500000,
        ]);

        // 1. Bendahara sends PNBP reminder -> Inbox notification
        $this->actingAs($bendahara)
            ->post(route('bendahara.verifikasi.reminder', $permohonan->id))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $pemohon->id,
            'type' => 'pnbp-reminder',
        ]);

        // Mark PNBP paid so Petugas can process revision
        $voucher->update(['status_pembayaran' => 'lunas']);

        // 2. Petugas returns permohonan for revisi -> Inbox notification
        $this->actingAs($petugas)
            ->post(route('petugas.tindak-lanjut', $permohonan->id), [
                'status' => 'revisi',
                'catatan' => 'Lampirkan scan asli akta penyimpanan wasiat.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $pemohon->id,
            'type' => 'revisi-berkas',
        ]);

        // 3. Madya completes & archives service -> Inbox notification with download link
        $this->actingAs($madya)
            ->post(route('madya.layanan.arsipkan', $permohonan->id))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $pemohon->id,
            'type' => 'layanan-selesai',
        ]);

        // Pemohon views Inbox page and sees all 3 messages & filters
        $inboxResponse = $this->actingAs($pemohon)->get(route('inbox.index'));
        $inboxResponse->assertOk()
            ->assertSee('Inbox')
            ->assertSee('Reminder Pembayaran PNBP')
            ->assertSee('Reminder Revisi Berkas')
            ->assertSee('Lampirkan scan asli akta penyimpanan wasiat.')
            ->assertSee('Layanan Telah Selesai')
            ->assertSee('Unduh Dokumen')
            ->assertSee(route('permohonan.unduh-dokumen', $permohonan->id));

        // Filter by selesai shows only layanan selesai
        $this->actingAs($pemohon)
            ->get(route('notifications.index', ['kategori' => 'selesai']))
            ->assertOk()
            ->assertSee('Layanan Telah Selesai')
            ->assertDontSee('Reminder Pembayaran PNBP - WST-INBOX-001');
    }
}
