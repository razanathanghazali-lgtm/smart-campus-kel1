<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Create exactly one notification. Call inside the same DB transaction
     * as the status change (BR-07, FR-T1, G2). No queue worker is used.
     */
    public function notify(
        User $user,
        string $type,
        string $title,
        string $message,
        ?string $referenceTable = null,
        ?int $referenceId = null,
    ): Notification {
        return Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reference_table' => $referenceTable,
            'reference_id' => $referenceId,
            'is_read' => false,
        ]);
    }
}
