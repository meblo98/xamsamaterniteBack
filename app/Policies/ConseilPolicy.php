<?php

namespace App\Policies;

use App\Models\Conseil;
use App\Models\Grossesse;
use App\Models\User;
use App\Services\PatientAccessService;

class ConseilPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme']);
    }

    public function view(User $user, Conseil $conseil): bool
    {
        return app(PatientAccessService::class)
            ->accessibleConseils($user)
            ->whereKey($conseil->getKey())
            ->exists();
    }

    public function create(User $user, ?Grossesse $grossesse = null): bool
    {
        return app(PatientAccessService::class)->canCreateConseil($user, $grossesse);
    }

    public function update(User $user, Conseil $conseil): bool
    {
        return app(PatientAccessService::class)->canManageConseil($user, $conseil);
    }

    /** No approved correction or deletion workflow exists for health advice. */
    public function delete(User $user, Conseil $conseil): bool
    {
        return false;
    }
}
