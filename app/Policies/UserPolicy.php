<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->managesUsers($user);
    }

    public function view(User $user, User $model): bool
    {
        return $this->managesUsers($user);
    }

    public function create(User $user): bool
    {
        return $this->managesUsers($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->managesUsers($user);
    }

    /**
     * Deleting erases a member's posts and the reports about them, so a member with a moderation record can
     * only be closed.
     */
    public function delete(User $user, User $model): bool
    {
        return $this->managesUsers($user)
            && ! $model->isClosed()
            && $model->suspended_at === null
            && ! $model->reportsReceived()->withTrashed()->exists();
    }

    /**
     * Staff may only act on people ranked below them. A permanent suspension takes an administrator.
     */
    public function suspend(User $user, User $model): bool
    {
        return $user->isModerator()
            && $user->staffRank() > $model->staffRank()
            && (! $model->isSuspendedPermanently() || $this->managesUsers($user));
    }

    public function suspendPermanently(User $user, User $model): bool
    {
        return $this->managesUsers($user) && $this->suspend($user, $model);
    }

    public function close(User $user, User $model): bool
    {
        return $this->managesUsers($user) && $user->staffRank() > $model->staffRank();
    }

    public function deleteAny(User $user): bool
    {
        return $this->managesUsers($user);
    }

    public function emailAny(User $user): bool
    {
        return $this->managesUsers($user);
    }

    private function managesUsers(User $user): bool
    {
        return $user->hasRole(['administrator', 'super-admin']);
    }
}
