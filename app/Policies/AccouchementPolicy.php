<?php

namespace App\Policies;

use App\Models\Accouchement;
use App\Models\Grossesse;
use App\Models\User;
use App\Services\PatientAccessService;

class AccouchementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme', 'patiente']);
    }

    public function view(User $user, Accouchement $accouchement): bool
    {
        return app(PatientAccessService::class)
            ->accessibleAccouchements($user)
            ->whereKey($accouchement->getKey())
            ->exists();
    }

    public function create(User $user, ?Grossesse $grossesse = null): bool
    {
        return app(PatientAccessService::class)->canCreateAccouchement($user, $grossesse);
    }

    public function update(User $user, Accouchement $accouchement): bool
    {
        return app(PatientAccessService::class)->canManageAccouchement($user, $accouchement);
    }

    /** Accouchement deletion would cascade to child and associated health data. */
    public function delete(User $user, Accouchement $accouchement): bool
    {
        return false;
    }
}
