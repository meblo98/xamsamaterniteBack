<?php

namespace App\Policies;

use App\Models\Enfant;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\PatientAccessService;

class VaccinationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme']);
    }

    public function view(User $user, Vaccination $vaccination): bool
    {
        return app(PatientAccessService::class)->canViewVaccination($user, $vaccination);
    }

    public function create(User $user, ?Enfant $enfant = null): bool
    {
        return app(PatientAccessService::class)->canCreateVaccination($user, $enfant);
    }

    public function update(User $user, Vaccination $vaccination): bool
    {
        return app(PatientAccessService::class)->canManageVaccination($user, $vaccination);
    }

    /** Retain the record history; there is no approved deletion workflow. */
    public function delete(User $user, Vaccination $vaccination): bool
    {
        return false;
    }
}
