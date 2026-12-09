<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Write one activity log row. Call inside the same DB transaction (BR-07, NFR-7).
     */
    public function log(
        string $action,
        Model $model,
        ?string $oldStatus = null,
        ?string $newStatus = null,
        ?User $actor = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'reference_table' => $model->getTable(),
            'reference_id' => $model->getKey(),
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ]);
    }
}
