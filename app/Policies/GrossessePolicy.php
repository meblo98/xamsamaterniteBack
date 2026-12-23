<?php

namespace App\Policies;

use App\Models\Grossesse;
use App\Models\User;
use App\Services\PatientAccessService;

class GrossessePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme', 'badiene-gox', 'patiente']);
    }

    public function view(User $user, Grossesse $grossesse): bool
    {
        return app(PatientAccessService::class)->canViewPregnancy($user, $grossesse);
    }

    public function create(User $user): bool
    {
        return app(PatientAccessService::class)->canCreatePatient($user);
    }

    public function update(User $user, Grossesse $grossesse): bool
    {
        return app(PatientAccessService::class)->canManagePregnancy($user, $grossesse);
    }

    public function delete(User $user, Grossesse $grossesse): bool
    {
        return false;
    }
}
