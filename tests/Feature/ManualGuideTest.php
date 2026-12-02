<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_manual_guide(): void
    {
        $response = $this->get(route('manual-guide'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_manual_guide(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('manual-guide'));

        $response->assertOk()
            ->assertSee('Panduan Penggunaan Aplikasi')
            ->assertSee('Manual Guide')
            ->assertSee('Pembukaan Wasiat Tertutup')
            ->assertSee('SIMPADHU AHU')
            ->assertSee('Tahap 1')
            ->assertSee('Histori Permohonan')
            ->assertSee('Perlu Revisi')
            ->assertSee('masih dalam pengembangan');
    }

    public function test_master_admin_can_view_admin_manual_guide_and_sidebar_menu(): void
    {
        $admin = User::factory()->create([
            'role' => 'master_admin',
            'status_akun' => 'master_admin',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $response = $this->actingAs($admin)->get(route('manual-guide'));

        $response->assertOk()
            ->assertSee('Panduan Master Admin')
            ->assertSee('Verifikasi Berkas Akun')
            ->assertSee('Menemukan akun yang perlu dikelola')
            ->assertSee('Memeriksa dan memutuskan pengajuan')
            ->assertSee('Mengubah status akun atau menghapus akun')
            ->assertSee('Data Permohonan')
            ->assertSee('Profil dan keamanan')
            ->assertSee('Penghapusan akun bersifat permanen')
            ->assertDontSee('Panduan dari pembuatan akun sampai pemantauan permohonan layanan BHP Surabaya.');
    }
}
