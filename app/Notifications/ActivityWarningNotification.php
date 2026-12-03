<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ActivityWarningNotification extends Notification
{
    public function __construct(
        public int $activityLogId,
        public string $message,
        public string $senderName,
        public string $reason,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'activity-warning';
    }

    /**
     * @return array<string, int|string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Peringatan aktivitas akun',
            'message' => $this->message,
            'reason' => $this->reason,
            'activity_log_id' => $this->activityLogId,
            'sender_name' => $this->senderName,
        ];
    }
}
