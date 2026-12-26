<?php

namespace Tests\Feature;

use App\Http\Controllers\Bendahara\BendaharaPnbpController;
use App\Mail\PnbpPaymentReminderMail;
use App\Models\Permohonan;
use App\Models\Pewasiat;
use App\Models\User;
use App\Models\Voucher;
use App\Services\WorkingDaySlaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BendaharaPnbpTest extends TestCase
{
    use RefreshDatabase;

    private function createBendaharaUser(): User
    {
        return User::factory()->create([
            'name' => 'Bendahara Penerimaan BHP',
            'email' => 'bendahara@pandubhp.go.id',
            'role' => 'bendahara',
            'pekerjaan' => 'Bendahara Penerimaan',
            'status_akun' => 'bendahara',
            'status_verifikasi' => 'terverifikasi',
            'email_verified_at' => now(),
        ]);
    }

    private function createPemohonUser(): User
    {
        return User::factory()->create([
            'role' => 'pemohon',
            'email_verified_at' => now(),
        ]);
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get(route('bendahara.verifikasi.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_pemohon_cannot_access_bendahara_pnbp(): void
    {
        $pemohon = $this->createPemohonUser();

        $response = $this->actingAs($pemohon)->get(route('bendahara.verifikasi.index'));

        $response->assertForbidden();
    }

    public function test_bendahara_is_redirected_to_verifikasi_pnbp_from_root_dashboard(): void
    {
        $bendahara = $this->createBendaharaUser();

        $response = $this->actingAs($bendahara)->get(route('dashboard'));

        $response->assertRedirect(route('bendahara.verifikasi.index'));
    }

    public function test_bendahara_can_view_verifikasi_pnbp_page(): void
    {
        $bendahara = $this->createBendaharaUser();
        $pemohon = $this->createPemohonUser();

        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261125-001234',
            'status' => 'menunggu_verifikasi',
        ]);

        Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'AHU-001008002-99887766',
            'status_pembayaran' => 'belum_bayar',
            'nominal' => 500000,
        ]);

        $response = $this->actingAs($bendahara)->get(route('bendahara.verifikasi.index'));

        $response->assertOk();
        $response->assertSee('Verifikasi PNBP &amp; Standar Waktu Layanan', false);
        $response->assertSee('Daftar Antrean Verifikasi PNBP');
        $response->assertSee('Sudah Bayar');
        $response->assertSee('Belum Bayar');
        $response->assertSee('Reminder ke Pemohon');
        $response->assertSee('Standar Waktu Layanan Terlampaui');
        $response->assertSee('Tanggung Jawab Bendahara');
        $response->assertDontSee('Batas Standar Waktu Layanan 14 Hari');
        $response->assertDontSee('SLA Terlampaui');
        $response->assertDontSee('Harus Daftar Ulang');
        $response->assertSee('Rp 500.000');
        $response->assertDontSee('Kirim Reminder');
        $response->assertSee('AHU-001008002-99887766');
        $response->assertSee('Nomor Layanan');
        $response->assertSee('Voucher PNBP');
        $response->assertSee('Nama Pemohon');
        $response->assertSee('Nama Pewasiat');
        $response->assertDontSee('Jenis Layanan');
        $response->assertSee('https://ahu.go.id/billing/voucher');
        $response->assertSee('Cek AHU');
        $response->assertSee('openTindakLanjutModal', false);
        $response->assertSee('Verifikasi');
        $response->assertSee('Status Hasil Cek Web Billing AHU');
        $response->assertSee('Nomor Transaksi Penerimaan Negara (NTPN)');
        $response->assertSee('Lanjutkan Layanan ke KASI');
        $response->assertSee('Reminder ke Pemohon');
        $response->assertViewHas('stats', function (array $stats): bool {
            return ($stats['total_verifikasi'] ?? 0) === 1
                && ($stats['belum_bayar'] ?? 0) === 1;
        });
    }

    public function test_bendahara_can_filter_verifikasi_pnbp_by_status(): void
    {
        $bendahara = $this->createBendaharaUser();

        $responseSudah = $this->actingAs($bendahara)->get(route('bendahara.verifikasi.index', ['status' => 'sudah_bayar']));
        $responseSudah->assertOk();

        $responseBelum = $this->actingAs($bendahara)->get(route('bendahara.verifikasi.index', ['status' => 'belum_bayar']));
        $responseBelum->assertOk();

        $responseKadaluarsa = $this->actingAs($bendahara)->get(route('bendahara.verifikasi.index', ['status' => 'kadaluarsa']));
        $responseKadaluarsa->assertOk();
    }

    private function createPewasiat(int $permohonanId, string $nama = 'Pewasiat Contoh'): Pewasiat
    {
        return Pewasiat::create([
            'permohonan_id' => $permohonanId,
            'nama_lengkap' => $nama,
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
    }

    public function test_bendahara_can_submit_tindak_lanjut_with_ntpn_and_voucher(): void
    {
        Storage::fake('local');

        $bendahara = $this->createBendaharaUser();
        $pemohon = $this->createPemohonUser();

        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'W15.AHU.AHU.1.AH.06.01-00099',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->createPewasiat($permohonan->id, 'Alm. Uji Coba Testing');

        $voucher = Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'VCH-TEST-00099',
            'status_pembayaran' => 'belum_bayar',
            'nominal' => 500000,
        ]);

        $file = UploadedFile::fake()->create('bukti_voucher.pdf', 500, 'application/pdf');

        $payload = [
            'ntpn' => '261023B999888777',
            'nominal' => 500000,
            'tanggal_bayar' => '2026-10-23',
            'file_voucher' => $file,
            'catatan' => 'Verifikasi PNBP sukses melalui Simponi BNI.',
        ];

        $response = $this->actingAs($bendahara)
            ->post(route('bendahara.verifikasi.tindak-lanjut', 'db_'.$permohonan->id), $payload);

        $response->assertRedirect(route('bendahara.verifikasi.index'));
        $response->assertSessionHas('success');

        $voucher->refresh();
        $this->assertSame('lunas', $voucher->status_pembayaran);
        $this->assertSame('261023B999888777', $voucher->ntpn);
        $this->assertSame(500000, $voucher->nominal);
        $this->assertNotNull($voucher->file_voucher);
    }

    public function test_bendahara_can_verify_with_screenshot_only(): void
    {
        Storage::fake('local');

        $bendahara = $this->createBendaharaUser();
        $pemohon = $this->createPemohonUser();

        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261125-SIMPLE',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->createPewasiat($permohonan->id, 'Alm. Uji Coba Simpel');

        $voucher = Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'AHU-001008002-77766655',
            'status_pembayaran' => 'belum_bayar',
        ]);

        $screenshot = UploadedFile::fake()->image('ss_ahu.png');

        $response = $this->actingAs($bendahara)
            ->post(route('bendahara.verifikasi.tindak-lanjut', $permohonan->id), [
                'file_voucher' => $screenshot,
            ]);

        $response->assertRedirect(route('bendahara.verifikasi.index'));
        $response->assertSessionHas('success');

        $voucher->refresh();
        $this->assertSame('lunas', $voucher->status_pembayaran);
        $this->assertSame(500000, $voucher->nominal);
        $this->assertNotNull($voucher->tanggal_bayar);
        $this->assertNotNull($voucher->file_voucher);
    }

    public function test_bendahara_can_view_history_page(): void
    {
        $bendahara = $this->createBendaharaUser();

        $response = $this->actingAs($bendahara)->get(route('bendahara.history.index'));

        $response->assertOk();
        $response->assertSee('Riwayat Verifikasi PNBP');
        $response->assertSee('Total Penerimaan PNBP');
    }

    public function test_bendahara_can_export_history_to_csv(): void
    {
        $bendahara = $this->createBendaharaUser();

        $response = $this->actingAs($bendahara)->get(route('bendahara.history.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('content-disposition'));
    }

    public function test_get_pending_count_returns_belum_bayar_count(): void
    {
        $pemohon = $this->createPemohonUser();
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'W15.AHU.AHU.1.AH.06.01-00099',
            'status' => 'menunggu_verifikasi',
        ]);
        Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'VCH-TEST-00099',
            'status_pembayaran' => 'belum_bayar',
            'nominal' => 500000,
        ]);

        $count = BendaharaPnbpController::getPendingCount();

        $this->assertSame(1, $count);
    }

    public function test_unverified_permohonan_exceeding_14_calendar_days_is_auto_marked_paid_forwarded_to_kasi_and_logged_as_bendahara_liability(): void
    {
        // Jumat 25 Des 2026
        $this->travelTo(Carbon::create(2026, 12, 25, 10, 0, 0, 'Asia/Jakarta'));

        $bendahara = $this->createBendaharaUser();
        $kasi = User::factory()->create([
            'role' => 'kasi',
            'email_verified_at' => now(),
        ]);
        $pemohon = $this->createPemohonUser();

        // Masuk 11 Des 2026 -> Hari kalender ke-15 pada 25 Des 2026 (> 14 hari kalender -> kebobolan & dianggap bayar)
        $overdue = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261211-OVERDUE',
            'status' => 'menunggu_verifikasi',
        ]);
        $overdue->forceFill(['created_at' => Carbon::create(2026, 12, 11, 9, 0, 0, 'Asia/Jakarta')])->save();
        $overdueVoucher = Voucher::create([
            'permohonan_id' => $overdue->id,
            'nomor_voucher' => 'VCH-OVERDUE-001',
            'status_pembayaran' => 'belum_bayar',
        ]);

        // Masuk 12 Des 2026 -> tepat Hari kalender ke-14 pada 25 Des 2026 (belum lewat -> tetap belum_bayar)
        $stillWithinLimit = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261212-WITHIN14',
            'status' => 'menunggu_verifikasi',
        ]);
        $stillWithinLimit->forceFill(['created_at' => Carbon::create(2026, 12, 12, 9, 0, 0, 'Asia/Jakarta')])->save();
        $withinVoucher = Voucher::create([
            'permohonan_id' => $stillWithinLimit->id,
            'nomor_voucher' => 'VCH-WITHIN-001',
            'status_pembayaran' => 'belum_bayar',
        ]);

        // Sudah diverifikasi lunas secara normal oleh Bendahara
        $paidOld = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261101-PAID',
            'status' => 'menunggu_verifikasi',
        ]);
        $paidOld->forceFill(['created_at' => Carbon::create(2026, 11, 2, 9, 0, 0, 'Asia/Jakarta')])->save();
        Voucher::create([
            'permohonan_id' => $paidOld->id,
            'nomor_voucher' => 'VCH-PAID-001',
            'status_pembayaran' => 'lunas',
            'nominal' => 500000,
            'verified_at' => Carbon::create(2026, 11, 4, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        $response = $this->actingAs($bendahara)->get(route('bendahara.verifikasi.index', ['status' => 'kadaluarsa']));

        $response->assertOk();
        $response->assertSee('WST-20261211-OVERDUE');
        $response->assertDontSee('WST-20261212-WITHIN14');
        $response->assertDontSee('WST-20261101-PAID');
        $response->assertSee('Dianggap Bayar');
        $response->assertSee('Tenggat 14 Hari Kalender Terlampaui — Otomatis Dianggap Bayar');
        $response->assertSee('Kebobolan data menjadi tanggung jawab Bendahara');
        $response->assertViewHas('stats', function (array $stats): bool {
            return ($stats['kadaluarsa'] ?? 0) === 1
                && ($stats['sudah_bayar'] ?? 0) === 1
                && ($stats['belum_bayar'] ?? 0) === 1;
        });

        // Voucher overdue otomatis dianggap lunas + dicatat auto_verified_overdue & audit log
        $overdueVoucher->refresh();
        $this->assertSame('lunas', $overdueVoucher->status_pembayaran);
        $this->assertTrue($overdueVoucher->auto_verified_overdue);
        $this->assertNotNull($overdueVoucher->verified_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auto_verifikasi_pnbp_overdue',
            'permohonan_id' => $overdue->id,
        ]);

        // Voucher yang baru hari kalender ke-14 belum boleh auto-lunas
        $withinVoucher->refresh();
        $this->assertSame('belum_bayar', $withinVoucher->status_pembayaran);
        $this->assertFalse($withinVoucher->auto_verified_overdue);

        // Permohonan overdue otomatis masuk antrean KASI, sedangkan yang hari ke-14 belum masuk KASI
        $this->actingAs($kasi)
            ->get(route('kasi.dashboard'))
            ->assertOk()
            ->assertSee('WST-20261211-OVERDUE')
            ->assertDontSee('WST-20261212-WITHIN14');

        // SLA 14 hari kalender bagian KASI dimulai saat masuk KASI (verified_at = 25 Des -> Hari ke-1, sisa 13 hari, batas 07 Jan 2027)
        $kasiSla = WorkingDaySlaService::computeKasiSla($overdue->fresh('voucher'));
        $this->assertSame(1, $kasiSla['sla_hari_berjalan']);
        $this->assertSame(13, $kasiSla['sla_hari_tersisa']);
        $this->assertFalse($kasiSla['is_overdue']);
        $this->assertSame('2027-01-07', $kasiSla['deadline']->format('Y-m-d'));
    }

    public function test_kasi_to_completion_sla_uses_14_calendar_days_starting_from_pnbp_verification(): void
    {
        // Mulai 7 Des 2026, Bendahara baru verifikasi pada 21 Des 2026
        $this->travelTo(Carbon::create(2026, 12, 25, 10, 0, 0, 'Asia/Jakarta'));

        $pemohon = $this->createPemohonUser();
        $muda = User::factory()->jfkkMuda()->create();
        $madya = User::factory()->jfkkMadya()->create();

        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261207-KASISLA',
            'status' => 'proses_muda',
        ]);
        $permohonan->forceFill(['created_at' => Carbon::create(2026, 12, 7, 9, 0, 0, 'Asia/Jakarta')])->save();
        $this->createPewasiat($permohonan->id, 'Alm. Uji SLA Kalender');

        Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'VCH-KASISLA-001',
            'status_pembayaran' => 'lunas',
            'nominal' => 500000,
            'tanggal_bayar' => '2026-12-21',
            'verified_at' => Carbon::create(2026, 12, 21, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        // Dari 21 Des ke 25 Des = 5 hari kalender berjalan (sisa 9 hari kalender), batas = 03 Jan 2027
        $sla = WorkingDaySlaService::computeKasiSla($permohonan->fresh('voucher'));
        $this->assertSame(5, $sla['sla_hari_berjalan']);
        $this->assertSame(9, $sla['sla_hari_tersisa']);
        $this->assertSame('2027-01-03', $sla['deadline']->format('Y-m-d'));
        $this->assertFalse($sla['is_overdue']);

        // Kurator Muda & Madya menampilkan sisa 9 hari kalender dan batas 03 Jan 2027
        $this->actingAs($muda)
            ->get(route('muda.jadwal.show', $permohonan->id))
            ->assertOk()
            ->assertSee('9 hari kalender tersisa (Hari ke-5 dari 14)')
            ->assertSee('03 Jan 2027');

        $this->actingAs($madya)
            ->get(route('madya.dashboard'))
            ->assertOk()
            ->assertSee('9 hari kalender tersisa')
            ->assertSee('03 Jan 2027');
    }

    public function test_bendahara_can_send_payment_reminder_email_and_show_banner_for_pemohon(): void
    {
        Mail::fake();

        $bendahara = $this->createBendaharaUser();
        $pemohon = $this->createPemohonUser();

        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261201-REMIND',
            'status' => 'menunggu_verifikasi',
        ]);
        $this->createPewasiat($permohonan->id, 'Alm. Uji Reminder');

        $voucher = Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'AHU-001008002-11223344',
            'status_pembayaran' => 'belum_bayar',
        ]);

        $response = $this->actingAs($bendahara)
            ->post(route('bendahara.verifikasi.reminder', $permohonan->id));

        $response->assertRedirect(route('bendahara.verifikasi.index'));
        $response->assertSessionHas('success');

        Mail::assertSent(PnbpPaymentReminderMail::class, function (PnbpPaymentReminderMail $mail) use ($pemohon): bool {
            return $mail->hasTo($pemohon->email)
                && $mail->nominalTagihan === 500000
                && $mail->nomorLayanan === 'WST-20261201-REMIND';
        });

        $voucher->refresh();
        $this->assertSame(1, $voucher->reminder_count);
        $this->assertNotNull($voucher->reminder_sent_at);
        $this->assertSame(500000, $voucher->nominal);

        $bendaharaPage = $this->actingAs($bendahara)->get(route('bendahara.verifikasi.index'));
        $bendaharaPage->assertSee('Terkirim 1x');
        $bendaharaPage->assertDontSee('Reminder Lagi');

        $pemohonDashboard = $this->actingAs($pemohon)->get(route('dashboard'));
        $pemohonDashboard->assertOk();
        $pemohonDashboard->assertSee('Reminder Pembayaran PNBP dari Bendahara BHP');
        $pemohonDashboard->assertSee('WST-20261201-REMIND');
        $pemohonDashboard->assertSee('Rp 500.000');

        $pemohonHistory = $this->actingAs($pemohon)->get(route('permohonan.index'));
        $pemohonHistory->assertOk();
        $pemohonHistory->assertSee('Reminder Pembayaran PNBP dari Bendahara BHP');
    }

    public function test_bendahara_can_upload_unpaid_ahu_screenshot_and_send_reminder_without_advancing_to_kasi(): void
    {
        Storage::fake('local');
        Mail::fake();

        $bendahara = $this->createBendaharaUser();
        $pemohon = $this->createPemohonUser();
        $kasi = User::factory()->create([
            'role' => 'kasi',
            'email_verified_at' => now(),
        ]);

        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261202-UNPAID',
            'status' => 'menunggu_verifikasi',
        ]);
        $this->createPewasiat($permohonan->id, 'Alm. Belum Bayar');

        $voucher = Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'AHU-001008002-00001111',
            'status_pembayaran' => 'belum_bayar',
        ]);

        $unpaidScreenshot = UploadedFile::fake()->image('ss_ahu_belum_bayar.png');

        $response = $this->actingAs($bendahara)
            ->post(route('bendahara.verifikasi.tindak-lanjut', $permohonan->id), [
                'status_pembayaran' => 'belum_bayar',
                'file_voucher' => $unpaidScreenshot,
            ]);

        $response->assertRedirect(route('bendahara.verifikasi.index'));
        $response->assertSessionHas('success');

        $voucher->refresh();
        $this->assertSame('belum_bayar', $voucher->status_pembayaran);
        $this->assertSame(1, $voucher->reminder_count);
        $this->assertNotNull($voucher->file_voucher);
        Storage::disk('local')->assertExists($voucher->file_voucher);

        // Permohonan must NOT appear in KASI queue while still belum_bayar
        $this->actingAs($kasi)
            ->get(route('kasi.dashboard'))
            ->assertOk()
            ->assertDontSee('WST-20261202-UNPAID');

        // Once Bendahara switches to Sudah Bayar with NTPN + SS, it continues to KASI
        $paidScreenshot = UploadedFile::fake()->image('ss_ahu_sudah_bayar.png');

        $this->actingAs($bendahara)
            ->post(route('bendahara.verifikasi.tindak-lanjut', $permohonan->id), [
                'status_pembayaran' => 'sudah_bayar',
                'ntpn' => '261202B123456789',
                'file_voucher' => $paidScreenshot,
            ])
            ->assertRedirect(route('bendahara.verifikasi.index'))
            ->assertSessionHas('success');

        $voucher->refresh();
        $this->assertSame('lunas', $voucher->status_pembayaran);
        $this->assertSame('261202B123456789', $voucher->ntpn);
        Storage::disk('local')->assertExists($voucher->file_voucher);

        $this->actingAs($kasi)
            ->get(route('kasi.dashboard'))
            ->assertOk()
            ->assertSee('WST-20261202-UNPAID');

        $this->actingAs($bendahara)
            ->get(route('bendahara.verifikasi.index'))
            ->assertOk()
            ->assertSee('261202B123456789')
            ->assertDontSee('Perbarui');
    }

    public function test_bendahara_history_and_export_apply_filters_format_dates_and_neutralize_csv_formulas(): void
    {
        $bendahara = $this->createBendaharaUser();
        $pemohon = User::factory()->create([
            'name' => '=SUM(A1:A2) Pemohon',
            'role' => 'pemohon',
            'email_verified_at' => now(),
        ]);

        $inRange = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261215-EXPORT1',
            'status' => 'selesai',
        ]);
        $this->createPewasiat($inRange->id, 'Alm. Dalam Rentang');
        Voucher::create([
            'permohonan_id' => $inRange->id,
            'nomor_voucher' => 'VCH-EXP-001',
            'ntpn' => '261215B000000001',
            'nominal' => 500000,
            'tanggal_bayar' => '2026-12-15',
            'status_pembayaran' => 'lunas',
            'file_voucher' => 'vouchers/in-range.pdf',
        ]);

        $outOfRange = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261101-EXPORT2',
            'status' => 'selesai',
        ]);
        $this->createPewasiat($outOfRange->id, 'Alm. Luar Rentang');
        Voucher::create([
            'permohonan_id' => $outOfRange->id,
            'nomor_voucher' => 'VCH-EXP-002',
            'ntpn' => '261101B000000002',
            'nominal' => 500000,
            'tanggal_bayar' => '2026-11-01',
            'status_pembayaran' => 'lunas',
        ]);

        $missingDate = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261216-NODATE',
            'status' => 'selesai',
        ]);
        Voucher::create([
            'permohonan_id' => $missingDate->id,
            'nomor_voucher' => 'VCH-EXP-003',
            'ntpn' => '261216B000000003',
            'nominal' => 500000,
            'tanggal_bayar' => null,
            'status_pembayaran' => 'lunas',
        ]);

        $historyResponse = $this->actingAs($bendahara)->get(route('bendahara.history.index', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));

        $historyResponse->assertOk()
            ->assertSee('WST-20261215-EXPORT1')
            ->assertDontSee('WST-20261101-EXPORT2')
            ->assertDontSee('WST-20261216-NODATE')
            ->assertViewHas('stats', function (array $stats): bool {
                return ($stats['total_transaksi'] ?? 0) === 1
                    && ($stats['kelengkapan_bukti_persen'] ?? 0) === 100;
            });

        $exportResponse = $this->actingAs($bendahara)->get(route('bendahara.history.export', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));

        $exportResponse->assertOk();
        $csv = $exportResponse->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Nomor Voucher', $csv);
        $this->assertStringContainsString('WST-20261215-EXPORT1', $csv);
        $this->assertStringContainsString('VCH-EXP-001', $csv);
        $this->assertStringContainsString('2026-12-15', $csv);
        $this->assertStringNotContainsString('2026-12-15 00:00:00', $csv);
        $this->assertStringContainsString("'=SUM(A1:A2) Pemohon", $csv);
        $this->assertStringNotContainsString('WST-20261101-EXPORT2', $csv);
        $this->assertStringNotContainsString('WST-20261216-NODATE', $csv);
    }
}
