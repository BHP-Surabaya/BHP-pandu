<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createMasterAdmin(): User
    {
        return User::factory()->create([
            'role' => 'master_admin',
            'status_akun' => 'master_admin',
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

    private function createPemohonNotarisPending(): User
    {
        return User::factory()->create([
            'role' => 'pemohon',
            'pekerjaan' => 'Notaris',
            'jenis_akun' => 'notaris',
            'status_akun' => 'perorangan',
            'status_verifikasi' => 'menunggu_verifikasi',
            'sk_notaris' => 'sk_notaris/sample.pdf',
            'sk_ppat' => 'sk_ppat/sample.pdf',
        ]);
    }

    private function createPemohonPengacaraPending(): User
    {
        return User::factory()->create([
            'role' => 'pemohon',
            'pekerjaan' => 'Pengacara',
            'jenis_akun' => 'pengacara',
            'status_akun' => 'perorangan',
            'status_verifikasi' => 'menunggu_verifikasi',
            'berita_acara_sumpah' => 'berita_acara_sumpah/sample.pdf',
            'id_card_pengacara' => 'id_card_pengacara/sample.jpg',
        ]);
    }

    public function test_guest_cannot_access_verification_page(): void
    {
        $response = $this->get(route('admin.verifikasi.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_regular_pemohon_cannot_access_verification_page(): void
    {
        $pemohon = User::factory()->create(['role' => 'pemohon']);

        $response = $this->actingAs($pemohon)->get(route('admin.verifikasi.index'));

        $response->assertForbidden();
    }

    public function test_petugas_cannot_access_verification_page(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);

        $response = $this->actingAs($petugas)->get(route('admin.verifikasi.index'));

        $response->assertForbidden();
    }

    public function test_master_admin_can_view_verification_index_and_pending_users(): void
    {
        $admin = $this->createMasterAdmin();
        $notaris = $this->createPemohonNotarisPending();

        $response = $this->actingAs($admin)->get(route('admin.verifikasi.index'));

        $response->assertOk();
        $response->assertSee($notaris->name);
        $response->assertSee('Menunggu Verifikasi');
    }

    public function test_master_admin_sees_user_and_employee_tables_by_default(): void
    {
        $admin = $this->createMasterAdmin();
        $accounts = User::factory()->count(11)->create(['role' => 'pemohon']);
        $employee = User::factory()->create([
            'name' => 'Pegawai Internal',
            'role' => 'kasi',
            'status_akun' => 'kasi',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.verifikasi.index'));

        $response->assertOk()
            ->assertSeeInOrder(['Akun Pengguna', '11 akun', 'Pegawai', $employee->name]);

        $employeeFilterResponse = $this->actingAs($admin)->get(route('admin.verifikasi.index', ['status' => 'pegawai']));

        $employeeFilterResponse->assertOk()
            ->assertSee($employee->name)
            ->assertDontSee($accounts->first()->name);
    }

    public function test_master_admin_can_filter_account_table_by_account_type(): void
    {
        $admin = $this->createMasterAdmin();
        $perorangan = User::factory()->create([
            'name' => 'Akun Perorangan Filter',
            'role' => 'pemohon',
            'status_akun' => 'perorangan',
        ]);
        $notaris = User::factory()->create([
            'name' => 'Akun Notaris Filter',
            'role' => 'pemohon',
            'status_akun' => 'notaris',
        ]);
        $pengacara = User::factory()->create([
            'name' => 'Akun Pengacara Filter',
            'role' => 'pemohon',
            'status_akun' => 'pengacara',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.verifikasi.index', ['user_type' => 'notaris']));

        $response->assertOk()
            ->assertSee($notaris->name)
            ->assertDontSee($perorangan->name)
            ->assertDontSee($pengacara->name);
    }

    public function test_master_admin_account_table_displays_plain_nik_for_encrypted_user_data(): void
    {
        $admin = $this->createMasterAdmin();
        $plainNik = '3578012345678912';
        $user = User::factory()->create([
            'name' => 'Pengguna dengan NIK',
            'role' => 'pemohon',
            'nik' => $plainNik,
        ]);
        $encryptedNik = DB::table('users')->where('id', $user->id)->value('nik');

        $response = $this->actingAs($admin)->get(route('admin.verifikasi.index'));

        $response->assertOk()
            ->assertSee('NIK: '.$plainNik)
            ->assertDontSee($encryptedNik, false);
    }

    public function test_master_admin_account_table_does_not_expose_unreadable_encrypted_nik(): void
    {
        $admin = $this->createMasterAdmin();
        $user = User::factory()->create([
            'name' => 'Pengguna dengan NIK lama',
            'role' => 'pemohon',
        ]);
        $unreadableEncryptedNik = 'eyJpdiI6ImJhZCIsInZhbHVlIjoiYmFkIn0=';
        DB::table('users')->where('id', $user->id)->update(['nik' => $unreadableEncryptedNik]);

        $response = $this->actingAs($admin)->get(route('admin.verifikasi.index'));

        $response->assertOk()
            ->assertSee('NIK perlu diperiksa')
            ->assertDontSee($unreadableEncryptedNik, false);
    }

    public function test_master_admin_can_view_verification_detail(): void
    {
        $admin = $this->createMasterAdmin();
        $notaris = $this->createPemohonNotarisPending();

        $response = $this->actingAs($admin)->get(route('admin.verifikasi.show', $notaris));

        $response->assertOk();
        $response->assertSee($notaris->name);
        $response->assertSee('SK Notaris');
        $response->assertSee('BA Sumpah Notaris');
    }

    public function test_master_admin_can_approve_notaris_account(): void
    {
        $admin = $this->createMasterAdmin();
        $notaris = $this->createPemohonNotarisPending();

        $response = $this->actingAs($admin)->post(route('admin.verifikasi.approve', $notaris), [
            'catatan_verifikasi' => 'Dokumen valid dan disetujui.',
        ]);

        $response->assertRedirect(route('admin.verifikasi.index'));
        $response->assertSessionHas('status');

        $notaris->refresh();
        $this->assertSame('notaris', $notaris->status_akun);
        $this->assertSame('terverifikasi', $notaris->status_verifikasi);
        $this->assertNotNull($notaris->verified_at);
    }

    public function test_master_admin_can_approve_pengacara_account(): void
    {
        $admin = $this->createMasterAdmin();
        $pengacara = $this->createPemohonPengacaraPending();

        $response = $this->actingAs($admin)->post(route('admin.verifikasi.approve', $pengacara));

        $response->assertRedirect(route('admin.verifikasi.index'));

        $pengacara->refresh();
        $this->assertSame('pengacara', $pengacara->status_akun);
        $this->assertSame('terverifikasi', $pengacara->status_verifikasi);
        $this->assertNotNull($pengacara->verified_at);
    }

    public function test_master_admin_can_reject_verification_with_notes(): void
    {
        $admin = $this->createMasterAdmin();
        $notaris = $this->createPemohonNotarisPending();

        $response = $this->actingAs($admin)->post(route('admin.verifikasi.reject', $notaris), [
            'catatan_verifikasi' => 'File SK Notaris buram dan tidak dapat dibaca.',
        ]);

        $response->assertRedirect(route('admin.verifikasi.index'));

        $notaris->refresh();
        $this->assertSame('perorangan', $notaris->status_akun);
        $this->assertSame('ditolak', $notaris->status_verifikasi);
        $this->assertSame('File SK Notaris buram dan tidak dapat dibaca.', $notaris->catatan_verifikasi);

        // Efek penolakan langsung terlihat di dashboard dan profil pemohon
        $this->actingAs($notaris)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan Verifikasi Profesi Ditolak')
            ->assertSee('File SK Notaris buram dan tidak dapat dibaca.');

        $this->actingAs($notaris)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Verifikasi Profesi Ditolak')
            ->assertSee('File SK Notaris buram dan tidak dapat dibaca.');

        // Unggah ulang berkas legalitas di profil mengembalikan status ke menunggu_verifikasi
        Storage::fake('local');
        $newSk = UploadedFile::fake()->create('sk_notaris_baru.pdf', 200, 'application/pdf');
        $this->actingAs($notaris)
            ->patch(route('profile.update'), [
                'name' => $notaris->name,
                'email' => $notaris->email,
                'sk_notaris' => $newSk,
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('menunggu_verifikasi', $notaris->fresh()->status_verifikasi);
    }

    public function test_master_admin_is_redirected_to_verification_from_dashboard(): void
    {
        $admin = $this->createMasterAdmin();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertRedirect(route('admin.verifikasi.index'));
    }

    public function test_master_admin_can_switch_user_status_to_notaris(): void
    {
        $admin = $this->createMasterAdmin();
        $user = User::factory()->create([
            'role' => 'pemohon',
            'pekerjaan' => 'Perorangan',
            'status_akun' => 'perorangan',
            'jenis_akun' => 'perorangan',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.verifikasi.update-status', $user), [
            'status_akun' => 'notaris',
            'catatan_verifikasi' => 'Dipindahkan ke Notaris oleh admin.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('notaris', $user->status_akun);
        $this->assertSame('notaris', $user->jenis_akun);
        $this->assertSame('Notaris', $user->pekerjaan);
        $this->assertSame('terverifikasi', $user->status_verifikasi);
        $this->assertNotNull($user->verified_at);
    }

    public function test_master_admin_can_switch_user_status_to_pengacara(): void
    {
        $admin = $this->createMasterAdmin();
        $user = User::factory()->create([
            'role' => 'pemohon',
            'pekerjaan' => 'Perorangan',
            'status_akun' => 'perorangan',
            'jenis_akun' => 'perorangan',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.verifikasi.update-status', $user), [
            'status_akun' => 'pengacara',
        ]);

        $response->assertRedirect();

        $user->refresh();
        $this->assertSame('pengacara', $user->status_akun);
        $this->assertSame('pengacara', $user->jenis_akun);
        $this->assertSame('Pengacara', $user->pekerjaan);
        $this->assertSame('terverifikasi', $user->status_verifikasi);
    }

    public function test_master_admin_can_switch_user_status_to_perorangan(): void
    {
        $admin = $this->createMasterAdmin();
        $user = User::factory()->create([
            'role' => 'pemohon',
            'pekerjaan' => 'Notaris',
            'status_akun' => 'notaris',
            'jenis_akun' => 'notaris',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.verifikasi.update-status', $user), [
            'status_akun' => 'perorangan',
        ]);

        $response->assertRedirect();

        $user->refresh();
        $this->assertSame('perorangan', $user->status_akun);
        $this->assertSame('Perorangan', $user->pekerjaan);
    }

    public function test_master_admin_cannot_switch_to_invalid_status(): void
    {
        $admin = $this->createMasterAdmin();
        $user = User::factory()->create(['role' => 'pemohon']);

        $response = $this->actingAs($admin)->post(route('admin.verifikasi.update-status', $user), [
            'status_akun' => 'invalid_status',
        ]);

        $response->assertSessionHasErrors('status_akun');
    }

    public function test_master_admin_can_delete_user_account_and_related_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('sk_notaris/sample.pdf', 'content');
        Storage::disk('public')->put('foto_profil/avatar.jpg', 'img');

        $admin = $this->createMasterAdmin();
        $user = User::factory()->create([
            'role' => 'pemohon',
            'sk_notaris' => 'sk_notaris/sample.pdf',
            'foto_profil' => 'foto_profil/avatar.jpg',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.verifikasi.destroy', $user));

        $response->assertRedirect(route('admin.verifikasi.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertFalse(Storage::disk('public')->exists('sk_notaris/sample.pdf'));
        $this->assertFalse(Storage::disk('public')->exists('foto_profil/avatar.jpg'));
    }

    public function test_master_admin_cannot_delete_themselves_or_other_master_admin(): void
    {
        $admin = $this->createMasterAdmin();
        $otherAdmin = $this->createMasterAdmin();

        $responseSelf = $this->actingAs($admin)->delete(route('admin.verifikasi.destroy', $admin));
        $responseSelf->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $responseOther = $this->actingAs($admin)->delete(route('admin.verifikasi.destroy', $otherAdmin));
        $responseOther->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_non_admin_cannot_delete_user_account(): void
    {
        $pemohon = User::factory()->create(['role' => 'pemohon']);
        $targetUser = User::factory()->create(['role' => 'pemohon']);

        $response = $this->actingAs($pemohon)->delete(route('admin.verifikasi.destroy', $targetUser));

        $response->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $targetUser->id]);
    }
}
