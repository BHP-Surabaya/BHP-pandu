<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\GoogleAuthenticatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_with_2fa_enabled_must_verify_totp_to_authenticate(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $secret = $service->generateSecret();

        $user = User::factory()->create([
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.challenge', absolute: false));

        $verifyResponse = $this->post(route('two-factor.challenge.store'), [
            'code' => $service->getCurrentCode($secret),
        ]);

        $this->assertAuthenticatedAs($user);
        $verifyResponse->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_without_2fa_are_redirected_to_setup_before_authenticating(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.setup', absolute: false));
    }

    public function test_users_can_authenticate_using_username_case_insensitively(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $secret = $service->generateSecret();

        $user = User::factory()->create([
            'name' => 'Fernanda Pratama',
            'password' => bcrypt('password123'),
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => 'fernanda pratama',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.challenge', absolute: false));

        $verifyResponse = $this->post(route('two-factor.challenge.store'), [
            'code' => $service->getCurrentCode($secret),
        ]);

        $this->assertAuthenticatedAs($user);
        $verifyResponse->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_authenticate_using_nik(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $secret = $service->generateSecret();

        $user = User::factory()->create([
            'nik' => '3578012345678901',
            'password' => bcrypt('password123'),
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => '3578012345678901',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.challenge', absolute: false));

        $verifyResponse = $this->post(route('two-factor.challenge.store'), [
            'code' => $service->getCurrentCode($secret),
        ]);

        $this->assertAuthenticatedAs($user);
        $verifyResponse->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_kepala_bhp_can_authenticate_using_credentials_and_totp(): void
    {
        $service = app(GoogleAuthenticatorService::class);
        $secret = $service->generateSecret();

        $kepala = User::factory()->kepalaBhp()->create([
            'password' => bcrypt('password'),
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => 'kepala@pandubhp.go.id',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.challenge', absolute: false));

        $verifyResponse = $this->post(route('two-factor.challenge.store'), [
            'code' => $service->getCurrentCode($secret),
        ]);

        $this->assertAuthenticatedAs($kepala);
        $this->assertTrue($kepala->isKepalaBhp());
        $verifyResponse->assertRedirect(route('dashboard', absolute: false));
    }
}
