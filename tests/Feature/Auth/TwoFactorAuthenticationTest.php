<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\GoogleAuthenticatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
