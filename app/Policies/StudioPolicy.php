<?php

namespace App\Policies;

use App\Models\Studio;
use App\Models\User;

class StudioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhotographer();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Studio $studio): bool
    {
        return $user->isPhotographer() && (int) $studio->photographer_id === (int) $user->id;
    }

    public function update(User $user, Studio $studio): bool
    {
        return $this->view($user, $studio);
    }
}
