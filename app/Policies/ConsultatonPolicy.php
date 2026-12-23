<?php

namespace App\Policies;

use App\Models\Consultaton;
use App\Models\RendezVous;
use App\Models\User;
use App\Services\PatientAccessService;

class ConsultatonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme']);
    }

    public function view(User $user, Consultaton $consultation): bool
    {
        return app(PatientAccessService::class)->canViewConsultation($user, $consultation);
    }

    public function create(User $user, ?RendezVous $rendezVous = null): bool
    {
        return app(PatientAccessService::class)->canCreateConsultation($user, $rendezVous);
    }

    public function update(User $user, Consultaton $consultation): bool
    {
        return app(PatientAccessService::class)->canManageConsultation($user, $consultation);
    }

    /** No approved consultation deletion or record-correction workflow exists. */
    public function delete(User $user, Consultaton $consultation): bool
    {
        return false;
    }
}
