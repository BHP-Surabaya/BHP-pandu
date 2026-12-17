<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\ActivityDescription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogAuthenticatedActivity
{
    /**
     * Record authenticated requests and failed login attempts without storing submitted form data.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;
        $response = $next($request);
        $userId ??= $request->user()?->id;
        $routeName = $request->route()?->getName();
        $method = strtoupper($request->method());
        $path = '/'.ltrim($request->path(), '/');
        $statusCode = $response->getStatusCode();
        $failedLogin = $path === '/login' && $method === 'POST' && $userId === null;
        $accessAnomaly = in_array($statusCode, [401, 403, 429], true);

        if ($userId !== null || $failedLogin || $accessAnomaly) {
            $persistedUserId = ($userId !== null && User::whereKey($userId)->exists()) ? $userId : null;
            $targetUser = $failedLogin ? $this->findLoginTarget($request) : null;
            $action = $failedLogin
                ? 'security.login_failed'
                : ($userId === null && $accessAnomaly
                    ? 'security.access_attempt'
                    : ($method === 'GET' ? 'activity.view' : 'activity.action'));
            $detailsPayload = [
                'method' => $method,
                'route' => $routeName,
                'path' => $path,
                'status' => $statusCode,
                'authenticated' => $userId !== null,
                'target_user_id' => $targetUser?->id,
            ];
            if ($userId !== null && $persistedUserId === null) {
                $detailsPayload['deleted_user_id'] = $userId;
            }
            $log = new AuditLog([
                'user_id' => $persistedUserId,
                'action' => $action,
                'resource_type' => 'route',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'details' => $detailsPayload,
            ]);
            $log->setRelation('targetUser', $targetUser);
            $suspiciousReason = ActivityDescription::suspiciousReason($log);
            $details = $log->details;
            $details['suspicious'] = $suspiciousReason !== null;
            $details['suspicious_reason'] = $suspiciousReason;
            $log->details = $details;
            $log->description = ActivityDescription::forLog($log);
            $log->save();
        }

        return $response;
    }

    private function findLoginTarget(Request $request): ?User
    {
        $identifier = trim((string) $request->input('email', ''));

        if ($identifier === '') {
            return null;
        }

        $normalizedIdentifier = Str::lower($identifier);
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedIdentifier])
            ->orWhereRaw('LOWER(name) = ?', [$normalizedIdentifier])
            ->first();

        if ($user || ! preg_match('/^[0-9]{16}$/', $identifier)) {
            return $user;
        }

        return User::findByNik($identifier);
    }
}
