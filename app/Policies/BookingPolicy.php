<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\Support\Roles;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id || $user->hasRole(...Roles::facilityManagers());
    }

    public function create(User $user): bool
    {
        return $user->isServiceUser();
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id || $user->hasRole(...Roles::facilityManagers());
    }

    public function manage(User $user, Booking $booking): bool
    {
        return $user->hasRole(...Roles::facilityManagers());
    }
}
