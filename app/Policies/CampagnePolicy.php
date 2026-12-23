<?php

namespace App\Policies;

use App\Models\Campagne;
use App\Models\User;
use App\Services\PatientAccessService;

class CampagnePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme', 'badiene-gox']);
    }

    public function view(User $user, Campagne $campagne): bool
    {
        return app(PatientAccessService::class)
            ->accessibleCampagnes($user)
            ->whereKey($campagne->getKey())
            ->exists();
    }

    public function create(User $user): bool
    {
        return app(PatientAccessService::class)->canCreateCampagne($user);
    }

    public function update(User $user, Campagne $campagne): bool
    {
        return app(PatientAccessService::class)->canManageCampagne($user, $campagne);
    }

    /** Campaign visibility and archival states are not modeled. */
    public function delete(User $user, Campagne $campagne): bool
    {
        return false;
    }
}
