<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visite;

/** The visits table and its ownership rules are absent; fail closed. */
class VisitePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Visite $visite): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Visite $visite): bool
    {
        return false;
    }

    public function delete(User $user, Visite $visite): bool
    {
        return false;
    }
}
