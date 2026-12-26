<?php

namespace Tests\Feature;

use App\Models\Permohonan;
use App\Models\Pewasiat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemohonJadwalTest extends TestCase
{
    use RefreshDatabase;

    private function createNotarisPemohon(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Notaris Suryadi, S.H., M.Kn.',
            'role' => 'pemohon',
            'jenis_akun' => 'notaris',
            'status_akun' => 'notaris',
            'status_verifikasi' => 'disetujui',
            'phone' => '081234567890',
            'email_verified_at' => now(),
        ], $attributes));
    }

    private function createPermohonan(User $pemohon, array $attributes = []): Permohonan
    {
        $permohonan = Permohonan::create(array_merge([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261225-'.strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            'status' => 'disetujui_pertama',
        ], $attributes));

        Pewasiat::create([
            'permohonan_id' => $permohonan->id,
            'nama_lengkap' => 'Drs. Bambang Mahendra',
            'nik' => '3578011708520001',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1952-08-17',
            'tempat_tinggal_terakhir' => 'Kota Surabaya',
            'tempat_kematian' => 'Surabaya',
            'tanggal_kematian' => '2025-01-12',
            'nomor_akta_kematian' => '3578-KM-2025-00891',
            'tanggal_akta_kematian' => '2025-01-15',
            'pejabat_pembuat_akta_kematian' => 'Disdukcapil Surabaya',
            'nomor_surat_dpw' => 'AHU.2.AH.04.01-14022025/DPW',
            'tanggal_surat_dpw' => '2025-02-14',
            'status_pencatatan' => 'Terdaftar',
            'nomor_akta_penyimpanan' => 'WST-12/NOT-SBY/2019',
            'tanggal_akta_penyimpanan' => '2019-11-05',
            'nama_notaris' => $pemohon->name,
            'kedudukan_notaris' => 'Surabaya',
            'status_kawin' => 'kawin',
        ]);

        return $permohonan;
    }

    public function test_muda_approval_sets_verified_timestamp_without_fabricating_schedule(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 28, 9, 0, 0, 'Asia/Jakarta'));

        $muda = User::factory()->jfkkMuda()->create();
        $madya = User::factory()->jfkkMadya()->create();
        $pemohon = $this->createNotarisPemohon();
        $permohonan = $this->createPermohonan($pemohon, ['status' => 'disetujui_pertama']);

        $this->actingAs($muda)
            ->post(route('muda.tindak-lanjut', ['id' => $permohonan->id]), [
                'status' => 'disetujui',
                'catatan' => 'Berkas telah diverifikasi Kurator Muda.',
            ])
            ->assertRedirect(route('muda.dashboard'));

        $permohonan->refresh();
        $this->assertSame('proses_muda', $permohonan->status);
        $this->assertNull($permohonan->jadwal_pembukaan);
        $this->assertNotEmpty($permohonan->data_penjadwalan['muda_verified_at'] ?? null);

        // Halaman detail penjadwalan Muda tidak boleh menampilkan jadwal palsu (+3 hari)
        // Verifikasi Senin 28 Des -> pemohon bisa pilih mulai H+1 (Selasa 29 Des)
        $mudaShow = $this->actingAs($muda)->get(route('muda.jadwal.show', $permohonan->id));
        $mudaShow->assertOk();
        $mudaShow->assertSee('Belum dipilih pemohon');
        $mudaShow->assertSee('Menunggu Pemohon Memilih Jadwal di Kalender');
        $mudaShow->assertSee('Selasa, 29 Desember 2026');
        $mudaShow->assertDontSee('31 December 2026');
        $mudaShow->assertDontSee('Kamis, 31 Desember 2026');

        // Dashboard Muda & Madya sama-sama menampilkan status menunggu pemohon
        $this->actingAs($muda)
            ->get(route('muda.dashboard'))
            ->assertOk()
            ->assertSee('Belum dipilih pemohon')
            ->assertSee('Menunggu jadwal pemohon');

        $this->actingAs($madya)
            ->get(route('madya.dashboard'))
            ->assertOk()
            ->assertSee('Belum dipilih pemohon')
            ->assertSee('Menunggu Pemohon');
    }

    public function test_pemohon_cannot_open_or_submit_schedule_before_muda_approval(): void
    {
        $pemohon = $this->createNotarisPemohon();
        $permohonan = $this->createPermohonan($pemohon, ['status' => 'disetujui_pertama']);

        $this->actingAs($pemohon)
            ->get(route('permohonan.jadwal', $permohonan->id))
            ->assertRedirect(route('permohonan.index'))
            ->assertSessionHas('error');

        $this->actingAs($pemohon)
            ->post(route('permohonan.jadwal.store', $permohonan->id), [
                'tanggal_jadwal' => now()->addDays(5)->format('Y-m-d'),
                'waktu_jadwal' => '10:00',
            ])
            ->assertRedirect(route('permohonan.index'))
            ->assertSessionHas('error');

        $this->assertNull($permohonan->fresh()->jadwal_pembukaan);
    }

    public function test_pemohon_calendar_allows_tomorrow_including_weekends_and_blocks_same_day_or_booked_dates(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 25, 9, 0, 0, 'Asia/Jakarta')); // Jumat 25 Des

        $pemohonA = $this->createNotarisPemohon(['name' => 'Notaris Alpha']);
        $pemohonB = $this->createNotarisPemohon([
            'name' => 'Notaris Rahasia Beta',
            'email' => 'rahasia.beta@example.test',
            'phone' => '089999988888',
        ]);

        $permohonanA = $this->createPermohonan($pemohonA, [
            'status' => 'proses_muda',
            'data_penjadwalan' => [
                'muda_verified_at' => Carbon::create(2026, 12, 25, 9, 0, 0, 'Asia/Jakarta')->toIso8601String(),
            ],
        ]);

        // Tanggal 27 Des 2026 (Minggu) sudah terbook oleh Pemohon B
        $this->createPermohonan($pemohonB, [
            'status' => 'proses_muda',
            'jadwal_pembukaan' => Carbon::create(2026, 12, 27, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        $calendarResponse = $this->actingAs($pemohonA)->get(route('permohonan.jadwal', $permohonanA->id));
        $calendarResponse->assertOk();
        $calendarResponse->assertSee('Kalender Jadwal Pembukaan Wasiat');
        $calendarResponse->assertSee('2026-12-27');
        $calendarResponse->assertSee('Sabtu, 26 Desember 2026');
        // Tidak membocorkan PII pemohon lain
        $calendarResponse->assertDontSee('Notaris Rahasia Beta');
        $calendarResponse->assertDontSee('rahasia.beta@example.test');
        $calendarResponse->assertDontSee('089999988888');

        // 1. Hari verifikasi yang sama (Jumat 25 Des) -> ditolak
        $this->from(route('permohonan.jadwal', $permohonanA->id))
            ->actingAs($pemohonA)
            ->post(route('permohonan.jadwal.store', $permohonanA->id), [
                'tanggal_jadwal' => '2026-12-25',
                'waktu_jadwal' => '10:00',
            ])
            ->assertRedirect(route('permohonan.jadwal', $permohonanA->id))
            ->assertSessionHasErrors('tanggal_jadwal');

        // 2. Tanggal yang sudah dibooking pemohon lain (Minggu 27 Des) -> ditolak
        $this->from(route('permohonan.jadwal', $permohonanA->id))
            ->actingAs($pemohonA)
            ->post(route('permohonan.jadwal.store', $permohonanA->id), [
                'tanggal_jadwal' => '2026-12-27',
                'waktu_jadwal' => '11:00',
            ])
            ->assertRedirect(route('permohonan.jadwal', $permohonanA->id))
            ->assertSessionHasErrors('tanggal_jadwal');

        // 3. Besok H+1 termasuk Sabtu (Sabtu 26 Des) -> berhasil
        $this->actingAs($pemohonA)
            ->post(route('permohonan.jadwal.store', $permohonanA->id), [
                'tanggal_jadwal' => '2026-12-26',
                'waktu_jadwal' => '11:00',
            ])
            ->assertRedirect(route('permohonan.index'))
            ->assertSessionHas('status');

        $permohonanA->refresh();
        $this->assertNotNull($permohonanA->jadwal_pembukaan);
        $this->assertSame('2026-12-26 11:00', $permohonanA->jadwal_pembukaan->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'));
    }

    public function test_pemohon_chosen_schedule_appears_in_pemohon_muda_and_madya_dashboards(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 25, 10, 0, 0, 'Asia/Jakarta'));

        $muda = User::factory()->jfkkMuda()->create();
        $madya = User::factory()->jfkkMadya()->create();
        $pemohon = $this->createNotarisPemohon();
        $permohonan = $this->createPermohonan($pemohon, ['status' => 'disetujui_pertama']);

        // Kurator Muda verifikasi pada Jumat 25 Des -> pemohon bisa memilih besoknya (Sabtu 26 Des)
        $this->actingAs($muda)->post(route('muda.tindak-lanjut', ['id' => $permohonan->id]), [
            'status' => 'disetujui',
        ]);

        // Pemohon memilih Sabtu 26 Desember 2026 pukul 13:30 WIB
        $this->actingAs($pemohon)
            ->post(route('permohonan.jadwal.store', $permohonan->id), [
                'tanggal_jadwal' => '2026-12-26',
                'waktu_jadwal' => '13:30',
            ])
            ->assertRedirect(route('permohonan.index'))
            ->assertSessionHas('status');

        // 1. Tampil di Histori Permohonan Pemohon
        $this->actingAs($pemohon)
            ->get(route('permohonan.index'))
            ->assertOk()
            ->assertSee('Jadwal Diajukan')
            ->assertSee('26 Des 2026')
            ->assertSee('13.30 WIB')
            ->assertSee('Ubah Jadwal');

        // 2. Tampil di Dashboard & Detail Penjadwalan Kurator Muda
        $this->actingAs($muda)
            ->get(route('muda.dashboard'))
            ->assertOk()
            ->assertSee('Sabtu, 26 Desember 2026')
            ->assertSee('13.30 WIB')
            ->assertSee('Dipilih Pemohon');

        $this->actingAs($muda)
            ->get(route('muda.jadwal.show', $permohonan->id))
            ->assertOk()
            ->assertSee('Sabtu, 26 Desember 2026, 13.30 WIB')
            ->assertSee('Dipilih oleh pemohon via kalender');

        // 3. Tampil di Dashboard Penjadwalan Kurator Madya
        $this->actingAs($madya)
            ->get(route('madya.dashboard'))
            ->assertOk()
            ->assertSee($permohonan->nomor_permohonan)
            ->assertSee('Sabtu, 26 Desember 2026')
            ->assertSee('13.30 WIB')
            ->assertSee('Dipilih Pemohon');
    }

    public function test_other_pemohon_is_forbidden_and_schedule_locks_after_muda_decision(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 28, 9, 0, 0, 'Asia/Jakarta'));

        $pemohonA = $this->createNotarisPemohon(['name' => 'Pemohon Pemilik']);
        $pemohonB = $this->createNotarisPemohon(['name' => 'Pemohon Lain']);

        $permohonan = $this->createPermohonan($pemohonA, [
            'status' => 'proses_muda',
            'jadwal_pembukaan' => Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'),
            'data_penjadwalan' => [
                'muda_verified_at' => Carbon::create(2026, 12, 28, 9, 0, 0, 'Asia/Jakarta')->toIso8601String(),
            ],
        ]);

        // Pemohon lain dilarang melihat atau mengubah jadwal
        $this->actingAs($pemohonB)
            ->get(route('permohonan.jadwal', $permohonan->id))
            ->assertForbidden();

        $this->actingAs($pemohonB)
            ->post(route('permohonan.jadwal.store', $permohonan->id), [
                'tanggal_jadwal' => '2026-12-31',
                'waktu_jadwal' => '10:00',
            ])
            ->assertForbidden();

        // Setelah Kepala BHP/Kurator Muda menyimpan keputusan persetujuan jadwal -> terkunci untuk pemohon
        $penjadwalan = $permohonan->data_penjadwalan;
        $penjadwalan['keputusan_jadwal'] = 'disetujui';
        $permohonan->update(['data_penjadwalan' => $penjadwalan]);

        $this->actingAs($pemohonA)
            ->get(route('permohonan.jadwal', $permohonan->id))
            ->assertOk()
            ->assertSee('Jadwal Sudah Ditetapkan');

        $this->actingAs($pemohonA)
            ->post(route('permohonan.jadwal.store', $permohonan->id), [
                'tanggal_jadwal' => '2026-12-31',
                'waktu_jadwal' => '14:30',
            ])
            ->assertRedirect(route('permohonan.index'))
            ->assertSessionHas('error');
    }
}
