<?php

namespace App\Policies;

use App\Models\Accouchement;
use App\Models\Enfant;
use App\Models\User;
use App\Services\PatientAccessService;

class EnfantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme', 'patiente']);
    }

    public function view(User $user, Enfant $enfant): bool
    {
        return app(PatientAccessService::class)->canViewChild($user, $enfant);
    }

    public function create(User $user, ?Accouchement $accouchement = null): bool
    {
        return app(PatientAccessService::class)->canCreateChild($user, $accouchement);
    }

    public function update(User $user, Enfant $enfant): bool
    {
        return app(PatientAccessService::class)->canManageChild($user, $enfant);
    }

    /** Deleting a child would cascade to its vaccination record history. */
    public function delete(User $user, Enfant $enfant): bool
    {
        return false;
    }
}
