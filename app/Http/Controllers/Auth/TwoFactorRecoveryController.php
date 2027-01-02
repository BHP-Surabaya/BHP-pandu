<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesPendingTwoFactorLogin;
use App\Http\Controllers\Controller;
use App\Mail\TwoFactorResetMail;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorRecoveryController extends Controller
{
    use HandlesPendingTwoFactorLogin;

    private const RESET_TTL_MINUTES = 15;

    /**
     * Send a signed, single-use MFA reset link to the pending 2FA user's email address.
     */
    public function send(Request $request): RedirectResponse
    {
        $user = $this->resolvePendingTwoFactorUser($request);

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'Sesi login telah berakhir. Silakan masuk kembali.');
        }

        if (! $user->hasGoogle2faEnabled()) {
            return redirect()->route('two-factor.setup');
        }

        $throttleKey = $this->sendThrottleKey($request, $user);

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return redirect()->route('two-factor.challenge')
                ->with('error', "Terlalu banyak permintaan reset MFA. Silakan coba lagi dalam {$seconds} detik.");
        }

        $plainToken = Str::random(64);
        $cacheKey = self::cacheKey($user->id);

        $resetUrl = URL::temporarySignedRoute(
            'two-factor.recovery.show',
            now()->addMinutes(self::RESET_TTL_MINUTES),
            [
                'user' => $user->id,
                'token' => $plainToken,
            ]
        );

        try {
            Mail::to($user->email)->send(new TwoFactorResetMail(
                userName: $user->name,
                userEmail: $user->email,
                resetUrl: $resetUrl,
                expiresMinutes: self::RESET_TTL_MINUTES,
            ));
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim email reset MFA untuk {$user->email}: {$e->getMessage()}");

            return redirect()->route('two-factor.challenge')
                ->with('error', 'Gagal mengirim email tautan reset MFA. Silakan coba beberapa saat lagi atau hubungi admin BHP Surabaya.');
        }

        Cache::put($cacheKey, hash('sha256', $plainToken), now()->addMinutes(self::RESET_TTL_MINUTES));
        RateLimiter::hit($throttleKey, 600);

        AuditLogger::log(
            action: 'two_factor_reset_requested',
            description: "Permintaan tautan reset MFA Google Authenticator dikirim ke email akun {$user->name}.",
            resource: $user,
            details: ['target_user_id' => $user->id],
        );

        return redirect()->route('two-factor.challenge')
            ->with('status', "Tautan reset Google Authenticator telah dikirim ke {$this->maskEmail($user->email)} (berlaku ".self::RESET_TTL_MINUTES.' menit). Periksa kotak masuk atau folder spam Anda.');
    }

    /**
     * Display the MFA reset confirmation page (password confirmation prevents email prefetcher mutation).
     */
    public function show(Request $request, User $user, string $token): View|RedirectResponse
    {
        if (! $this->isValidResetState($user, $token)) {
            return redirect()->route('login')
                ->with('error', 'Tautan reset Google Authenticator tidak valid, sudah digunakan, atau telah kedaluwarsa. Silakan masuk kembali untuk meminta tautan baru.');
        }

        return view('auth.two-factor-recovery-confirm', [
            'user' => $user,
            'confirmActionUrl' => $request->fullUrl(),
        ]);
    }

    /**
     * Verify password + single-use signed token, reset the user's Google Authenticator, and start fresh setup.
     *
     * @throws ValidationException
     */
    public function confirm(Request $request, User $user, string $token): RedirectResponse
    {
        if (! $this->isValidResetState($user, $token)) {
            return redirect()->route('login')
                ->with('error', 'Tautan reset Google Authenticator tidak valid, sudah digunakan, atau telah kedaluwarsa. Silakan masuk kembali untuk meminta tautan baru.');
        }

        $confirmThrottleKey = $this->confirmThrottleKey($request, $user);

        if (RateLimiter::tooManyAttempts($confirmThrottleKey, 5)) {
            $seconds = RateLimiter::availableIn($confirmThrottleKey);

            throw ValidationException::withMessages([
                'password' => "Terlalu banyak percobaan kata sandi. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Masukkan kata sandi akun Anda untuk mengonfirmasi reset MFA.',
        ]);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            RateLimiter::hit($confirmThrottleKey, 300);

            throw ValidationException::withMessages([
                'password' => 'Kata sandi yang Anda masukkan tidak sesuai.',
            ]);
        }

        Cache::forget(self::cacheKey($user->id));
        RateLimiter::clear($confirmThrottleKey);
        RateLimiter::clear($this->twoFactorThrottleKey($request, $user));

        $user->forceFill([
            'google2fa_secret' => null,
            'google2fa_enabled_at' => null,
        ])->save();

        if (Auth::check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $request->session()->put([
            '2fa:user_id' => $user->id,
            '2fa:remember' => false,
            '2fa:expires_at' => now()->addMinutes(10)->timestamp,
        ]);
        $request->session()->forget('2fa:setup_secret');

        AuditLogger::log(
            action: 'two_factor_reset_completed',
            description: "Pengguna {$user->name} berhasil mereset Google Authenticator (MFA) melalui tautan verifikasi email.",
            resource: $user,
            details: ['target_user_id' => $user->id],
        );

        return redirect()->route('two-factor.setup')
            ->with('status', 'Google Authenticator lama berhasil direset. Silakan pindai QR Code baru di bawah ini untuk mengaktifkan kembali MFA Anda.');
    }

    /**
     * Cache key for a user's single-use MFA reset token hash.
     */
    public static function cacheKey(int $userId): string
    {
        return "2fa_reset:{$userId}";
    }

    /**
     * Validate that the target user requires 2FA, has it enabled, and matches the cached token hash.
     */
    private function isValidResetState(User $user, string $token): bool
    {
        if (! $user->requiresGoogle2fa() || ! $user->hasGoogle2faEnabled()) {
            return false;
        }

        $cachedHash = Cache::get(self::cacheKey($user->id));

        return is_string($cachedHash) && $cachedHash !== '' && hash_equals($cachedHash, hash('sha256', $token));
    }

    private function sendThrottleKey(Request $request, User $user): string
    {
        return '2fa-reset-send:'.$user->id.'|'.$request->ip();
    }

    private function confirmThrottleKey(Request $request, User $user): string
    {
        return '2fa-reset-confirm:'.$user->id.'|'.$request->ip();
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }

        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.str_repeat('*', max(3, mb_strlen($local) - 2)).'@'.$domain;
    }
}
