<?php

namespace Tests\Feature\Security;

use App\Models\Dokumen;
use App\Models\Permohonan;
use App\Models\Pewasiat;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_madya_otp_endpoint_does_not_leak_preview_code_when_debug_is_disabled(): void
    {
        config(['app.debug' => false]);

        $madya = User::factory()->jfkkMadya()->create();
        $pemohon = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-SEC-OTP-001',
            'status' => 'proses_madya',
        ]);

        $response = $this->actingAs($madya)
            ->postJson(route('madya.layanan.kode-persetujuan', ['id' => $permohonan->id]));

        $response->assertOk();
        $response->assertJsonMissingPath('preview_code');
        $response->assertJsonMissingPath('sent_to');
    }

    public function test_madya_otp_verification_is_rate_limited_after_five_failed_attempts(): void
    {
        $madya = User::factory()->jfkkMadya()->create();
        $pemohon = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-SEC-OTP-002',
            'status' => 'proses_madya',
        ]);

        Cache::put("madya_otp_{$permohonan->id}", [
            'code' => '654321',
            'email' => 'yaffed@gmail.com',
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], 600);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($madya)
                ->postJson(route('madya.layanan.verifikasi-kode', ['id' => $permohonan->id]), [
                    'code' => '111111',
                ])
                ->assertStatus(422);
        }

        $this->actingAs($madya)
            ->postJson(route('madya.layanan.verifikasi-kode', ['id' => $permohonan->id]), [
                'code' => '654321',
            ])
            ->assertStatus(429);
    }

    public function test_profile_profession_documents_are_stored_on_private_local_disk_not_public(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->notaris()->create();

        $skNotaris = UploadedFile::fake()->create('sk_notaris.pdf', 120, 'application/pdf');
        $skPpat = UploadedFile::fake()->create('sk_ppat.pdf', 120, 'application/pdf');
        $baSumpah = UploadedFile::fake()->create('ba_sumpah.pdf', 120, 'application/pdf');
        $idCard = UploadedFile::fake()->create('id_card.pdf', 120, 'application/pdf');

        $response = $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'sk_notaris' => $skNotaris,
            'sk_ppat' => $skPpat,
            'berita_acara_sumpah' => $baSumpah,
            'id_card_pengacara' => $idCard,
        ]);

        $response->assertRedirect('/profile');

        $user->refresh();
        foreach ([$user->sk_notaris, $user->sk_ppat, $user->berita_acara_sumpah, $user->id_card_pengacara] as $path) {
            $this->assertNotEmpty($path);
            Storage::disk('local')->assertExists($path);
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_user_nik_hash_is_populated_and_used_for_login_and_lookup(): void
    {
        $plainNik = '3578018899001122';
        $user = User::factory()->create([
            'nik' => $plainNik,
            'role' => 'petugas',
            'email_verified_at' => now(),
        ]);

        $user->refresh();
        $this->assertSame(User::hashNik($plainNik), $user->getRawOriginal('nik_hash'));
        $this->assertSame($user->id, User::findByNik($plainNik)?->id);

        $loginResponse = $this->post('/login', [
            'email' => $plainNik,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_pemohon_cannot_overwrite_documents_when_permohonan_is_locked_or_already_submitted(): void
    {
        Storage::fake('local');

        $pemohon = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-SEC-LOCK-001',
            'status' => 'proses_madya',
            'dokumen_terkunci' => true,
        ]);

        $response = $this->actingAs($pemohon)->post(route('permohonan.tahap2.store', $permohonan->id), [
            'surat_kuasa' => UploadedFile::fake()->create('tampered.pdf', 100, 'application/pdf'),
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('dokumens', 0);
    }

    public function test_pemohon_can_resubmit_revisi_permohonan_back_to_menunggu_verifikasi(): void
    {
        Storage::fake('local');

        $pemohon = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-SEC-REV-001',
            'status' => 'revisi',
            'dokumen_terkunci' => false,
        ]);

        foreach (['surat_kuasa', 'akta_kematian', 'surat_keterangan_wasiat', 'akta_penyimpanan_wasiat', 'buku_nikah', 'akta_lahir_ktp_kk'] as $key) {
            Dokumen::create([
                'permohonan_id' => $permohonan->id,
                'jenis_dokumen' => $key,
                'file_path' => "dokumens/{$permohonan->id}/{$key}.pdf",
                'status' => 'diunggah',
            ]);
        }

        $this->actingAs($pemohon)->post(route('permohonan.tahap2.store', $permohonan->id), [
            'akta_kematian' => UploadedFile::fake()->create('akta_kematian_revisi.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('permohonan.tahap3', $permohonan->id));

        $this->actingAs($pemohon)->post(route('permohonan.tahap4.store', $permohonan->id), [
            'konfirmasi_kebenaran' => '1',
        ])->assertRedirect(route('permohonan.index'));

        $this->assertSame('menunggu_verifikasi', $permohonan->fresh()->status);
    }

    public function test_petugas_cannot_approve_permohonan_with_unpaid_pnbp_voucher(): void
    {
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'pekerjaan' => 'Kurator Keperdataan Pertama',
            'email_verified_at' => now(),
        ]);
        $pemohon = User::factory()->notaris()->create();
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-SEC-PNBP-001',
            'status' => 'menunggu_verifikasi',
        ]);
        Pewasiat::create([
            'permohonan_id' => $permohonan->id,
            'nama_lengkap' => 'Alm. Pewasiat',
            'nik' => '3578011708520001',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1952-08-17',
            'tempat_tinggal_terakhir' => 'Surabaya',
            'tempat_kematian' => 'Surabaya',
            'tanggal_kematian' => '2025-01-12',
            'nomor_akta_kematian' => 'AK-01',
            'tanggal_akta_kematian' => '2025-01-15',
            'pejabat_pembuat_akta_kematian' => 'Disdukcapil',
            'nomor_surat_dpw' => 'DPW-01',
            'tanggal_surat_dpw' => '2025-02-14',
            'status_pencatatan' => 'Terdaftar',
            'nomor_akta_penyimpanan' => 'WST-01',
            'tanggal_akta_penyimpanan' => '2019-11-05',
            'nama_notaris' => 'Notaris A',
            'kedudukan_notaris' => 'Surabaya',
            'status_kawin' => 'tidak_kawin',
        ]);
        Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'VCH-UNPAID-001',
            'nominal' => 500000,
            'status_pembayaran' => 'belum_bayar',
        ]);

        // Unpaid permohonan must not appear in Petugas active verification queue
        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertDontSee('WST-SEC-PNBP-001');

        // Direct POST to tindak-lanjut must also be blocked while unpaid
        $response = $this->actingAs($petugas)
            ->post(route('petugas.tindak-lanjut', ['id' => $permohonan->id]), [
                'status' => 'disetujui',
                'catatan' => 'Coba bypass PNBP',
            ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $response->assertSessionHas('error');
        $this->assertSame('menunggu_verifikasi', $permohonan->fresh()->status);
    }

    public function test_viewing_user_profession_document_records_audit_log(): void
    {
        Storage::fake('local');

        $notaris = User::factory()->notaris()->create();
        $skPath = UploadedFile::fake()->create('sk_notaris.pdf', 100, 'application/pdf')
            ->store('sk_notaris', 'local');
        $notaris->update(['sk_notaris' => $skPath]);

        $admin = User::factory()->create([
            'role' => 'master_admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('secure.user-dokumen.show', [$notaris->id, 'sk_notaris']))
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'view_user_dokumen',
            'user_id' => $admin->id,
            'resource_type' => 'user',
            'resource_id' => $notaris->id,
        ]);
    }
}
