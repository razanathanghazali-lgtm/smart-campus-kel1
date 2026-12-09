<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;
use App\Support\Roles;

class ComplaintPolicy
{
    public function view(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id === $user->id || $user->hasRole(...Roles::facilityManagers());
    }

    public function updateStatus(User $user, Complaint $complaint): bool
    {
        return $user->hasRole(...Roles::facilityManagers());
    }
}
