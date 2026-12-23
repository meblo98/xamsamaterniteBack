<?php

namespace App\Policies;

use App\Models\Grossesse;
use App\Models\RendezVous;
use App\Models\User;
use App\Services\PatientAccessService;

class RendezVousPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme', 'patiente']);
    }

    public function view(User $user, RendezVous $rendezVous): bool
    {
        return app(PatientAccessService::class)
            ->accessibleRendezVous($user)
            ->whereKey($rendezVous->getKey())
            ->exists();
    }

    public function create(User $user, ?Grossesse $grossesse = null): bool
    {
        return app(PatientAccessService::class)->canCreateRendezVous($user, $grossesse);
    }

    public function update(User $user, RendezVous $rendezVous): bool
    {
        return app(PatientAccessService::class)->canManageRendezVous($user, $rendezVous);
    }

    public function delete(User $user, RendezVous $rendezVous): bool
    {
        return false;
    }
}
