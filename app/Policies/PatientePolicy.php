<?php

namespace App\Policies;

use App\Models\Patiente;
use App\Models\User;
use App\Services\PatientAccessService;

class PatientePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme', 'badiene-gox', 'patiente']);
    }

    public function view(User $user, Patiente $patiente): bool
    {
        return app(PatientAccessService::class)->canViewPatient($user, $patiente);
    }

    public function create(User $user): bool
    {
        return app(PatientAccessService::class)->canCreatePatient($user);
    }

    public function update(User $user, Patiente $patiente): bool
    {
        return app(PatientAccessService::class)->canManagePatient($user, $patiente);
    }

    public function delete(User $user, Patiente $patiente): bool
    {
        return app(PatientAccessService::class)->canManagePatient($user, $patiente);
    }

    public function archive(User $user, Patiente $patiente): bool
    {
        return app(PatientAccessService::class)->canManagePatient($user, $patiente);
    }
}
