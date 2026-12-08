<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ActivityWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_petugas_is_redirected_to_petugas_dashboard(): void
    {
        $petugas = User::factory()->create([
            'role' => 'petugas',
        ]);

        $response = $this->actingAs($petugas)->get('/dashboard');

        $response->assertRedirect(route('petugas.dashboard'));
    }

    public function test_notaris_sees_wasiat_services_and_not_kepailitan(): void
    {
        $notaris = User::factory()->notaris()->create([
            'name' => 'Fernanda',
        ]);

        $response = $this->actingAs($notaris)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang, Fernanda');
        $response->assertSee('Pembukaan Wasiat');
        $response->assertSee('Pendaftaran Wasiat');
        $response->assertSee('Perwalian');
        $response->assertSee('Pengampuan');
        $response->assertSee('SKHW');
        $response->assertSee('Harta Kekayaan Yang Pemiliknya Tidak Hadir');
        $response->assertSee('Harta Peninggalan Yang Tidak Terurus');
        $response->assertSee('Uang Pihak Ketiga');
        $response->assertDontSee('Layanan Harta Kekayaan');
        $response->assertDontSee('Layanan Harta Peninggalan');
        $response->assertDontSee('Layanan Uang Pihak Ketiga');
        $response->assertDontSee(route('layanan.pengembangan', 'kepailitan'));
    }

    public function test_pengacara_sees_kepailitan_and_not_wasiat(): void
    {
        $pengacara = User::factory()->pengacara()->create([
            'name' => 'Budi Advokat',
        ]);

        $response = $this->actingAs($pengacara)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang, Budi Advokat');
        $response->assertSee('Kepailitan');
        $response->assertSee(route('layanan.pengembangan', 'kepailitan'));
        $response->assertDontSee('Layanan Kepailitan');
        $response->assertSee('Perwalian');
        $response->assertDontSee('Pembukaan Wasiat');
        $response->assertDontSee('Pendaftaran Wasiat');
    }

    public function test_perorangan_does_not_see_wasiat_nor_kepailitan(): void
    {
        $perorangan = User::factory()->perorangan()->create([
            'name' => 'Warga Biasa',
        ]);

        $response = $this->actingAs($perorangan)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang, Warga Biasa');
        $response->assertSee('Perwalian');
        $response->assertSee('Pengampuan');
        $response->assertSee('SKHW');
        $response->assertDontSee('Pembukaan Wasiat');
        $response->assertDontSee('Pendaftaran Wasiat');
        $response->assertDontSee(route('layanan.pengembangan', 'kepailitan'));
    }

    public function test_portal_layout_renders_sidebar_display_name_and_unread_notifications_badge(): void
    {
        $user = User::factory()->notaris()->create([
            'name' => 'Sidebar Display Tester',
        ]);

        $user->notify(new ActivityWarningNotification(
            activityLogId: 1,
            message: 'Mohon tinjau aktivitas akun.',
            senderName: 'Kasubbag Umum',
            reason: 'Uji notifikasi',
        ));

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Sidebar Display Tester');
        $response->assertSee('bg-rose-400 px-2 py-0.5 text-xs font-bold text-rose-950">1</span>', false);
        $response->assertDontSee('<?php', false);
        $response->assertDontSee('@php', false);
    }
}
