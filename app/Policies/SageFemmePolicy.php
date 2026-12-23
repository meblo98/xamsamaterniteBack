<?php

namespace App\Policies;

use App\Models\SageFemme;
use App\Models\User;

class SageFemmePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, SageFemme $sageFemme): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('sage-femme')
                && (int) ($user->sageFemme?->getKey() ?? 0) === (int) $sageFemme->getKey());
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, SageFemme $sageFemme): bool
    {
        return $user->hasRole('admin');
    }

    public function archive(User $user, SageFemme $sageFemme): bool
    {
        return $user->hasRole('admin');
    }

    /** Deleting a midwife cascades to patient groups and care records. */
    public function delete(User $user, SageFemme $sageFemme): bool
    {
        return false;
    }
}
