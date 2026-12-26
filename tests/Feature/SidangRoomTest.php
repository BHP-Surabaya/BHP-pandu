<?php

namespace Tests\Feature;

use App\Models\Permohonan;
use App\Models\Pewasiat;
use App\Models\SidangRecording;
use App\Models\SidangRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SidangRoomTest extends TestCase
{
    use RefreshDatabase;

    private function createPermohonan(User $pemohon, array $attributes = []): Permohonan
    {
        $permohonan = Permohonan::create(array_merge([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-20261225-SIDANG',
            'status' => 'proses_madya',
            'jadwal_pembukaan' => now()->addDay()->setTime(10, 0),
        ], $attributes));

        Pewasiat::create([
            'permohonan_id' => $permohonan->id,
            'nama_lengkap' => 'Alm. Drs. Bambang Mahendra',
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

    public function test_authorized_staff_and_owner_pemohon_can_open_room_while_other_pemohon_is_forbidden(): void
    {
        $madya = User::factory()->jfkkMadya()->create();
        $pemohonA = User::factory()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $pemohonB = User::factory()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $permohonan = $this->createPermohonan($pemohonA);

        // Kurator Madya (Host) dapat membuka ruang sidang & melihat kontrol rekam serta link tamu
        $madyaResponse = $this->actingAs($madya)->get(route('sidang.room', $permohonan->id));
        $madyaResponse->assertOk();
        $madyaResponse->assertSee('Ruang Sidang Virtual');
        $madyaResponse->assertSee('ctrl-toggle-record', false);
        $madyaResponse->assertSee('Link Undangan Tamu');

        $room = SidangRoom::where('permohonan_id', $permohonan->id)->first();
        $this->assertNotNull($room);

        // Pemohon pemilik dapat bergabung tanpa melihat tombol rekam Host atau link tamu
        $ownerResponse = $this->actingAs($pemohonA)->get(route('sidang.room', $permohonan->id));
        $ownerResponse->assertOk();
        $ownerResponse->assertSee('Ruang Sidang Virtual');
        $ownerResponse->assertDontSee('ctrl-toggle-record', false);
        $ownerResponse->assertDontSee('btn-regen-guest-link', false);

        // Pemohon lain ditolak (403)
        $this->actingAs($pemohonB)
            ->get(route('sidang.room', $permohonan->id))
            ->assertForbidden();
    }

    public function test_guest_can_enter_via_token_link_join_and_exchange_webrtc_signals_and_chat(): void
    {
        $madya = User::factory()->jfkkMadya()->create();
        $pemohon = User::factory()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $permohonan = $this->createPermohonan($pemohon);
        $room = SidangRoom::firstOrCreateForPermohonan($permohonan, $madya);

        // 1. Tamu membuka link undangan tanpa login -> muncul form nama & peran
        $this->get(route('sidang.guest.show', $room->guest_token))
            ->assertOk()
            ->assertSee('Ruang Sidang Virtual PanduBHP')
            ->assertSee('Peran Kehadiran di Sidang');

        // 2. Tamu mengirim nama & peran -> sesi tamu terotorisasi dan langsung masuk halaman ruang sidang
        $this->post(route('sidang.guest.enter', $room->guest_token), [
            'display_name' => 'Ratna Puspitasari',
            'guest_role' => 'Ahli Waris',
        ])->assertRedirect(route('sidang.guest.show', $room->guest_token));

        $this->get(route('sidang.guest.show', $room->guest_token))
            ->assertOk()
            ->assertSee('Siap Bergabung, Ratna Puspitasari?')
            ->assertSee('Tamu · Ahli Waris');

        // 3. Tamu join ke signaling WebRTC
        $guestJoin = $this->postJson(route('sidang.api.join', $room->id), [
            'audio_enabled' => true,
            'video_enabled' => true,
        ]);
        $guestJoin->assertOk()->assertJson(['ok' => true]);
        $guestPeerId = $guestJoin->json('peer_id');
        $this->assertNotEmpty($guestPeerId);

        // 4. Host (Kurator Madya) join dan mengirim WebRTC offer + chat ke ruang sidang
        $hostJoin = $this->actingAs($madya)->postJson(route('sidang.api.join', $room->id), [
            'audio_enabled' => true,
            'video_enabled' => true,
        ]);
        $hostJoin->assertOk()->assertJson(['ok' => true]);
        $hostPeerId = $hostJoin->json('peer_id');

        $this->actingAs($madya)->postJson(route('sidang.api.signal', $room->id), [
            'from_peer_id' => $hostPeerId,
            'to_peer_id' => $guestPeerId,
            'type' => 'offer',
            'payload' => ['type' => 'offer', 'sdp' => 'v=0 fake-sdp-offer'],
        ])->assertOk();

        $this->actingAs($madya)->postJson(route('sidang.api.signal', $room->id), [
            'from_peer_id' => $hostPeerId,
            'type' => 'chat',
            'payload' => ['message' => 'Sidang pembukaan wasiat segera dimulai.'],
        ])->assertOk();

        // 5. Tamu polling menerima offer WebRTC dan chat dari Host
        $this->app['auth']->forgetGuards();
        $guestPoll = $this->postJson(route('sidang.api.poll', $room->id), [
            'peer_id' => $guestPeerId,
            'after_id' => 0,
        ]);
        $guestPoll->assertOk()->assertJson(['ok' => true]);
        $types = collect($guestPoll->json('signals'))->pluck('type')->all();
        $this->assertContains('offer', $types);
        $this->assertContains('chat', $types);

        // 6. Host reset token link tamu -> token lama otomatis tidak valid (404)
        $oldToken = $room->guest_token;
        $regen = $this->actingAs($madya)->postJson(route('sidang.api.guest-link', $room->id), [
            'action' => 'regenerate',
        ]);
        $regen->assertOk()->assertJson(['ok' => true, 'guest_access_enabled' => true]);
        $this->assertNotSame($oldToken, $room->fresh()->guest_token);

        $this->get(route('sidang.guest.show', $oldToken))->assertNotFound();
    }

    public function test_host_can_record_chunked_video_and_save_directly_to_server_visible_on_madya_upload_page(): void
    {
        Storage::fake('local');

        $madya = User::factory()->jfkkMadya()->create();
        $pemohon = User::factory()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $permohonan = $this->createPermohonan($pemohon);
        $room = SidangRoom::firstOrCreateForPermohonan($permohonan, $madya);

        // 1. Host mulai rekam
        $startResp = $this->actingAs($madya)->postJson(route('sidang.recordings.start', $room->id), [
            'mime_type' => 'video/webm;codecs=vp8,opus',
        ]);
        $startResp->assertOk()->assertJson(['ok' => true]);

        $recordingId = (int) $startResp->json('recording_id');
        $uploadToken = (string) $startResp->json('upload_token');

        // 2. Kirim 2 chunk video secara bertahap (chunked upload cPanel-safe)
        $chunk1Content = str_repeat('WEBM-CHUNK-ONE-', 100);
        $chunk2Content = str_repeat('WEBM-CHUNK-TWO-', 120);

        $this->actingAs($madya)->post(route('sidang.recordings.chunk', [$room->id, $recordingId]), [
            'upload_token' => $uploadToken,
            'duration_seconds' => 10,
            'chunk' => UploadedFile::fake()->createWithContent('chunk1.webm', $chunk1Content),
        ])->assertOk()->assertJson(['ok' => true, 'chunks_received' => 1]);

        $this->actingAs($madya)->post(route('sidang.recordings.chunk', [$room->id, $recordingId]), [
            'upload_token' => $uploadToken,
            'duration_seconds' => 24,
            'chunk' => UploadedFile::fake()->createWithContent('chunk2.webm', $chunk2Content),
        ])->assertOk()->assertJson(['ok' => true, 'chunks_received' => 2]);

        // 3. Selesaikan & simpan permanen rekaman
        $finishResp = $this->actingAs($madya)->postJson(route('sidang.recordings.finish', [$room->id, $recordingId]), [
            'upload_token' => $uploadToken,
            'duration_seconds' => 24,
        ]);
        $finishResp->assertOk()->assertJson(['ok' => true]);

        $recording = SidangRecording::findOrFail($recordingId);
        $this->assertSame('ready', $recording->status);
        $this->assertSame(24, $recording->duration_seconds);
        $this->assertSame(strlen($chunk1Content) + strlen($chunk2Content), $recording->file_size_bytes);
        Storage::disk('local')->assertExists($recording->file_path);
        $this->assertSame($chunk1Content.$chunk2Content, Storage::disk('local')->get($recording->file_path));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'simpan_rekaman_sidang',
            'permohonan_id' => $permohonan->id,
        ]);

        // 4. Tampil langsung di halaman Upload & Arsip Kurator Madya dengan player putar ulang
        $uploadPage = $this->actingAs($madya)->get(route('madya.layanan.upload.page', $permohonan->id));
        $uploadPage->assertOk();
        $uploadPage->assertSee('Rekaman Video Sidang Virtual');
        $uploadPage->assertSee($recording->title);
        $uploadPage->assertSee('00:24');
        $uploadPage->assertSee('<video controls', false);
        $uploadPage->assertSee(route('secure.sidang-recording.stream', $recording->id));

        // 5. Kurator Madya dapat memutar & mengunduh rekaman secara aman
        $this->actingAs($madya)
            ->get(route('secure.sidang-recording.stream', $recording->id))
            ->assertOk();

        $this->actingAs($madya)
            ->get(route('secure.sidang-recording.download', $recording->id))
            ->assertOk();
    }

    public function test_pemohon_cannot_record_or_watch_archived_video_and_document_lock_protects_recordings(): void
    {
        Storage::fake('local');

        $madya = User::factory()->jfkkMadya()->create();
        $pemohon = User::factory()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $permohonan = $this->createPermohonan($pemohon);
        $room = SidangRoom::firstOrCreateForPermohonan($permohonan, $madya);

        $filePath = "rekaman_sidang/permohonan_{$permohonan->id}/arsip_test.webm";
        Storage::disk('local')->put($filePath, 'FAKE-WEBM-VIDEO-CONTENT');

        $recording = SidangRecording::create([
            'sidang_room_id' => $room->id,
            'permohonan_id' => $permohonan->id,
            'recorded_by_user_id' => $madya->id,
            'upload_token' => 'test-upload-token-123456',
            'title' => 'Rekaman Arsip Sidang',
            'file_path' => $filePath,
            'mime_type' => 'video/webm',
            'file_size_bytes' => 23,
            'duration_seconds' => 65,
            'chunks_received' => 1,
            'status' => 'ready',
            'started_at' => now()->subMinutes(2),
            'ended_at' => now()->subMinute(),
        ]);

        // Pemohon dilarang merekam, memutar, mengunduh, mengakhiri sidang, atau mengelola link tamu
        $this->actingAs($pemohon)->postJson(route('sidang.recordings.start', $room->id))->assertForbidden();
        $this->actingAs($pemohon)->get(route('secure.sidang-recording.stream', $recording->id))->assertForbidden();
        $this->actingAs($pemohon)->get(route('secure.sidang-recording.download', $recording->id))->assertForbidden();
        $this->actingAs($pemohon)->postJson(route('sidang.api.end', $room->id))->assertForbidden();
        $this->actingAs($pemohon)->postJson(route('sidang.api.guest-link', $room->id), ['action' => 'toggle'])->assertForbidden();

        // Saat dokumen dikunci -> Host tidak bisa mulai rekaman baru & Madya tidak bisa menghapus rekaman
        $permohonan->update(['dokumen_terkunci' => true]);

        $this->actingAs($madya)
            ->postJson(route('sidang.recordings.start', $room->id))
            ->assertForbidden();

        $this->actingAs($madya)
            ->delete(route('madya.sidang-recording.delete', $recording->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sidang_recordings', ['id' => $recording->id]);
        Storage::disk('local')->assertExists($filePath);

        // Setelah kunci dibuka -> Madya dapat menghapus rekaman dan file fisiknya ikut terhapus
        $permohonan->update(['dokumen_terkunci' => false]);

        $this->actingAs($madya)
            ->delete(route('madya.sidang-recording.delete', $recording->id))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sidang_recordings', ['id' => $recording->id]);
        Storage::disk('local')->assertMissing($filePath);
    }

    public function test_host_can_end_and_reopen_room_and_dashboards_show_ruang_sidang_entry_buttons(): void
    {
        $madya = User::factory()->jfkkMadya()->create();
        $muda = User::factory()->jfkkMuda()->create();
        $pemohon = User::factory()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $permohonan = $this->createPermohonan($pemohon);
        $room = SidangRoom::firstOrCreateForPermohonan($permohonan, $madya);

        // Tombol Ruang Sidang tampil di Dashboard Madya, Detail Jadwal Muda, dan Histori Pemohon
        $this->actingAs($madya)->get(route('madya.dashboard'))->assertOk()->assertSee('Ruang Sidang');
        $this->actingAs($muda)->get(route('muda.jadwal.show', $permohonan->id))->assertOk()->assertSee('Ruang Sidang Virtual');
        $this->actingAs($pemohon)->get(route('permohonan.index'))->assertOk()->assertSee('Masuk Ruang Sidang');
        $this->actingAs($pemohon)->get(route('dashboard'))->assertOk()->assertSee('Ruang Sidang Virtual Tersedia');

        // Host mengakhiri ruang sidang -> status menjadi selesai & link tamu menampilkan pesan berakhir
        $this->actingAs($madya)
            ->postJson(route('sidang.api.end', $room->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'selesai']);

        $this->assertSame('selesai', $room->fresh()->status);

        $this->app['auth']->forgetGuards();
        $this->get(route('sidang.guest.show', $room->guest_token))
            ->assertOk()
            ->assertSee('Sidang virtual untuk layanan ini telah berakhir.');

        // Host dapat membuka kembali ruang sidang selama berkas belum dikunci
        $this->actingAs($madya)
            ->postJson(route('sidang.api.reopen', $room->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'menunggu']);

        $this->assertSame('menunggu', $room->fresh()->status);
    }
}
