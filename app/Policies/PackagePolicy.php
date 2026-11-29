<?php

namespace App\Policies;

use App\Models\Package;
use App\Models\User;

class PackagePolicy
{
    public function browse(User $user): bool
    {
        return $user->isClient();
    }

    public function viewAny(User $user): bool
    {
        return $user->isPhotographer();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Package $package): bool
    {
        return $user->isPhotographer() && (int) $package->photographer_id === (int) $user->id;
    }

    public function update(User $user, Package $package): bool
    {
        return $this->view($user, $package);
    }
}
