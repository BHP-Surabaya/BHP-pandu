<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

trait HandlesPendingTwoFactorLogin
{
    /**
     * Retrieve the pending 2FA user from the session, or null if missing/expired.
     */
    protected function resolvePendingTwoFactorUser(Request $request): ?User
    {
        $userId = $request->session()->get('2fa:user_id');
        $expiresAt = (int) $request->session()->get('2fa:expires_at', 0);

        if (! $userId || $expiresAt < now()->timestamp) {
            $this->clearPendingTwoFactorSession($request);

            return null;
        }

        $user = User::find($userId);

        if (! $user || ! $user->requiresGoogle2fa()) {
            $this->clearPendingTwoFactorSession($request);

            return null;
        }

        return $user;
    }

    /**
     * Complete the login after 2FA verification or setup succeeds.
     */
    protected function completeTwoFactorLogin(Request $request, User $user): RedirectResponse
    {
        $remember = (bool) $request->session()->get('2fa:remember', false);

        RateLimiter::clear($this->twoFactorThrottleKey($request, $user));
        $this->clearPendingTwoFactorSession($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Clear all pending 2FA keys from the session.
     */
    protected function clearPendingTwoFactorSession(Request $request): void
    {
        $request->session()->forget([
            '2fa:user_id',
            '2fa:remember',
            '2fa:expires_at',
            '2fa:setup_secret',
        ]);
    }

    /**
     * Build the rate-limiter key for 2FA code attempts.
     */
    protected function twoFactorThrottleKey(Request $request, User $user): string
    {
        return '2fa:'.$user->id.'|'.$request->ip();
    }
}
