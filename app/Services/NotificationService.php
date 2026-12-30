<?php

namespace App\Services;

use App\Models\AppNotification;

class NotificationService
{
    public static function notify(
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        string $severity = 'info',
        ?int $branchId = null,
        ?int $userId = null,
    ): AppNotification {
        return AppNotification::create([
            'user_id' => $userId,
            'branch_id' => $branchId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'severity' => $severity,
        ]);
    }
}
