<?php

namespace Tests\Feature\Kasubbag;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ActivityWarningNotification;
use Database\Seeders\KasubbagAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KasubbagMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_kasubbag_account_uses_staff_identity_and_no_mfa(): void
    {
        $this->seed(KasubbagAccountSeeder::class);

        $kasubbag = User::where('email', 'kasubbag@pandubhp.go.id')->firstOrFail();

        $this->assertSame('Moh. Novie Jibril S. B.', $kasubbag->name);
        $this->assertSame('kasubbag', $kasubbag->role);
        $this->assertTrue(Hash::check('password', $kasubbag->password));
        $this->assertFalse($kasubbag->requiresGoogle2fa());
    }

    public function test_kasubbag_can_open_monitoring_dashboard_without_mfa(): void
    {
        $kasubbag = User::factory()->create([
            'name' => 'Moh. Novie Jibril S. B.',
            'email' => 'kasubbag@pandubhp.go.id',
            'role' => 'kasubbag',
            'status_akun' => 'kasubbag',
        ]);

        $response = $this->actingAs($kasubbag)->get(route('kasubbag.monitoring.index'));

        $response->assertOk()
            ->assertSee('Monitoring Layanan PanduBHP')
            ->assertSee('Log aktivitas lintas akun')
            ->assertSee('Ringkasan status layanan');

        $this->assertFalse($kasubbag->requiresGoogle2fa());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $kasubbag->id,
            'action' => 'activity.view',
        ]);
    }

    public function test_only_kasubbag_can_open_monitoring_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'pemohon']);

        $response = $this->actingAs($user)->get(route('kasubbag.monitoring.index'));

        $response->assertForbidden();
    }

    public function test_kasubbag_login_does_not_start_mfa_setup_or_challenge(): void
    {
        $kasubbag = User::factory()->create([
            'email' => 'kasubbag@pandubhp.go.id',
            'role' => 'kasubbag',
            'password' => 'password',
        ]);

        $response = $this->post(route('login'), [
            'email' => $kasubbag->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($kasubbag);
        $this->assertFalse(session()->has('2fa:user_id'));
    }

    public function test_authenticated_web_activity_is_logged_for_cross_account_monitoring(): void
    {
        $user = User::factory()->create(['role' => 'pemohon']);

        $this->actingAs($user)->get(route('manual-guide'))->assertOk();

        $log = AuditLog::where('user_id', $user->id)
            ->where('action', 'activity.view')
            ->latest('created_at')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('manual-guide', $log->details['route']);
        $this->assertSame('GET', $log->details['method']);
    }

    public function test_failed_login_to_a_known_account_is_marked_for_review(): void
    {
        $target = User::factory()->create([
            'email' => 'target@example.test',
            'role' => 'pemohon',
        ]);

        $this->post(route('login'), [
            'email' => $target->email,
            'password' => 'wrong-password',
        ]);

        $log = AuditLog::where('action', 'security.login_failed')->firstOrFail();

        $this->assertNull($log->user_id);
        $this->assertSame($target->id, $log->details['target_user_id']);
        $this->assertTrue($log->details['suspicious']);
        $this->assertStringContainsString('tidak berhasil', $log->description);
    }

    public function test_kasubbag_can_send_an_in_app_warning_to_the_account_involved(): void
    {
        $kasubbag = User::factory()->create([
            'role' => 'kasubbag',
            'status_akun' => 'kasubbag',
        ]);
        $target = User::factory()->create(['role' => 'pemohon']);
        $log = AuditLog::create([
            'user_id' => $target->id,
            'action' => 'activity.action',
            'description' => 'Percobaan akses ditolak.',
            'details' => [
                'route' => 'permohonan.store',
                'method' => 'POST',
                'status' => 403,
                'suspicious' => true,
            ],
        ]);

        $response = $this->actingAs($kasubbag)
            ->from(route('kasubbag.monitoring.index'))
            ->post(route('kasubbag.monitoring.alert', $log), ['message' => 'Mohon periksa aktivitas akun Anda.']);

        $response->assertRedirect(route('kasubbag.monitoring.index'));
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $target->id,
            'type' => 'activity-warning',
        ]);
        $this->assertNotNull($log->fresh()->alert_sent_at);
        $this->assertSame($kasubbag->id, $log->fresh()->alert_sent_by);
    }

    public function test_monitoring_shows_plain_language_descriptions_instead_of_http_details(): void
    {
        $kasubbag = User::factory()->create([
            'role' => 'kasubbag',
            'status_akun' => 'kasubbag',
        ]);
        $account = User::factory()->create(['role' => 'pemohon']);
        AuditLog::create([
            'user_id' => $account->id,
            'action' => 'activity.action',
            'description' => 'POST /login (302)',
            'details' => [
                'method' => 'POST',
                'route' => null,
                'path' => '/login',
                'status' => 302,
            ],
        ]);

        $response = $this->actingAs($kasubbag)->get(route('kasubbag.monitoring.index'));

        $response->assertOk()
            ->assertSee('Berhasil masuk ke akun.')
            ->assertDontSee('POST /login')
            ->assertDontSee('HTTP 302');
    }

    public function test_account_can_read_warning_from_notification_inbox(): void
    {
        $user = User::factory()->create();
        $user->notify(new ActivityWarningNotification(
            activityLogId: 12,
            message: 'Silakan periksa aktivitas akun Anda.',
            senderName: 'Kasubbag',
            reason: 'Percobaan akses ditolak',
        ));

        $response = $this->actingAs($user)->get(route('notifications.index'));

        $response->assertOk()
            ->assertSee('Notifikasi Akun')
            ->assertSee('Silakan periksa aktivitas akun Anda.')
            ->assertSee('Tandai sudah dibaca');

        $notification = $user->notifications()->firstOrFail();
        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
