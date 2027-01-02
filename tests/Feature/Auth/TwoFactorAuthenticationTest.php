<?php

namespace Tests\Feature\Auth;

use App\Mail\TwoFactorResetMail;
use App\Models\User;
use App\Services\GoogleAuthenticatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unconfigured_user_can_complete_google_authenticator_setup_during_login(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.setup', absolute: false));

        $setupPage = $this->get(route('two-factor.setup'));
        $setupPage->assertOk();
        $setupPage->assertSee('Setup Google Authenticator');

        $secret = session('2fa:setup_secret');
        $this->assertNotEmpty($secret);

        $code = app(GoogleAuthenticatorService::class)->getCurrentCode($secret);

        $response = $this->post(route('two-factor.setup.store'), [
            'code' => $code,
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));

        $user->refresh();
        $this->assertTrue($user->hasGoogle2faEnabled());
        $this->assertSame($secret, $user->google2fa_secret);
    }

    public function test_unconfigured_user_cannot_complete_setup_with_invalid_code(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->get(route('two-factor.setup'))->assertOk();

        $response = $this->from(route('two-factor.setup'))
            ->post(route('two-factor.setup.store'), [
                'code' => '000000',
            ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertFalse($user->fresh()->hasGoogle2faEnabled());
    }

    public function test_configured_user_cannot_login_with_invalid_totp_code(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $secret = $service->generateSecret();

        $user = User::factory()->create([
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge', absolute: false));

        $response = $this->from(route('two-factor.challenge'))
            ->post(route('two-factor.challenge.store'), [
                'code' => '000000',
            ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_guest_without_pending_session_is_redirected_to_login(): void
    {
        $this->get(route('two-factor.challenge'))
            ->assertRedirect(route('login', absolute: false));

        $this->get(route('two-factor.setup'))
            ->assertRedirect(route('login', absolute: false));
    }

    public function test_user_can_cancel_pending_two_factor_login(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response = $this->post(route('two-factor.cancel'));

        $response->assertRedirect(route('login', absolute: false));
        $this->assertNull(session('2fa:user_id'));
        $this->assertGuest();
    }

    public function test_authenticated_user_can_enable_and_reset_google_authenticator_from_profile(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $user = User::factory()->create();

        $this->actingAs($user);

        $profileResponse = $this->get(route('profile.edit'));
        $profileResponse->assertOk();
        $profileResponse->assertSee('Autentikasi Dua Faktor (Google Authenticator)');

        $setupSecret = session('profile:2fa_setup_secret');
        $this->assertNotEmpty($setupSecret);

        $this->post(route('profile.two-factor.enable'), [
            'code' => $service->getCurrentCode($setupSecret),
        ])->assertRedirect(route('profile.edit', ['tab' => 'security'], false));

        $user->refresh();
        $this->assertTrue($user->hasGoogle2faEnabled());
        $this->assertSame($setupSecret, $user->google2fa_secret);

        // Now test resetting to a new device
        $this->get(route('profile.edit'))->assertOk();
        $resetSecret = session('profile:2fa_reset_secret');
        $this->assertNotEmpty($resetSecret);

        $this->post(route('profile.two-factor.reset'), [
            'current_password' => 'password',
            'code' => $service->getCurrentCode($resetSecret),
        ])->assertRedirect(route('profile.edit', ['tab' => 'security'], false));

        $user->refresh();
        $this->assertSame($resetSecret, $user->google2fa_secret);
    }

    public function test_bhp_staff_roles_bypass_google_authenticator_during_login(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $staffRoles = [
            'petugas',
            'kurator_pertama',
            'kurator_muda',
            'kurator_madya',
            'kasi',
            'kepala_bhp',
            'bendahara',
            'master_admin',
        ];

        foreach ($staffRoles as $index => $role) {
            $hasSecret = $index % 2 === 0;
            $staff = User::factory()->create([
                'role' => $role,
                'email' => "{$role}@pandubhp.go.id",
                'google2fa_secret' => $hasSecret ? $service->generateSecret() : null,
                'google2fa_enabled_at' => $hasSecret ? now() : null,
            ]);

            $response = $this->post('/login', [
                'email' => $staff->email,
                'password' => 'password',
            ]);

            $this->assertAuthenticatedAs($staff);
            $response->assertRedirect(route('dashboard', absolute: false));
            $this->assertFalse(session()->has('2fa:user_id'));

            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_bhp_staff_profile_hides_and_forbids_google_authenticator_endpoints(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $staff = User::factory()->create([
            'role' => 'bendahara',
            'email' => 'bendahara@pandubhp.go.id',
        ]);

        $profilePage = $this->actingAs($staff)->get(route('profile.edit', ['tab' => 'security']));
        $profilePage->assertOk();
        $profilePage->assertDontSee('Autentikasi Dua Faktor (Google Authenticator)');
        $this->assertFalse(session()->has('profile:2fa_enable_secret'));
        $this->assertFalse(session()->has('profile:2fa_reset_secret'));

        $code = $service->getCurrentCode($service->generateSecret());

        $this->actingAs($staff)
            ->post(route('profile.two-factor.enable'), ['code' => $code])
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('profile.two-factor.reset'), [
                'current_password' => 'password',
                'code' => $code,
            ])
            ->assertForbidden();
    }

    public function test_user_with_undecryptable_google_2fa_secret_redirects_to_setup_without_error(): void
    {
        $user = User::factory()->create([
            'google2fa_enabled_at' => now(),
        ]);

        // Simulate a secret encrypted under a different APP_KEY or corrupted payload.
        DB::table('users')
            ->where('id', $user->id)
            ->update(['google2fa_secret' => 'eyJpdiI6ImludmFsaWQiLCJ2YWx1ZSI6ImludmFsaWQiLCJtYWMiOiJpbnZhbGlkIiwidGFnIjoiIn0=']);

        $freshUser = $user->fresh();
        $this->assertFalse($freshUser->hasGoogle2faEnabled());
        $this->assertNull($freshUser->google2fa_secret);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.setup', absolute: false));
    }

    public function test_configured_user_can_request_and_complete_mfa_reset_from_challenge_via_signed_email_link(): void
    {
        Mail::fake();

        $service = app(GoogleAuthenticatorService::class);
        $oldSecret = $service->generateSecret();

        $user = User::factory()->create([
            'google2fa_secret' => $oldSecret,
            'google2fa_enabled_at' => now(),
        ]);

        // 1. Login enters 2FA challenge screen with Reset MFA option
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge', absolute: false));

        $this->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertSee('Kehilangan akses Google Authenticator? Reset MFA');

        // 2. Request signed reset link via email
        $this->post(route('two-factor.recovery.send'))
            ->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHas('status');

        $capturedResetUrl = null;
        Mail::assertSent(TwoFactorResetMail::class, function (TwoFactorResetMail $mail) use ($user, &$capturedResetUrl): bool {
            $capturedResetUrl = $mail->resetUrl;

            return $mail->hasTo($user->email) && $mail->userName === $user->name;
        });
        $this->assertNotNull($capturedResetUrl);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'two_factor_reset_requested',
            'resource_id' => $user->id,
        ]);

        // 3. Opening GET link shows confirmation page WITHOUT mutating MFA state yet
        $this->get($capturedResetUrl)
            ->assertOk()
            ->assertSee('Konfirmasi Reset MFA');
        $this->assertTrue($user->fresh()->hasGoogle2faEnabled());

        // 4. Wrong password is rejected and MFA remains active
        $this->from($capturedResetUrl)
            ->post($capturedResetUrl, ['password' => 'wrong-password'])
            ->assertRedirect($capturedResetUrl)
            ->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasGoogle2faEnabled());

        // 5. Correct password clears old MFA and redirects to fresh setup
        $this->post($capturedResetUrl, ['password' => 'password'])
            ->assertRedirect(route('two-factor.setup'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertFalse($user->hasGoogle2faEnabled());
        $this->assertNull($user->google2fa_secret);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'two_factor_reset_completed',
            'resource_id' => $user->id,
        ]);

        // 6. User can immediately scan and activate a new Google Authenticator secret
        $this->get(route('two-factor.setup'))->assertOk();
        $newSecret = session('2fa:setup_secret');
        $this->assertNotEmpty($newSecret);
        $this->assertNotSame($oldSecret, $newSecret);

        $this->post(route('two-factor.setup.store'), [
            'code' => $service->getCurrentCode($newSecret),
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame($newSecret, $user->fresh()->google2fa_secret);

        // 7. Replaying the single-use reset link is rejected
        $this->post('/logout');
        $this->get($capturedResetUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_invalid_or_tampered_mfa_reset_link_redirects_to_login_with_error(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $user = User::factory()->create([
            'google2fa_secret' => $service->generateSecret(),
            'google2fa_enabled_at' => now(),
        ]);

        // Tampered / unsigned URL
        $this->get(route('two-factor.recovery.show', ['user' => $user->id, 'token' => 'invalid-token']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        // Signed URL with mismatched token (not in cache)
        $signedInvalid = URL::temporarySignedRoute('two-factor.recovery.show', now()->addMinutes(10), [
            'user' => $user->id,
            'token' => 'wrong-token-not-in-cache',
        ]);
        $this->get($signedInvalid)
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertTrue($user->fresh()->hasGoogle2faEnabled());
    }

    public function test_mfa_reset_send_endpoint_is_rate_limited_after_three_requests(): void
    {
        Mail::fake();

        $service = app(GoogleAuthenticatorService::class);
        $user = User::factory()->create([
            'google2fa_secret' => $service->generateSecret(),
            'google2fa_enabled_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge', absolute: false));

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('two-factor.recovery.send'))
                ->assertRedirect(route('two-factor.challenge'))
                ->assertSessionHas('status');
        }

        $this->post(route('two-factor.recovery.send'))
            ->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHas('error');

        Mail::assertSent(TwoFactorResetMail::class, 3);
    }

    public function test_master_admin_can_reset_pemohon_mfa_while_staff_and_non_admins_are_guarded(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $admin = User::factory()->create([
            'role' => 'master_admin',
            'status_akun' => 'master_admin',
            'status_verifikasi' => 'terverifikasi',
        ]);
        $kasi = User::factory()->kasi()->create();
        $pemohon = User::factory()->create([
            'role' => 'pemohon',
            'google2fa_secret' => $service->generateSecret(),
            'google2fa_enabled_at' => now(),
        ]);

        // Non-admin cannot reset MFA
        $this->actingAs($kasi)
            ->post(route('admin.verifikasi.reset-mfa', $pemohon))
            ->assertForbidden();
        $this->assertTrue($pemohon->fresh()->hasGoogle2faEnabled());

        // Master Admin sees Reset MFA button on detail page
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.show', $pemohon))
            ->assertOk()
            ->assertSee('Reset MFA');

        // Master Admin cannot reset MFA on internal staff account
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.reset-mfa', $kasi))
            ->assertSessionHas('error');

        // Master Admin resets pemohon MFA successfully
        $this->actingAs($admin)
            ->from(route('admin.verifikasi.show', $pemohon))
            ->post(route('admin.verifikasi.reset-mfa', $pemohon))
            ->assertRedirect(route('admin.verifikasi.show', $pemohon))
            ->assertSessionHas('status');

        $pemohon->refresh();
        $this->assertFalse($pemohon->hasGoogle2faEnabled());
        $this->assertNull($pemohon->google2fa_secret);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin_reset_mfa',
            'user_id' => $admin->id,
            'resource_id' => $pemohon->id,
        ]);

        // Next login redirects pemohon directly to QR setup
        $this->post('/logout');
        $this->post('/login', [
            'email' => $pemohon->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.setup', absolute: false));
    }
}
