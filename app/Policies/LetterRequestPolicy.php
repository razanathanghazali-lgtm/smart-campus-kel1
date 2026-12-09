<?php

namespace App\Policies;

use App\Models\LetterRequest;
use App\Models\User;
use App\Support\Roles;

class LetterRequestPolicy
{
    public function view(User $user, LetterRequest $letter): bool
    {
        return $letter->user_id === $user->id || $user->hasRole(...Roles::letterProcessors());
    }

    public function download(User $user, LetterRequest $letter): bool
    {
        return $letter->user_id === $user->id || $user->hasRole(...Roles::letterProcessors());
    }

    public function process(User $user, LetterRequest $letter): bool
    {
        return $user->hasRole(...Roles::letterProcessors());
    }
}
