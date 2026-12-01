<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\GoogleAuthenticatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorProfileController extends Controller
{
    public function __construct(
        private readonly GoogleAuthenticatorService $authenticator,
    ) {}

    /**
     * Enable Google Authenticator 2FA from the authenticated user's profile security tab.
     *
     * @throws ValidationException
     */
    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->requiresGoogle2fa(), 403);

        if ($user->hasGoogle2faEnabled()) {
            return redirect()->route('profile.edit', ['tab' => 'security'])
                ->with('status', 'two-factor-already-enabled');
        }

        $request->validateWithBag('twoFactorSetup', [
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'code.required' => 'Kode verifikasi 6 digit wajib diisi.',
            'code.regex' => 'Kode harus terdiri dari 6 digit angka.',
        ]);

        $secret = $request->session()->get('profile:2fa_setup_secret');
        if (! is_string($secret) || $secret === '') {
            return redirect()->route('profile.edit', ['tab' => 'security'])
                ->with('error', 'Sesi setup kedaluwarsa. Silakan pindai ulang QR Code.');
        }

        if (! $this->authenticator->verifyCode($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'Kode Google Authenticator tidak cocok. Pastikan waktu perangkat Anda sinkron.',
            ])->errorBag('twoFactorSetup');
        }

        $user->forceFill([
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ])->save();

        $request->session()->forget('profile:2fa_setup_secret');

        return redirect()->route('profile.edit', ['tab' => 'security'])
            ->with('status', 'two-factor-enabled');
    }

    /**
     * Reset/reconfigure Google Authenticator 2FA for a new device after confirming password and new OTP.
     *
     * @throws ValidationException
     */
    public function reset(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->requiresGoogle2fa(), 403);

        $request->validateWithBag('twoFactorReset', [
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'code.required' => 'Kode verifikasi 6 digit baru wajib diisi.',
            'code.regex' => 'Kode harus terdiri dari 6 digit angka.',
        ]);

        $secret = $request->session()->get('profile:2fa_reset_secret');
        if (! is_string($secret) || $secret === '') {
            return redirect()->route('profile.edit', ['tab' => 'security'])
                ->with('error', 'Sesi reset kedaluwarsa. Silakan pindai ulang QR Code.');
        }

        if (! $this->authenticator->verifyCode($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'Kode Google Authenticator baru tidak cocok.',
            ])->errorBag('twoFactorReset');
        }

        $user->forceFill([
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ])->save();

        $request->session()->forget('profile:2fa_reset_secret');

        return redirect()->route('profile.edit', ['tab' => 'security'])
            ->with('status', 'two-factor-reset');
    }
}
