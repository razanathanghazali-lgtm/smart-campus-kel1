<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;
use App\Support\Roles;

class AnnouncementPolicy
{
    public function manage(User $user, ?Announcement $announcement = null): bool
    {
        return $user->hasRole(...Roles::announcementManagers());
    }
}
