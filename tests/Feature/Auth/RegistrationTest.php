<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Base valid payload for a standard Perorangan registration.
     *
     * @return array<string, mixed>
     */
    private function baseRegistrationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'nik' => '3578012345678901',
            'phone' => '081234567890',
            'pekerjaan_select' => 'Perorangan',
            'alamat_ktp' => 'Jl. Pemuda No. 1, Surabaya',
            'alamat_domisili' => 'Jl. Pemuda No. 1, Surabaya',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Kementerian Hukum RI');
        $response->assertDontSee('Kementerian Hukum dan HAM RI');
        $response->assertSee('BA Sumpah Notaris');
        $response->assertDontSee('SK PPAT');
        $response->assertSee('<option value="Notaris">Notaris</option>', false);
        $response->assertSee('<option value="Pengacara">Pengacara</option>', false);
        $response->assertSee('<option value="Perorangan">Perorangan</option>', false);
        $response->assertDontSee('<option value="Lainnya">', false);
        $response->assertDontSee('<option value="PPAT">', false);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload());

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
    }

    public function test_required_identity_and_address_fields_are_enforced_on_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'Incomplete User',
            'email' => 'incomplete@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'nik',
            'phone',
            'pekerjaan_select',
            'alamat_ktp',
            'alamat_domisili',
            'terms',
        ]);
    }

    public function test_new_users_can_register_with_nik_and_phone(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'Test Pemohon',
            'email' => 'pemohon@example.com',
        ]));

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'pemohon@example.com',
            'phone' => '081234567890',
            'role' => 'pemohon',
        ]);

        $createdUser = User::where('email', 'pemohon@example.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertSame('3578012345678901', $createdUser->nik);
    }

    public function test_new_users_can_register_with_pekerjaan_notaris(): void
    {
        Storage::fake('local');

        $skNotaris = UploadedFile::fake()->create('sk_notaris.pdf', 500, 'application/pdf');
        $baSumpahNotaris = UploadedFile::fake()->create('ba_sumpah_notaris.pdf', 500, 'application/pdf');

        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'Notaris User',
            'email' => 'notaris@example.com',
            'pekerjaan_select' => 'Notaris',
            'sk_notaris' => $skNotaris,
            'ba_sumpah_notaris' => $baSumpahNotaris,
            'alamat_kantor' => 'Jl. Dharmahusada Indah No. 12, Surabaya',
        ]));

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $user = User::where('email', 'notaris@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Notaris', $user->pekerjaan);
        $this->assertSame('notaris', $user->jenis_akun);
        $this->assertSame('perorangan', $user->status_akun);
        $this->assertSame('menunggu_verifikasi', $user->status_verifikasi);
        $this->assertTrue($user->isVerifikasiPending());
        $this->assertSame('Jl. Dharmahusada Indah No. 12, Surabaya', $user->alamat_kantor);
        $this->assertNotNull($user->sk_notaris);
        $this->assertNotNull($user->berita_acara_sumpah);
        $this->assertNull($user->sk_ppat);

        Storage::disk('local')->assertExists($user->sk_notaris);
        Storage::disk('local')->assertExists($user->berita_acara_sumpah);
    }

    public function test_sk_notaris_ba_sumpah_notaris_and_alamat_kantor_are_required_when_pekerjaan_is_notaris(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'Notaris Tanpa Berkas',
            'email' => 'notaris2@example.com',
            'pekerjaan_select' => 'Notaris',
        ]));

        $this->assertGuest();
        $response->assertSessionHasErrors(['sk_notaris', 'ba_sumpah_notaris', 'alamat_kantor']);
    }

    public function test_new_users_can_register_with_pekerjaan_pengacara(): void
    {
        Storage::fake('local');

        $baSumpah = UploadedFile::fake()->create('ba_sumpah.pdf', 500, 'application/pdf');
        $idCard = UploadedFile::fake()->create('id_card_pengacara.pdf', 500, 'application/pdf');

        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'Advokat Andi, S.H.',
            'email' => 'pengacara@example.com',
            'pekerjaan_select' => 'Pengacara',
            'berita_acara_sumpah' => $baSumpah,
            'id_card_pengacara' => $idCard,
            'alamat_kantor' => 'Jl. Basuki Rahmat No. 88, Surabaya',
        ]));

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $user = User::where('email', 'pengacara@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Pengacara', $user->pekerjaan);
        $this->assertSame('pengacara', $user->jenis_akun);
        $this->assertSame('perorangan', $user->status_akun);
        $this->assertSame('menunggu_verifikasi', $user->status_verifikasi);
        $this->assertTrue($user->isVerifikasiPending());
        $this->assertSame('Jl. Basuki Rahmat No. 88, Surabaya', $user->alamat_kantor);
        $this->assertNotNull($user->berita_acara_sumpah);
        $this->assertNotNull($user->id_card_pengacara);

        Storage::disk('local')->assertExists($user->berita_acara_sumpah);
        Storage::disk('local')->assertExists($user->id_card_pengacara);
    }

    public function test_berita_acara_sumpah_id_card_and_alamat_kantor_are_required_when_pekerjaan_is_pengacara(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'Pengacara Tanpa Dokumen',
            'email' => 'pengacara2@example.com',
            'pekerjaan_select' => 'Pengacara',
        ]));

        $this->assertGuest();
        $response->assertSessionHasErrors(['berita_acara_sumpah', 'id_card_pengacara', 'alamat_kantor']);
    }

    public function test_registration_documents_must_be_pdf_files(): void
    {
        Storage::fake('local');

        $imageFile = UploadedFile::fake()->create('scan.jpg', 500, 'image/jpeg');

        $notarisResponse = $this->post('/register', $this->baseRegistrationPayload([
            'email' => 'notaris-jpg@example.com',
            'pekerjaan_select' => 'Notaris',
            'sk_notaris' => $imageFile,
            'ba_sumpah_notaris' => UploadedFile::fake()->create('ba.png', 500, 'image/png'),
            'alamat_kantor' => 'Jl. Raya Darmo, Surabaya',
        ]));

        $notarisResponse->assertSessionHasErrors(['sk_notaris', 'ba_sumpah_notaris']);

        $pengacaraResponse = $this->post('/register', $this->baseRegistrationPayload([
            'email' => 'pengacara-jpg@example.com',
            'pekerjaan_select' => 'Pengacara',
            'berita_acara_sumpah' => $imageFile,
            'id_card_pengacara' => UploadedFile::fake()->create('id.png', 500, 'image/png'),
            'alamat_kantor' => 'Jl. Raya Darmo, Surabaya',
        ]));

        $pengacaraResponse->assertSessionHasErrors(['berita_acara_sumpah', 'id_card_pengacara']);
    }

    public function test_new_users_can_register_with_pekerjaan_lainnya(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'Advokat User',
            'email' => 'advokat@example.com',
            'pekerjaan_select' => 'Lainnya',
            'pekerjaan_custom' => 'Advokat / Pengacara',
        ]));

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'advokat@example.com',
            'pekerjaan' => 'Advokat / Pengacara',
        ]);
    }

    public function test_custom_pekerjaan_is_required_when_lainnya_is_selected(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'Custom User',
            'email' => 'custom@example.com',
            'pekerjaan_select' => 'Lainnya',
            'pekerjaan_custom' => '',
        ]));

        $response->assertSessionHasErrors('pekerjaan_custom');
        $this->assertGuest();
    }

    public function test_new_users_can_register_with_alamat_ktp_and_different_domisili(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'User Alamat',
            'email' => 'alamat@example.com',
            'alamat_ktp' => 'Jl. Kertajaya Indah No. 12, Surabaya',
            'alamat_domisili' => 'Jl. Diponegoro No. 45, Sidoarjo',
        ]));

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'alamat@example.com',
            'alamat_ktp' => 'Jl. Kertajaya Indah No. 12, Surabaya',
            'alamat_domisili' => 'Jl. Diponegoro No. 45, Sidoarjo',
        ]);
    }

    public function test_alamat_domisili_mirrors_alamat_ktp_when_checkbox_is_checked(): void
    {
        $response = $this->post('/register', $this->baseRegistrationPayload([
            'name' => 'User Sama KTP',
            'email' => 'samaktp@example.com',
            'alamat_ktp' => 'Jl. Pemuda No. 1, Surabaya',
            'alamat_domisili' => '',
            'domisili_sama_ktp' => '1',
        ]));

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'samaktp@example.com',
            'alamat_ktp' => 'Jl. Pemuda No. 1, Surabaya',
            'alamat_domisili' => 'Jl. Pemuda No. 1, Surabaya',
        ]);
    }
}
