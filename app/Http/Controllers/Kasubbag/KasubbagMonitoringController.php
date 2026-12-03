<?php

namespace App\Http\Controllers\Kasubbag;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permohonan;
use App\Models\User;
use App\Notifications\ActivityWarningNotification;
use App\Services\ActivityDescription;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KasubbagMonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'in:all,activity.view,activity.action,business'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'suspicious_only' => ['nullable', 'boolean'],
        ]);
        $search = trim($filters['search'] ?? '');
        $action = $filters['action'] ?? 'all';
        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';
        $suspiciousOnly = filter_var($filters['suspicious_only'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $logsQuery = AuditLog::query()->with('user')->latest('created_at');

        if ($action === 'activity.view' || $action === 'activity.action') {
            $logsQuery->where('action', $action);
        } elseif ($action === 'business') {
            $logsQuery->whereNotIn('action', ['activity.view', 'activity.action']);
        }

        if ($search !== '') {
            $logsQuery->where(function (Builder $query) use ($search): void {
                $query->where('description', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('role', 'like', "%{$search}%");
                    });
            });
        }

        if ($dateFrom !== '') {
            $logsQuery->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $logsQuery->whereDate('created_at', '<=', $dateTo);
        }

        if ($suspiciousOnly) {
            $logsQuery->where(function (Builder $query): void {
                $query->where('details->suspicious', true)
                    ->orWhere('action', 'security.login_failed')
                    ->orWhereIn('details->status', [401, 403, 429]);
            });
        }

        $logs = $logsQuery->paginate(25)->withQueryString();
        $targetUserIds = $logs->getCollection()
            ->map(fn (AuditLog $log): mixed => $log->details['target_user_id'] ?? null)
            ->filter()
            ->unique()
            ->values();
        $targetUsers = User::query()->whereIn('id', $targetUserIds)->get()->keyBy('id');
        $logs->getCollection()->transform(function (AuditLog $log) use ($targetUsers): AuditLog {
            $targetUserId = $log->details['target_user_id'] ?? null;
            $log->setRelation('targetUser', $targetUsers->get($targetUserId));
            $log->setAttribute('action_label', ActivityDescription::actionLabel($log));
            $log->setAttribute('activity_description', ActivityDescription::forLog($log));
            $log->setAttribute('suspicious_reason_label', ActivityDescription::suspiciousReason($log));

            return $log;
        });
        $serviceRequests = Permohonan::query()
            ->with(['user', 'pewasiat'])
            ->latest()
            ->paginate(15, ['*'], 'services_page')
            ->withQueryString();
        $serviceStatuses = Permohonan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get();

        $stats = [
            'total_users' => User::count(),
            'total_staff' => User::whereNotIn('role', ['pemohon', 'master_admin'])->count(),
            'total_services' => Permohonan::count(),
            'total_activity' => AuditLog::count(),
            'activity_today' => AuditLog::whereDate('created_at', today())->count(),
        ];

        return view('kasubbag.monitoring.index', compact(
            'logs',
            'serviceRequests',
            'search',
            'action',
            'dateFrom',
            'dateTo',
            'suspiciousOnly',
            'serviceStatuses',
            'stats',
        ));
    }

    public function sendAlert(Request $request, AuditLog $auditLog): RedirectResponse
    {
        abort_unless(ActivityDescription::suspiciousReason($auditLog) !== null, 404);

        if ($auditLog->alert_sent_at !== null) {
            return back()->with('error', 'Peringatan untuk aktivitas ini sudah pernah dikirim.');
        }

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
        ]);
        $recipientId = $auditLog->details['target_user_id'] ?? $auditLog->user_id;
        abort_unless($recipientId, 404);
        $recipient = User::findOrFail($recipientId);
        $reason = ActivityDescription::suspiciousReason($auditLog) ?? 'Aktivitas memerlukan pemeriksaan';
        $auditLog->setRelation('targetUser', $auditLog->action === 'security.login_failed' ? $recipient : null);
        $activityDescription = ActivityDescription::forLog($auditLog);
        $adminNote = trim($validated['message'] ?? '');
        $message = "Mohon periksa aktivitas berikut: {$activityDescription} Alasan: {$reason}. ";
        $message .= $adminNote !== '' ? "Catatan admin: {$adminNote} " : '';
        $message .= 'Jika Anda tidak melakukan aktivitas ini, segera ubah kata sandi dan hubungi administrator.';

        $sender = $request->user();
        $alertSent = DB::transaction(function () use ($auditLog, $message, $recipient, $reason, $sender): bool {
            $lockedLog = AuditLog::query()->lockForUpdate()->findOrFail($auditLog->id);

            if ($lockedLog->alert_sent_at !== null) {
                return false;
            }

            $recipient->notify(new ActivityWarningNotification(
                activityLogId: $lockedLog->id,
                message: $message,
                senderName: $sender->name,
                reason: $reason,
            ));

            $lockedLog->forceFill([
                'alert_sent_at' => now(),
                'alert_sent_by' => $sender->id,
            ])->save();

            AuditLogger::log(
                action: 'security.alert_sent',
                description: "Kasubbag mengirim peringatan aktivitas kepada {$recipient->name}.",
                resource: $lockedLog,
                details: [
                    'recipient_user_id' => $recipient->id,
                    'activity_log_id' => $lockedLog->id,
                    'reason' => $reason,
                ],
            );

            return true;
        });

        if (! $alertSent) {
            return back()->with('error', 'Peringatan untuk aktivitas ini sudah pernah dikirim.');
        }

        return back()->with('status', "Peringatan berhasil dikirim ke {$recipient->name}.");
    }
}
