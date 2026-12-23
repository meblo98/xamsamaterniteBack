<?php

namespace App\Policies;

use App\Models\BadienGox;
use App\Models\User;
use App\Services\PatientAccessService;

class BadienGoxPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'sage-femme', 'badiene-gox']);
    }

    public function view(User $user, BadienGox $badienGox): bool
    {
        return app(PatientAccessService::class)
            ->accessibleBadienGoxes($user)
            ->whereKey($badienGox->getKey())
            ->exists();
    }

    public function create(User $user): bool
    {
        return app(PatientAccessService::class)->canCreateBadieneGox($user);
    }

    public function update(User $user, BadienGox $badienGox): bool
    {
        return app(PatientAccessService::class)->canManageBadieneGox($user, $badienGox);
    }

    /** Staff removal would cascade through the assigned patient group. */
    public function delete(User $user, BadienGox $badienGox): bool
    {
        return false;
    }
}
