<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesPendingTwoFactorLogin;
use App\Http\Controllers\Controller;
use App\Services\GoogleAuthenticatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorSetupController extends Controller
{
    use HandlesPendingTwoFactorLogin;

    public function __construct(
        private readonly GoogleAuthenticatorService $authenticator,
    ) {}

    /**
     * Display the mandatory Google Authenticator setup page for accounts without 2FA.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $this->resolvePendingTwoFactorUser($request);

        if (! $user) {
            return redirect()->route('login')->with('error', 'Sesi login telah berakhir. Silakan masuk kembali.');
        }

        if ($user->hasGoogle2faEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        $secret = $request->session()->get('2fa:setup_secret');
        if (! is_string($secret) || $secret === '') {
            $secret = $this->authenticator->generateSecret();
            $request->session()->put('2fa:setup_secret', $secret);
        }

        $qrUri = $this->authenticator->getOtpAuthUri(
            (string) config('app.name', 'PanduBHP'),
            $user->email,
            $secret
        );

        return view('auth.two-factor-setup', [
            'user' => $user,
            'secret' => $secret,
            'qrSvg' => $this->authenticator->renderQrCodeSvg($qrUri, 200),
        ]);
    }

    /**
     * Confirm the 6-digit code, save Google Authenticator secret to the account, and log in.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingTwoFactorUser($request);

        if (! $user) {
            return redirect()->route('login')->with('error', 'Sesi login telah berakhir. Silakan masuk kembali.');
        }

        if ($user->hasGoogle2faEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'code.required' => 'Kode verifikasi 6 digit wajib diisi.',
            'code.regex' => 'Kode harus terdiri dari 6 digit angka.',
        ]);

        $secret = $request->session()->get('2fa:setup_secret');
        if (! is_string($secret) || $secret === '') {
            return redirect()->route('two-factor.setup')
                ->with('error', 'Kunci setup kedaluwarsa. Silakan pindai ulang QR Code.');
        }

        $throttleKey = $this->twoFactorThrottleKey($request, $user);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => "Terlalu banyak percobaan. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! $this->authenticator->verifyCode($secret, (string) $request->input('code'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'code' => 'Kode Google Authenticator tidak cocok. Pastikan waktu perangkat Anda sinkron.',
            ]);
        }

        $user->forceFill([
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
        ])->save();

        return $this->completeTwoFactorLogin($request, $user);
    }
}
