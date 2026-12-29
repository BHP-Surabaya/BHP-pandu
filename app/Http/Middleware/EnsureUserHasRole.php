<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $authorized = $user && (
            ($user->role !== 'petugas' && in_array($user->role, $roles, true))
            || (in_array('master_admin', $roles, true) && $user->isMasterAdmin())
            || (in_array('kepala_bhp', $roles, true) && $user->isKepalaBhp())
            || (in_array('kasi', $roles, true) && $user->isKasi())
            || (in_array('kasubbag', $roles, true) && $user->isKasubbag())
            || (in_array('bendahara', $roles, true) && $user->isBendahara())
            || (in_array('kurator_madya', $roles, true) && $user->isKuratorMadya())
            || (in_array('kurator_muda', $roles, true) && $user->isKuratorMuda())
            || ((in_array('petugas', $roles, true) || in_array('kurator_pertama', $roles, true)) && $user->isKuratorPertama())
        );

        abort_unless($authorized, 403);

        return $next($request);
    }
}
