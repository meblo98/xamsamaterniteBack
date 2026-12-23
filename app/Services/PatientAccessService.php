<?php

namespace App\Services;

use App\Models\BadienGox;
use App\Models\Accouchement;
use App\Models\Campagne;
use App\Models\Conseil;
use App\Models\Consultaton;
use App\Models\Enfant;
use App\Models\Grossesse;
use App\Models\Patiente;
use App\Models\RendezVous;
use App\Models\User;
use App\Models\Vaccination;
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

    public function accessibleBadienGoxes(User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return BadienGox::query();
        }

        if ($user->hasRole('sage-femme')) {
            $sageFemmeId = $user->sageFemme?->getKey();

            return $sageFemmeId
                ? BadienGox::query()->where('sage_femme_id', $sageFemmeId)
                : BadienGox::query()->whereRaw('1 = 0');
        }

        if ($user->hasRole('badiene-gox')) {
            return BadienGox::query()->where('user_id', $user->getKey());
        }

        return BadienGox::query()->whereRaw('1 = 0');
    }

    public function canCreateBadieneGox(User $user): bool
    {
        return $user->hasRole('sage-femme') && $user->sageFemme !== null;
    }

    public function canManageBadieneGox(User $user, BadienGox $badieneGox): bool
    {
        return $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && (int) $badieneGox->sage_femme_id === (int) $user->sageFemme->getKey()
            && $this->accessibleBadienGoxes($user)->whereKey($badieneGox->getKey())->exists();
    }

    public function accessiblePregnancies(User $user): Builder
    {
        return Grossesse::query()->whereIn(
            'patiente_id',
            $this->accessiblePatients($user)->select('patientes.id'),
        );
    }

    /**
     * Children are visible to administrators, assigned midwives, and the
     * mother whose patient record is linked through the pregnancy and delivery.
     * Badiène Gox access to child records has no documented business rule yet.
     */
    public function accessibleChildren(User $user): Builder
    {
        if (!$user->hasRole('admin')
            && !$user->hasRole('sage-femme')
            && !$user->hasRole('patiente')) {
            return Enfant::query()->whereRaw('1 = 0');
        }

        $query = Enfant::query()->whereHas('accouchement.grossesse', function ($query) use ($user) {
            $query->whereIn(
                'patiente_id',
                $this->accessiblePatients($user)->select('patientes.id'),
            );
        });

        if ($user->hasRole('sage-femme')) {
            if (!$user->sageFemme) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereHas('accouchement', fn ($delivery) => $delivery->where(
                'sage_femme_id',
                $user->sageFemme->getKey(),
            ));
        }

        return $query;
    }

    public function accessibleAccouchements(User $user): Builder
    {
        if (!$user->hasRole('admin')
            && !$user->hasRole('sage-femme')
            && !$user->hasRole('patiente')) {
            return Accouchement::query()->whereRaw('1 = 0');
        }

        $query = Accouchement::query()->whereIn(
            'grossesse_id',
            $this->accessiblePregnancies($user)->select('grossesses.id'),
        );

        if ($user->hasRole('sage-femme')) {
            if (!$user->sageFemme) {
                return $query->whereRaw('1 = 0');
            }

            $query->where('sage_femme_id', $user->sageFemme->getKey());
        }

        return $query;
    }

    public function canCreateAccouchement(User $user, ?Grossesse $grossesse): bool
    {
        if (!$grossesse || !$user->hasRole('sage-femme') || !$user->sageFemme) {
            return false;
        }

        return $this->accessiblePregnancies($user)
            ->whereKey($grossesse->getKey())
            ->exists()
            && !Accouchement::query()->where('grossesse_id', $grossesse->getKey())->exists();
    }

    public function canManageAccouchement(User $user, Accouchement $accouchement): bool
    {
        return $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && (int) $accouchement->sage_femme_id === (int) $user->sageFemme->getKey()
            && $this->accessibleAccouchements($user)
                ->whereKey($accouchement->getKey())
                ->exists();
    }

    public function accessibleRendezVous(User $user): Builder
    {
        if (!$user->hasRole('admin')
            && !$user->hasRole('sage-femme')
            && !$user->hasRole('patiente')) {
            return RendezVous::query()->whereRaw('1 = 0');
        }

        return RendezVous::query()->whereIn(
            'grossesse_id',
            $this->accessiblePregnancies($user)->select('grossesses.id'),
        );
    }

    public function canCreateRendezVous(User $user, ?Grossesse $grossesse): bool
    {
        return $grossesse !== null
            && $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && $this->accessiblePregnancies($user)
                ->whereKey($grossesse->getKey())
                ->exists();
    }

    public function canManageRendezVous(User $user, RendezVous $rendezVous): bool
    {
        return $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && $this->accessibleRendezVous($user)
                ->whereKey($rendezVous->getKey())
                ->exists();
    }

    public function accessibleConsultations(User $user): Builder
    {
        if (!$user->hasRole('admin') && !$user->hasRole('sage-femme')) {
            return Consultaton::query()->whereRaw('1 = 0');
        }

        $query = Consultaton::query()->whereIn(
            'rendez_vous_id',
            $this->accessibleRendezVous($user)->select('rendez_vouses.id'),
        );

        if ($user->hasRole('sage-femme')) {
            if (!$user->sageFemme) {
                return $query->whereRaw('1 = 0');
            }

            $query->where('sage_femme_id', $user->sageFemme->getKey());
        }

        return $query;
    }

    public function canCreateConsultation(User $user, ?RendezVous $rendezVous): bool
    {
        return $rendezVous !== null
            && $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && $this->accessibleRendezVous($user)
                ->whereKey($rendezVous->getKey())
                ->exists();
    }

    public function canViewConsultation(User $user, Consultaton $consultation): bool
    {
        return $this->accessibleConsultations($user)
            ->whereKey($consultation->getKey())
            ->exists();
    }

    public function canManageConsultation(User $user, Consultaton $consultation): bool
    {
        return $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && (int) $consultation->sage_femme_id === (int) $user->sageFemme->getKey()
            && $this->canViewConsultation($user, $consultation);
    }

    public function accessibleConseils(User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return Conseil::query();
        }

        if (!$user->hasRole('sage-femme') || !$user->sageFemme) {
            return Conseil::query()->whereRaw('1 = 0');
        }

        return Conseil::query()
            ->where('sage_femme_id', $user->sageFemme->getKey())
            ->whereIn(
                'grossesse_id',
                $this->accessiblePregnancies($user)->select('grossesses.id'),
            );
    }

    public function canCreateConseil(User $user, ?Grossesse $grossesse): bool
    {
        return $grossesse !== null
            && $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && $this->accessiblePregnancies($user)
                ->whereKey($grossesse->getKey())
                ->exists();
    }

    public function canManageConseil(User $user, Conseil $conseil): bool
    {
        return $user->hasRole('sage-femme')
            && $user->sageFemme !== null
            && (int) $conseil->sage_femme_id === (int) $user->sageFemme->getKey()
            && $this->accessibleConseils($user)->whereKey($conseil->getKey())->exists();
    }

    public function accessibleCampagnes(User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return Campagne::query();
        }

        if ($user->hasRole('badiene-gox') && $user->badienGox) {
            return Campagne::query()->where('badien_gox_id', $user->badienGox->getKey());
        }

        if ($user->hasRole('sage-femme') && $user->sageFemme) {
            return Campagne::query()->where('sage_femme_id', $user->sageFemme->getKey());
        }

        return Campagne::query()->whereRaw('1 = 0');
    }

    public function canCreateCampagne(User $user): bool
    {
        return $user->hasRole('badiene-gox') && $user->badienGox !== null;
    }

    public function canManageCampagne(User $user, Campagne $campagne): bool
    {
        return $user->hasRole('badiene-gox')
            && $user->badienGox !== null
            && (int) $campagne->badien_gox_id === (int) $user->badienGox->getKey()
            && $this->accessibleCampagnes($user)->whereKey($campagne->getKey())->exists();
    }

    public function accessibleDeliveries(User $user): Builder
    {
        if (!$user->hasRole('admin') && !$user->hasRole('sage-femme')) {
            return Accouchement::query()->whereRaw('1 = 0');
        }

        $query = Accouchement::query()->whereHas('grossesse', function ($pregnancies) use ($user) {
            $pregnancies->whereIn(
                'patiente_id',
                $this->accessiblePatients($user)->select('patientes.id'),
            );
        });

        if ($user->hasRole('sage-femme')) {
            if (!$user->sageFemme) {
                return $query->whereRaw('1 = 0');
            }

            $query->where('sage_femme_id', $user->sageFemme->getKey());
        }

        return $query;
    }

    /**
     * Vaccinations are clinical records. Until patient-facing and community
     * access is specified, only administrators and assigned midwives can read
     * them; write access is restricted further to the attending midwife.
     */
    public function accessibleVaccinations(User $user): Builder
    {
        if (!$user->hasRole('admin') && !$user->hasRole('sage-femme')) {
            return Vaccination::query()->whereRaw('1 = 0');
        }

        return Vaccination::query()->whereHas('enfant', function ($query) use ($user) {
            $query->whereIn(
                'enfants.id',
                $this->accessibleChildren($user)->select('enfants.id'),
            );
        });
    }

    public function canViewChild(User $user, Enfant $enfant): bool
    {
        return $this->accessibleChildren($user)
            ->whereKey($enfant->getKey())
            ->exists();
    }

    public function canCreateChild(User $user, ?Accouchement $accouchement): bool
    {
        if (!$accouchement || !$user->hasRole('sage-femme') || !$user->sageFemme) {
            return false;
        }

        return (int) $accouchement->sage_femme_id === (int) $user->sageFemme->getKey()
            && $this->accessiblePregnancies($user)
                ->whereKey($accouchement->grossesse_id)
                ->exists();
    }

    public function canManageChild(User $user, Enfant $enfant): bool
    {
        if (!$user->hasRole('sage-femme') || !$user->sageFemme) {
            return false;
        }

        return $this->accessibleChildren($user)
            ->whereKey($enfant->getKey())
            ->whereHas('accouchement', fn ($query) => $query->where(
                'sage_femme_id',
                $user->sageFemme->getKey(),
            ))
            ->exists();
    }

    public function canViewVaccination(User $user, Vaccination $vaccination): bool
    {
        return $this->accessibleVaccinations($user)
            ->whereKey($vaccination->getKey())
            ->exists();
    }

    public function canCreateVaccination(User $user, ?Enfant $enfant): bool
    {
        return $enfant !== null && $this->canManageChild($user, $enfant);
    }

    public function canManageVaccination(User $user, Vaccination $vaccination): bool
    {
        return $vaccination->enfant !== null
            && $this->canManageChild($user, $vaccination->enfant);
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
