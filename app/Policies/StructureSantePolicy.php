<?php

namespace App\Policies;

use App\Models\StructureSante;
use App\Models\User;

class StructureSantePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme']);
    }

    public function view(User $user, StructureSante $structureSante): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('sage-femme')
                && (int) ($user->sageFemme?->structure_sante_id ?? 0) === (int) $structureSante->getKey());
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, StructureSante $structureSante): bool
    {
        return $user->hasRole('admin');
    }

    /** Deleting a structure cascades to midwife profiles and care records. */
    public function delete(User $user, StructureSante $structureSante): bool
    {
        return false;
    }
}
