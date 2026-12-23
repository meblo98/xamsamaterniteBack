<?php

namespace App\Services;

use App\Models\BadienGox;
use App\Models\Grossesse;
use App\Models\Patiente;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PatientAccessService
{
    public function accessiblePatients(User $user): Builder
    {
        $query = Patiente::query();

        if ($user->hasRole('admin')) {
            return $query;
        }

        if ($user->hasRole('sage-femme')) {
            $sageFemmeId = $user->sageFemme?->getKey();

            return $sageFemmeId
                ? $query->where('sage_femme_id', $sageFemmeId)
                : $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('badiene-gox')) {
            $badieneGoxId = $user->badienGox?->getKey();

            return $badieneGoxId
                ? $query->where('badien_gox_id', $badieneGoxId)
                : $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('patiente')) {
            return $query->where('user_id', $user->getKey());
        }

        return $query->whereRaw('1 = 0');
    }

    public function accessiblePregnancies(User $user): Builder
    {
        return Grossesse::query()->whereIn(
            'patiente_id',
            $this->accessiblePatients($user)->select('patientes.id'),
        );
    }

    public function canViewPatient(User $user, Patiente $patiente): bool
    {
        return $this->accessiblePatients($user)
            ->whereKey($patiente->getKey())
            ->exists();
    }

    public function canManagePatient(User $user, Patiente $patiente): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && (int) $user->sageFemme->getKey() === (int) $patiente->sage_femme_id;
    }

    public function canCreatePatient(User $user): bool
    {
        return $user->hasRole('sage-femme') && $user->sageFemme !== null;
    }

    public function canViewBadieneGroup(User $user, int $badieneGoxId): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('badiene-gox')) {
            return (int) ($user->badienGox?->getKey() ?? 0) === $badieneGoxId;
        }

        if (!$user->hasRole('sage-femme') || !$user->sageFemme) {
            return false;
        }

        return BadienGox::query()
            ->whereKey($badieneGoxId)
            ->where('sage_femme_id', $user->sageFemme->getKey())
            ->exists();
    }

    public function canAssignBadiene(User $user, ?int $badieneGoxId): bool
    {
        if ($badieneGoxId === null || $user->hasRole('admin')) {
            return true;
        }

        if (!$user->hasRole('sage-femme') || !$user->sageFemme) {
            return false;
        }

        return BadienGox::query()
            ->whereKey($badieneGoxId)
            ->where('sage_femme_id', $user->sageFemme->getKey())
            ->exists();
    }

    public function canViewPregnancy(User $user, Grossesse $grossesse): bool
    {
        return $grossesse->patiente !== null
            && $this->canViewPatient($user, $grossesse->patiente);
    }

    public function canManagePregnancy(User $user, Grossesse $grossesse): bool
    {
        return $grossesse->patiente !== null
            && $this->canManagePatient($user, $grossesse->patiente);
    }
}
