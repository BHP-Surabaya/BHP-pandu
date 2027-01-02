<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\Permohonan;
use App\Models\SidangRecording;
use App\Models\SidangRoom;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\ActivityWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrossRoleSecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create one user for each of the 9 application roles.
     *
     * @return array<string, User>
     */
    private function createAllNineRoleUsers(): array
    {
        return [
            'pemohon' => User::factory()->notaris()->create([
                'name' => 'Notaris Pemohon',
                'email' => 'pemohon.matrix@pandubhp.test',
                'role' => 'pemohon',
                'email_verified_at' => now(),
            ]),
            'master_admin' => User::factory()->create([
                'name' => 'Master Admin',
                'email' => 'admin.matrix@pandubhp.test',
                'role' => 'master_admin',
                'pekerjaan' => 'Master Admin',
                'status_akun' => 'master_admin',
                'status_verifikasi' => 'terverifikasi',
                'email_verified_at' => now(),
            ]),
            'petugas' => User::factory()->jfkkPertama()->create([
                'email' => 'pertama.matrix@pandubhp.test',
                'email_verified_at' => now(),
            ]),
            'kurator_muda' => User::factory()->jfkkMuda()->create([
                'email' => 'muda.matrix@pandubhp.test',
                'email_verified_at' => now(),
            ]),
            'kurator_madya' => User::factory()->jfkkMadya()->create([
                'email' => 'madya.matrix@pandubhp.test',
                'email_verified_at' => now(),
            ]),
            'kasi' => User::factory()->kasi()->create([
                'email' => 'kasi.matrix@pandubhp.test',
                'email_verified_at' => now(),
            ]),
            'kasubbag' => User::factory()->create([
                'name' => 'Kasubbag Umum',
                'email' => 'kasubbag.matrix@pandubhp.test',
                'role' => 'kasubbag',
                'pekerjaan' => 'Kepala Subbagian Umum',
                'status_akun' => 'kasubbag',
                'status_verifikasi' => 'terverifikasi',
                'email_verified_at' => now(),
            ]),
            'kepala_bhp' => User::factory()->kepalaBhp()->create([
                'email' => 'kepala.matrix@pandubhp.test',
                'email_verified_at' => now(),
            ]),
            'bendahara' => User::factory()->create([
                'name' => 'Bendahara Penerimaan',
                'email' => 'bendahara.matrix@pandubhp.test',
                'role' => 'bendahara',
                'pekerjaan' => 'Bendahara Penerimaan',
                'status_akun' => 'bendahara',
                'status_verifikasi' => 'terverifikasi',
                'email_verified_at' => now(),
            ]),
        ];
    }

    public function test_all_nine_roles_are_strictly_isolated_across_all_eight_role_prefixes(): void
    {
        $users = $this->createAllNineRoleUsers();
        $targetPemohon = User::factory()->notaris()->create(['role' => 'pemohon']);
        $permohonan = Permohonan::create([
            'user_id' => $targetPemohon->id,
            'nomor_permohonan' => 'WST-MATRIX-001',
            'status' => 'proses_madya',
        ]);
        $auditLog = AuditLog::create([
            'user_id' => $targetPemohon->id,
            'action' => 'activity.action',
            'description' => 'Percobaan akses ditolak.',
            'details' => ['status' => 403, 'suspicious' => true],
        ]);

        /** @var array<string, array{owner: string, primary_get: string, routes: list<array{0: string, 1: string}>}> $prefixMatrix */
        $prefixMatrix = [
            '/admin' => [
                'owner' => 'master_admin',
                'primary_get' => route('admin.verifikasi.index'),
                'routes' => [
                    ['GET', route('admin.verifikasi.index')],
                    ['GET', route('admin.verifikasi.show', $targetPemohon)],
                    ['POST', route('admin.verifikasi.approve', $targetPemohon)],
                    ['POST', route('admin.verifikasi.reject', $targetPemohon)],
                    ['POST', route('admin.verifikasi.update-status', $targetPemohon)],
                    ['POST', route('admin.verifikasi.reset-mfa', $targetPemohon)],
                    ['DELETE', route('admin.verifikasi.destroy', $targetPemohon)],
                ],
            ],
            '/petugas' => [
                'owner' => 'petugas',
                'primary_get' => route('petugas.dashboard'),
                'routes' => [
                    ['GET', route('petugas.dashboard')],
                    ['GET', route('petugas.history')],
                    ['GET', route('petugas.verifikasi.show', $permohonan->id)],
                    ['POST', route('petugas.tindak-lanjut', $permohonan->id)],
                    ['GET', route('petugas.gateway.index')],
                    ['GET', route('petugas.gateway.riwayat')],
                    ['GET', route('petugas.gateway.download', 1)],
                    ['POST', route('petugas.gateway.upload-kirim', 1)],
                ],
            ],
            '/muda' => [
                'owner' => 'kurator_muda',
                'primary_get' => route('muda.dashboard'),
                'routes' => [
                    ['GET', route('muda.dashboard')],
                    ['GET', route('muda.history')],
                    ['GET', route('muda.verifikasi.show', $permohonan->id)],
                    ['POST', route('muda.tindak-lanjut', $permohonan->id)],
                    ['GET', route('muda.jadwal.show', $permohonan->id)],
                    ['POST', route('muda.jadwal.keputusan', $permohonan->id)],
                    ['GET', route('muda.daftar-hadir.show', $permohonan->id)],
                ],
            ],
            '/madya' => [
                'owner' => 'kurator_madya',
                'primary_get' => route('madya.dashboard'),
                'routes' => [
                    ['GET', route('madya.dashboard')],
                    ['GET', route('madya.history')],
                    ['GET', route('madya.verifikasi.show', $permohonan->id)],
                    ['GET', route('madya.layanan.buat-ba.page', $permohonan->id)],
                    ['POST', route('madya.layanan.kode-persetujuan', $permohonan->id)],
                    ['GET', route('madya.layanan.upload.page', $permohonan->id)],
                    ['POST', route('madya.layanan.toggle-kunci', $permohonan->id)],
                    ['POST', route('madya.layanan.arsipkan', $permohonan->id)],
                ],
            ],
            '/kasi' => [
                'owner' => 'kasi',
                'primary_get' => route('kasi.dashboard'),
                'routes' => [
                    ['GET', route('kasi.dashboard')],
                    ['GET', route('kasi.history')],
                    ['POST', route('kasi.disposisi', $permohonan->id)],
                    ['POST', route('kasi.tindak-lanjut', $permohonan->id)],
                ],
            ],
            '/kasubbag' => [
                'owner' => 'kasubbag',
                'primary_get' => route('kasubbag.monitoring.index'),
                'routes' => [
                    ['GET', route('kasubbag.monitoring.index')],
                    ['POST', route('kasubbag.monitoring.alert', $auditLog)],
                ],
            ],
            '/kepala' => [
                'owner' => 'kepala_bhp',
                'primary_get' => route('kepala.dashboard'),
                'routes' => [
                    ['GET', route('kepala.dashboard')],
                    ['GET', route('kepala.tindak-lanjut')],
                    ['GET', route('kepala.history')],
                    ['POST', route('kepala.tindak-lanjut.store', $permohonan->id)],
                    ['POST', route('kepala.tindak-lanjut.setujui', $permohonan->id)],
                ],
            ],
            '/bendahara' => [
                'owner' => 'bendahara',
                'primary_get' => route('bendahara.verifikasi.index'),
                'routes' => [
                    ['GET', route('bendahara.verifikasi.index')],
                    ['GET', route('bendahara.history.index')],
                    ['GET', route('bendahara.history.export')],
                    ['POST', route('bendahara.verifikasi.tindak-lanjut', $permohonan->id)],
                    ['POST', route('bendahara.verifikasi.reminder', $permohonan->id)],
                ],
            ],
        ];

        foreach ($prefixMatrix as $prefix => $config) {
            // Owner role can access its primary dashboard
            $this->actingAs($users[$config['owner']])
                ->get($config['primary_get'])
                ->assertOk();

            // Every other role MUST receive 403 Forbidden on every route under this prefix
            foreach ($users as $roleKey => $actor) {
                if ($roleKey === $config['owner']) {
                    continue;
                }

                foreach ($config['routes'] as [$method, $url]) {
                    $response = $this->actingAs($actor)->call($method, $url);
                    $this->assertSame(
                        403,
                        $response->getStatusCode(),
                        "Role [{$roleKey}] was NOT blocked with 403 on {$method} {$url} (prefix {$prefix}); got {$response->getStatusCode()}."
                    );
                }
            }
        }
    }

    public function test_legacy_petugas_with_muda_or_madya_pekerjaan_cannot_access_petugas_routes(): void
    {
        $legacyMuda = User::factory()->create([
            'role' => 'petugas',
            'pekerjaan' => 'Kurator Keperdataan Muda',
            'email_verified_at' => now(),
        ]);
        $legacyMadya = User::factory()->create([
            'role' => 'petugas',
            'pekerjaan' => 'Kurator Keperdataan Madya',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($legacyMuda)->get(route('petugas.dashboard'))->assertForbidden();
        $this->actingAs($legacyMuda)->get(route('madya.dashboard'))->assertForbidden();
        $this->actingAs($legacyMuda)->get(route('muda.dashboard'))->assertOk();

        $this->actingAs($legacyMadya)->get(route('petugas.dashboard'))->assertForbidden();
        $this->actingAs($legacyMadya)->get(route('muda.dashboard'))->assertForbidden();
        $this->actingAs($legacyMadya)->get(route('madya.dashboard'))->assertOk();
    }

    public function test_internal_staff_cannot_escalate_role_by_editing_pekerjaan_in_profile(): void
    {
        $pertama = User::factory()->jfkkPertama()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($pertama)
            ->patch(route('profile.update'), [
                'name' => $pertama->name,
                'email' => $pertama->email,
                'pekerjaan' => 'Kurator Keperdataan Madya Muda',
            ])
            ->assertRedirect(route('profile.edit'));

        $pertama->refresh();
        $this->assertSame('Kurator Keperdataan Pertama', $pertama->pekerjaan);
        $this->assertTrue($pertama->isKuratorPertama());
        $this->assertFalse($pertama->isKuratorMuda());
        $this->assertFalse($pertama->isKuratorMadya());

        $this->actingAs($pertama)->get(route('muda.dashboard'))->assertForbidden();
        $this->actingAs($pertama)->get(route('madya.dashboard'))->assertForbidden();
    }

    public function test_secure_endpoints_reject_unauthorized_users_with_403_across_all_private_document_types(): void
    {
        Storage::fake('local');

        $users = $this->createAllNineRoleUsers();
        $owner = $users['pemohon'];
        $otherPemohon = User::factory()->notaris()->create(['role' => 'pemohon', 'email_verified_at' => now()]);

        $skNotarisPath = UploadedFile::fake()->create('sk.pdf', 50, 'application/pdf')->store('sk_notaris', 'local');
        $skPpatPath = UploadedFile::fake()->create('ppat.pdf', 50, 'application/pdf')->store('sk_ppat', 'local');
        $baSumpahPath = UploadedFile::fake()->create('bas.pdf', 50, 'application/pdf')->store('berita_acara_sumpah', 'local');
        $idCardPath = UploadedFile::fake()->create('id.pdf', 50, 'application/pdf')->store('id_card_pengacara', 'local');

        $owner->update([
            'sk_notaris' => $skNotarisPath,
            'sk_ppat' => $skPpatPath,
            'berita_acara_sumpah' => $baSumpahPath,
            'id_card_pengacara' => $idCardPath,
        ]);

        $permohonan = Permohonan::create([
            'user_id' => $owner->id,
            'nomor_permohonan' => 'WST-SEC-MATRIX-001',
            'status' => 'proses_madya',
        ]);

        $dokPath = UploadedFile::fake()->create('akta.pdf', 50, 'application/pdf')->store("dokumens/{$permohonan->id}", 'local');
        $dokumen = Dokumen::create([
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'akta_kematian',
            'file_path' => $dokPath,
            'status' => 'diunggah',
        ]);

        $voucherPath = UploadedFile::fake()->create('voucher.pdf', 50, 'application/pdf')->store("vouchers/{$permohonan->id}", 'local');
        $voucher = Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => 'VCH-SEC-MATRIX-001',
            'nominal' => 500000,
            'file_voucher' => $voucherPath,
            'status_pembayaran' => 'lunas',
        ]);

        $room = SidangRoom::firstOrCreateForPermohonan($permohonan, $users['kurator_madya']);
        $recPath = "rekaman_sidang/permohonan_{$permohonan->id}/rec.webm";
        Storage::disk('local')->put($recPath, 'FAKE-VIDEO-BYTES');
        $recording = SidangRecording::create([
            'sidang_room_id' => $room->id,
            'permohonan_id' => $permohonan->id,
            'recorded_by_user_id' => $users['kurator_madya']->id,
            'upload_token' => 'token-matrix-123456',
            'title' => 'Rekaman Sidang Matrix',
            'file_path' => $recPath,
            'mime_type' => 'video/webm',
            'file_size_bytes' => 16,
            'duration_seconds' => 12,
            'chunks_received' => 1,
            'status' => 'ready',
            'started_at' => now()->subMinute(),
            'ended_at' => now(),
        ]);

        // 1. /secure/dokumen/{id} & /download -> another pemohon & kasubbag MUST get 403
        foreach ([$otherPemohon, $users['kasubbag']] as $deniedUser) {
            $this->actingAs($deniedUser)->get(route('secure.dokumen.show', $dokumen->id))->assertForbidden();
            $this->actingAs($deniedUser)->get(route('secure.dokumen.download', $dokumen->id))->assertForbidden();
            $this->actingAs($deniedUser)->get(route('secure.voucher.show', $voucher->id))->assertForbidden();
        }

        // 2. /secure/user-dokumen/{userId}/{type} -> ONLY self and master_admin allowed; all other roles get 403
        $nonAdminUsers = [
            $otherPemohon,
            $users['petugas'],
            $users['kurator_muda'],
            $users['kurator_madya'],
            $users['kasi'],
            $users['kasubbag'],
            $users['kepala_bhp'],
            $users['bendahara'],
        ];

        foreach (['sk_notaris', 'sk_ppat', 'berita_acara_sumpah', 'id_card_pengacara'] as $docType) {
            $this->actingAs($owner)->get(route('secure.user-dokumen.show', [$owner->id, $docType]))->assertOk();
            $this->actingAs($users['master_admin'])->get(route('secure.user-dokumen.show', [$owner->id, $docType]))->assertOk();

            foreach ($nonAdminUsers as $deniedUser) {
                $this->actingAs($deniedUser)
                    ->get(route('secure.user-dokumen.show', [$owner->id, $docType]))
                    ->assertForbidden();
            }
        }

        // Invalid document type -> 400
        $this->actingAs($users['master_admin'])
            ->get(route('secure.user-dokumen.show', [$owner->id, 'invalid_type']))
            ->assertStatus(400);

        // 3. /secure/sidang-recording/{recording} & /download -> pemohon (even owner), other pemohon, and kasubbag get 403
        foreach ([$owner, $otherPemohon, $users['kasubbag']] as $deniedUser) {
            $this->actingAs($deniedUser)->get(route('secure.sidang-recording.stream', $recording->id))->assertForbidden();
            $this->actingAs($deniedUser)->get(route('secure.sidang-recording.download', $recording->id))->assertForbidden();
        }

        $downloadResp = $this->actingAs($users['kurator_madya'])->get(route('secure.sidang-recording.download', $recording->id));
        $downloadResp->assertOk();
        $downloadResp->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $downloadResp->headers->get('Cache-Control'));

        // 4. Path traversal in stored file_path is blocked with 403
        $maliciousDok = Dokumen::create([
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'surat_kuasa',
            'file_path' => '../../.env',
            'status' => 'diunggah',
        ]);
        $this->actingAs($owner)->get(route('secure.dokumen.show', $maliciousDok->id))->assertForbidden();
    }

    public function test_pemohon_cannot_access_or_mutate_another_pemohons_permohonan_jadwal_or_notifications(): void
    {
        Storage::fake('local');

        $pemohonA = User::factory()->notaris()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $pemohonB = User::factory()->notaris()->create(['role' => 'pemohon', 'email_verified_at' => now()]);

        $permohonanA = Permohonan::create([
            'user_id' => $pemohonA->id,
            'nomor_permohonan' => 'WST-IDOR-001',
            'status' => 'proses_muda',
        ]);

        $pemohonA->notify(new ActivityWarningNotification(
            activityLogId: 99,
            message: 'Peringatan privat untuk Pemohon A.',
            senderName: 'Kasubbag',
            reason: 'Percobaan akses ditolak',
        ));
        $notificationA = $pemohonA->notifications()->firstOrFail();

        $this->actingAs($pemohonB)->get(route('permohonan.tahap2', $permohonanA->id))->assertForbidden();
        $this->actingAs($pemohonB)->post(route('permohonan.tahap2.store', $permohonanA->id))->assertForbidden();
        $this->actingAs($pemohonB)->get(route('permohonan.tahap3', $permohonanA->id))->assertForbidden();
        $this->actingAs($pemohonB)->post(route('permohonan.tahap3.store', $permohonanA->id))->assertForbidden();
        $this->actingAs($pemohonB)->get(route('permohonan.tahap4', $permohonanA->id))->assertForbidden();
        $this->actingAs($pemohonB)->post(route('permohonan.tahap4.store', $permohonanA->id), ['konfirmasi_kebenaran' => '1'])->assertForbidden();
        $this->actingAs($pemohonB)->post(route('permohonan.bukti-bayar', $permohonanA->id), [
            'bukti_bayar' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ])->assertForbidden();
        $this->actingAs($pemohonB)->get(route('permohonan.jadwal', $permohonanA->id))->assertForbidden();
        $this->actingAs($pemohonB)->post(route('permohonan.jadwal.store', $permohonanA->id), [
            'tanggal_jadwal' => now()->addDays(2)->format('Y-m-d'),
            'waktu_jadwal' => '10:00',
        ])->assertForbidden();
        $this->actingAs($pemohonB)->get(route('sidang.room', $permohonanA->id))->assertForbidden();

        // Pemohon B cannot mark Pemohon A's notification as read
        $this->actingAs($pemohonB)->post(route('notifications.read', $notificationA->id))->assertNotFound();
        $this->assertNull($notificationA->fresh()->read_at);
    }

    public function test_madya_buat_ba_enforces_otp_rate_limit_document_lock_audit_delete_and_masked_dashboard_pii(): void
    {
        Storage::fake('local');

        $madya = User::factory()->jfkkMadya()->create(['email_verified_at' => now()]);
        $plainNik = '3578019988776655';
        $plainPhone = '081299887766';
        $pemohon = User::factory()->notaris()->create([
            'role' => 'pemohon',
            'nik' => $plainNik,
            'phone' => $plainPhone,
            'email_verified_at' => now(),
        ]);
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-MADYA-SEC-001',
            'status' => 'proses_madya',
        ]);

        // 1. Dashboard Madya must mask pemohon NIK and phone (no plaintext PII in HTML/JS)
        $dashResponse = $this->actingAs($madya)->get(route('madya.dashboard'));
        $dashResponse->assertOk();
        $dashResponse->assertDontSee($plainNik, false);
        $dashResponse->assertDontSee($plainPhone, false);

        // 2. OTP brute-force via POST buat-ba is rate-limited after 5 failed attempts
        Cache::put("madya_otp_{$permohonan->id}", [
            'code' => '778899',
            'email' => 'madya@pandubhp.go.id',
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], 600);

        $basePayload = [
            'nomor_ba' => 'BA.99/WST/BHP.SBY/2026',
            'hari' => 'Senin',
            'tanggal' => '2026-12-28',
            'tempat_dibuat' => 'Surabaya',
            'pihak_pertama_nama' => 'Pejabat BHP',
            'pihak_pertama_nip' => '198405122010122001',
            'pihak_pertama_jabatan' => 'Kurator Madya',
            'pihak_kedua_nama' => $pemohon->name,
            'pihak_kedua_jabatan' => 'Notaris',
            'pihak_kedua_alamat' => 'Surabaya',
            'deskripsi_wasiat' => '1 amplop coklat tersegel',
            'nama_pewasiat' => 'Alm. Pewasiat',
            'saksi_1' => 'Saksi 1',
            'saksi_2' => 'Saksi 2',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($madya)
                ->post(route('madya.layanan.buat-ba', $permohonan->id), array_merge($basePayload, [
                    'approval_code' => '000000',
                ]))
                ->assertSessionHas('error');
        }

        // 6th attempt with even the CORRECT OTP must be blocked by the rate limiter
        $this->actingAs($madya)
            ->post(route('madya.layanan.buat-ba', $permohonan->id), array_merge($basePayload, [
                'approval_code' => '778899',
            ]))
            ->assertSessionHas('error');
        $this->assertNull($permohonan->fresh()->nomor_berita_acara);

        // 3. Locked permohonan blocks buat-ba even with verified OTP
        Cache::put("madya_otp_verified_{$permohonan->id}", true, now()->addMinutes(10));
        $permohonan->update(['dokumen_terkunci' => true]);

        $this->actingAs($madya)
            ->post(route('madya.layanan.buat-ba', $permohonan->id), $basePayload)
            ->assertSessionHas('error');
        $this->assertNull($permohonan->fresh()->nomor_berita_acara);

        // 4. Deleting a document logs audit trail
        $permohonan->update(['dokumen_terkunci' => false]);
        $storedPath = UploadedFile::fake()->create('ba.pdf', 40, 'application/pdf')->store("dokumens/{$permohonan->id}", 'local');
        $dok = Dokumen::create([
            'permohonan_id' => $permohonan->id,
            'jenis_dokumen' => 'berita_acara',
            'file_path' => $storedPath,
            'status' => 'diverifikasi',
        ]);

        $this->actingAs($madya)->delete(route('madya.dokumen.delete', $dok->id))->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'hapus_dokumen_madya',
            'permohonan_id' => $permohonan->id,
            'user_id' => $madya->id,
        ]);
    }

    public function test_master_admin_verification_actions_cannot_corrupt_internal_staff_accounts(): void
    {
        $admin = User::factory()->create([
            'role' => 'master_admin',
            'status_akun' => 'master_admin',
            'status_verifikasi' => 'terverifikasi',
            'email_verified_at' => now(),
        ]);
        $kepala = User::factory()->kepalaBhp()->create(['email_verified_at' => now()]);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi.approve', $kepala))
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.reject', $kepala), ['catatan_verifikasi' => 'Coba tolak pegawai internal'])
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.update-status', $kepala), ['status_akun' => 'perorangan'])
            ->assertSessionHas('error');

        $kepala->refresh();
        $this->assertSame('kepala_bhp', $kepala->role);
        $this->assertSame('kepala_bhp', $kepala->status_akun);
        $this->assertSame('terverifikasi', $kepala->status_verifikasi);
    }

    public function test_dashboard_filters_and_voucher_fields_escape_alpine_xss_payloads(): void
    {
        $xssPayload = "');alert('xss');//";

        $petugas = User::factory()->jfkkPertama()->create(['email_verified_at' => now()]);
        $madya = User::factory()->jfkkMadya()->create(['email_verified_at' => now()]);
        $kepala = User::factory()->kepalaBhp()->create(['email_verified_at' => now()]);
        $bendahara = User::factory()->create([
            'role' => 'bendahara',
            'status_akun' => 'bendahara',
            'email_verified_at' => now(),
        ]);
        $pemohon = User::factory()->notaris()->create(['role' => 'pemohon', 'email_verified_at' => now()]);
        $permohonan = Permohonan::create([
            'user_id' => $pemohon->id,
            'nomor_permohonan' => 'WST-XSS-001',
            'status' => 'menunggu_voucher',
        ]);
        Voucher::create([
            'permohonan_id' => $permohonan->id,
            'nomor_voucher' => "VCH', '1');alert(1);//",
            'nominal' => 500000,
            'status_pembayaran' => 'belum_bayar',
        ]);

        // Unescaped single-quote JS breakout must never appear in rendered views
        $this->actingAs($petugas)
            ->get(route('petugas.dashboard', ['search' => $xssPayload]))
            ->assertOk()
            ->assertDontSee("searchLayanan: ''", false)
            ->assertDontSee("');alert('xss", false);

        $this->actingAs($petugas)
            ->get(route('petugas.gateway.index', ['search' => $xssPayload, 'jenis' => $xssPayload]))
            ->assertOk()
            ->assertDontSee("');alert('xss", false);

        $this->actingAs($madya)
            ->get(route('madya.history', ['search' => $xssPayload]))
            ->assertOk()
            ->assertDontSee("');alert('xss", false);

        $this->actingAs($kepala)
            ->get(route('kepala.tindak-lanjut', ['tab' => $xssPayload]))
            ->assertOk()
            ->assertViewHas('activeTab', 'perlu')
            ->assertDontSee("');alert('xss", false);

        $this->actingAs($bendahara)
            ->get(route('bendahara.verifikasi.index', ['q' => $xssPayload, 'status' => $xssPayload]))
            ->assertOk()
            ->assertViewHas('statusFilter', 'all')
            ->assertDontSee("copyToClipboard('VCH', '1');alert(1)", false);
    }
}
