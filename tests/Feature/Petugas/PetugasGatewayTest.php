<?php

namespace Tests\Feature\Petugas;

use App\Http\Controllers\Petugas\PetugasGatewayController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetugasGatewayTest extends TestCase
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
            'name' => 'Pemohon Biasa',
            'role' => 'pemohon',
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleAntreanItem(array $overrides = []): array
    {
        return array_merge([
            'id' => 1,
            'nomor_layanan' => 'W15.AHU.BHP.04.01-1104',
            'jenis_layanan' => 'Penerbitan SKHW',
            'nama_dokumen' => 'Konsep_Disetujui_SKHW_1104.pdf',
            'nama_pemohon' => 'Ir. Bambang Hermanto',
            'email_pemohon' => 'bambang.hermanto@mail.id',
            'penanggungjawab' => 'Iman, S.H.',
            'tanggal_permohonan' => '07 Nov 2026',
            'status_dokumen' => 'siap',
            'status_label' => 'Dokumen Siap',
            'status_detail' => 'Disetujui Kepala - Siap Barcode & e-TTD',
            'bisa_diproses' => true,
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('petugas.gateway.index'));
        $response->assertRedirect(route('login'));

        $responseRiwayat = $this->get(route('petugas.gateway.riwayat'));
        $responseRiwayat->assertRedirect(route('login'));
    }

    public function test_pemohon_cannot_access_gateway_pages(): void
    {
        $pemohon = $this->createPemohonUser();

        $response = $this->actingAs($pemohon)->get(route('petugas.gateway.index'));
        $response->assertForbidden();

        $responseRiwayat = $this->actingAs($pemohon)->get(route('petugas.gateway.riwayat'));
        $responseRiwayat->assertForbidden();
    }

    public function test_petugas_can_view_gateway_proses_barcode_dan_ttd(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)->get(route('petugas.gateway.index'));

        $response->assertOk();
        $response->assertSee('Gateway Layanan');
        $response->assertSee('Proses Barcode');
        $response->assertSee('Lihat Riwayat Terkirim (0)');
        $response->assertSee('Tidak ada antrean dokumen ditemukan.');
        $response->assertDontSee('Ir. Bambang Hermanto');
        $response->assertDontSee('W15.AHU.BHP.04.01-1104');
        $this->assertSame(0, PetugasGatewayController::getSiapProsesCount());
        $this->assertSame(0, PetugasGatewayController::getTerkirimCount());
    }

    public function test_petugas_can_view_gateway_antrean_when_session_has_items(): void
    {
        $petugas = $this->createPetugasUser();
        $items = [
            $this->sampleAntreanItem(),
            $this->sampleAntreanItem([
                'id' => 2,
                'nomor_layanan' => 'W15.AHU.BHP.04.05-0319',
                'nama_pemohon' => 'Pemohon Menunggu',
                'status_dokumen' => 'menunggu',
                'status_label' => 'Menunggu Dokumen',
                'bisa_diproses' => false,
            ]),
        ];

        $response = $this->actingAs($petugas)
            ->withSession(['gateway_antrean' => $items])
            ->get(route('petugas.gateway.index'));

        $response->assertOk();
        $response->assertSee('W15.AHU.BHP.04.01-1104');
        $response->assertSee('Ir. Bambang Hermanto');
        $response->assertSee('Dokumen Siap');
        $response->assertSee('Menunggu Dokumen');
        $response->assertSee('Download Dokumen');
        $response->assertSee('Upload &amp; Kirim Dokumen', false);
        $this->assertSame(1, PetugasGatewayController::getSiapProsesCount());
    }

    public function test_petugas_can_view_gateway_riwayat_pengiriman(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)->get(route('petugas.gateway.riwayat'));

        $response->assertOk();
        $response->assertSee('Riwayat Upload dan Pengiriman Dokumen');
        $response->assertSee('0 dokumen terkirim');
        $response->assertSee('Tidak ada riwayat pengiriman dokumen ditemukan.');
        $response->assertDontSee('Raden Ahmad Fauzan');
        $response->assertDontSee('W15.AHU.BHP.04.01-0850');
    }

    public function test_petugas_can_download_draft_dokumen(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)
            ->withSession(['gateway_antrean' => [$this->sampleAntreanItem()]])
            ->get(route('petugas.gateway.download', 1));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_petugas_can_upload_and_kirim_dokumen(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)
            ->withSession(['gateway_antrean' => [$this->sampleAntreanItem()]])
            ->post(route('petugas.gateway.upload-kirim', 1), [
                'konfirmasi' => '1',
                'catatan' => 'Selesai disematkan barcode & e-TTD resmi.',
            ]);

        $response->assertRedirect(route('petugas.gateway.index'));
        $response->assertSessionHas('success');
        $this->assertSame(0, PetugasGatewayController::getSiapProsesCount());
        $this->assertSame(1, PetugasGatewayController::getTerkirimCount());

        // Pastikan item id 1 pindah ke riwayat pengiriman
        $responseRiwayat = $this->actingAs($petugas)->get(route('petugas.gateway.riwayat'));
        $responseRiwayat->assertOk();
        $responseRiwayat->assertSee('W15.AHU.BHP.04.01-1104');
        $responseRiwayat->assertSee('Ir. Bambang Hermanto');
        $responseRiwayat->assertSee('Terkirim ke Pemohon');
    }

    public function test_petugas_can_reset_gateway_data(): void
    {
        $petugas = $this->createPetugasUser();

        $response = $this->actingAs($petugas)
            ->withSession(['gateway_antrean' => [$this->sampleAntreanItem()]])
            ->post(route('petugas.gateway.reset'));

        $response->assertRedirect(route('petugas.gateway.index'));
        $response->assertSessionHas('success');
        $this->assertSame(0, PetugasGatewayController::getSiapProsesCount());
        $this->assertSame(0, PetugasGatewayController::getTerkirimCount());
    }
}
