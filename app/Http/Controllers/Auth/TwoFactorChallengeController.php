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

class TwoFactorChallengeController extends Controller
{
    use HandlesPendingTwoFactorLogin;

    public function __construct(
        private readonly GoogleAuthenticatorService $authenticator,
    ) {}

    /**
     * Display the Google Authenticator 6-digit code challenge page.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $this->resolvePendingTwoFactorUser($request);

        if (! $user) {
            return redirect()->route('login')->with('error', 'Sesi login telah berakhir. Silakan masuk kembali.');
        }

        if (! $user->hasGoogle2faEnabled()) {
            return redirect()->route('two-factor.setup');
        }

        return view('auth.two-factor-challenge', [
            'user' => $user,
        ]);
    }

    /**
     * Verify the submitted 6-digit Google Authenticator code and log the user in.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingTwoFactorUser($request);

        if (! $user) {
            return redirect()->route('login')->with('error', 'Sesi login telah berakhir. Silakan masuk kembali.');
        }

        if (! $user->hasGoogle2faEnabled()) {
            return redirect()->route('two-factor.setup');
        }

        $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'code.required' => 'Kode Google Authenticator wajib diisi.',
            'code.regex' => 'Kode harus terdiri dari 6 digit angka.',
        ]);

        $throttleKey = $this->twoFactorThrottleKey($request, $user);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => "Terlalu banyak percobaan. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $code = (string) $request->input('code');

        if (! $this->authenticator->verifyCode((string) $user->google2fa_secret, $code)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'code' => 'Kode Google Authenticator tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        return $this->completeTwoFactorLogin($request, $user);
    }

    /**
     * Cancel the pending 2FA session and return to the login screen.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $this->clearPendingTwoFactorSession($request);

        return redirect()->route('login');
    }
}
