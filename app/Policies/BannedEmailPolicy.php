<?php

namespace App\Policies;

use App\Models\BannedEmail;
use App\Models\User;

/**
 * Administrators view and remove entries. Nobody writes them by hand.
 */
class BannedEmailPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['administrator', 'super-admin']);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, BannedEmail $bannedEmail): bool
    {
        return false;
    }

    public function delete(User $user, BannedEmail $bannedEmail): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }
}
