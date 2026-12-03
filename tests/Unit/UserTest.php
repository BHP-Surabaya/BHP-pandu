<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    /**
     * Test role helper methods on User model.
     */
    public function test_user_role_helpers(): void
    {
        $admin = new User(['role' => 'master_admin']);
        $petugas = new User(['role' => 'petugas']);
        $kasi = new User(['role' => 'kasi']);
        $bendahara = new User(['role' => 'bendahara']);
        $pemohon = new User(['role' => 'pemohon']);

        $this->assertTrue($admin->isMasterAdmin());
        $this->assertFalse($admin->isPetugas());
        $this->assertFalse($admin->isKasi());
        $this->assertFalse($admin->isBendahara());
        $this->assertFalse($admin->isPemohon());

        $this->assertTrue($petugas->isPetugas());
        $this->assertFalse($petugas->isMasterAdmin());
        $this->assertFalse($petugas->isKasi());
        $this->assertFalse($petugas->isBendahara());
        $this->assertFalse($petugas->isPemohon());

        $this->assertTrue($kasi->isKasi());
        $this->assertFalse($kasi->isMasterAdmin());
        $this->assertFalse($kasi->isPetugas());
        $this->assertFalse($kasi->isBendahara());
        $this->assertFalse($kasi->isPemohon());

        $this->assertTrue($bendahara->isBendahara());
        $this->assertFalse($bendahara->isMasterAdmin());
        $this->assertFalse($bendahara->isPetugas());
        $this->assertFalse($bendahara->isKasi());
        $this->assertFalse($bendahara->isPemohon());

        $this->assertTrue($pemohon->isPemohon());
        $this->assertFalse($pemohon->isMasterAdmin());
        $this->assertFalse($pemohon->isPetugas());
        $this->assertFalse($pemohon->isKasi());
        $this->assertFalse($bendahara_penerimaan = (new User(['role' => 'bendahara_penerimaan']))->isPemohon());
        $this->assertTrue((new User(['role' => 'bendahara_penerimaan']))->isBendahara());

        $kasubbag = new User(['role' => 'kasubbag']);
        $this->assertTrue($kasubbag->isKasubbag());
        $this->assertFalse($kasubbag->isBhpStaff());
        $this->assertFalse($kasubbag->requiresGoogle2fa());
        $this->assertSame('Kepala Subbagian Umum', $kasubbag->status_akun_label);

        $kepalaBhp = new User(['role' => 'kepala_bhp', 'pekerjaan' => 'Kepala Balai Harta Peninggalan Surabaya']);
        $this->assertTrue($kepalaBhp->isKepalaBhp());
        $this->assertTrue($kepalaBhp->isBhpStaff());
        $this->assertFalse($kepalaBhp->isMasterAdmin());
        $this->assertFalse($kepalaBhp->isKasi());
        $this->assertFalse($kepalaBhp->isPetugas());
        $this->assertFalse($kepalaBhp->isPemohon());
        $this->assertSame('Kepala BHP Surabaya', $kepalaBhp->status_akun_label);

        $kepalaBalai = new User(['role' => 'kepala_balai']);
        $this->assertTrue($kepalaBalai->isKepalaBhp());

        $kuratorMadya = new User(['role' => 'kurator_madya', 'pekerjaan' => 'Kurator Keperdataan Madya']);
        $this->assertTrue($kuratorMadya->isKuratorMadya());
        $this->assertFalse($kuratorMadya->isKuratorPertama());
        $this->assertFalse($kuratorMadya->isKuratorMuda());
        $this->assertSame('Kurator Keperdataan Madya', $kuratorMadya->status_akun_label);

        $kuratorMuda = new User(['role' => 'kurator_muda', 'pekerjaan' => 'Kurator Keperdataan Muda']);
        $this->assertTrue($kuratorMuda->isKuratorMuda());
        $this->assertFalse($kuratorMuda->isKuratorPertama());
        $this->assertFalse($kuratorMuda->isKuratorMadya());
        $this->assertSame('Kurator Keperdataan Muda', $kuratorMuda->status_akun_label);

        $kuratorPertama = new User(['role' => 'petugas', 'pekerjaan' => 'Kurator Keperdataan Pertama']);
        $this->assertTrue($kuratorPertama->isKuratorPertama());
        $this->assertFalse($kuratorPertama->isKuratorMuda());
        $this->assertFalse($kuratorPertama->isKuratorMadya());
        $this->assertSame('Kurator Keperdataan Pertama', $kuratorPertama->status_akun_label);
    }

    /**
     * Test initial generation from user name.
     */
    public function test_user_initials_accessor(): void
    {
        $singleWord = new User(['name' => 'Petugas']);
        $twoWords = new User(['name' => 'BHP Surabaya']);
        $multipleWords = new User(['name' => 'Balai Harta Peninggalan']);
        $titledUser = new User(['name' => 'Dr. H. Prasetyo Wibowo']);

        $this->assertSame('PE', $singleWord->initials);
        $this->assertSame('BS', $twoWords->initials);
        $this->assertSame('BP', $multipleWords->initials);
        $this->assertSame('PW', $titledUser->initials);
    }

    /**
     * Test account status and verification helpers.
     */
    public function test_user_account_status_and_verification_helpers(): void
    {
        $unverifiedNotaris = new User([
            'jenis_akun' => 'notaris',
            'pekerjaan' => 'Notaris',
            'status_akun' => 'perorangan',
            'status_verifikasi' => 'menunggu_verifikasi',
        ]);

        $this->assertTrue($unverifiedNotaris->isNotaris());
        $this->assertTrue($unverifiedNotaris->isVerifikasiPending());
        $this->assertFalse($unverifiedNotaris->isTerverifikasi());
        $this->assertTrue($unverifiedNotaris->isPerorangan());
        $this->assertSame('Akun Perorangan', $unverifiedNotaris->status_akun_label);

        $verifiedPengacara = new User([
            'jenis_akun' => 'pengacara',
            'pekerjaan' => 'Pengacara',
            'status_akun' => 'pengacara',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->assertTrue($verifiedPengacara->isPengacara());
        $this->assertFalse($verifiedPengacara->isVerifikasiPending());
        $this->assertTrue($verifiedPengacara->isTerverifikasi());
        $this->assertFalse($verifiedPengacara->isPerorangan());
        $this->assertSame('Akun Pengacara', $verifiedPengacara->status_akun_label);
    }
}
