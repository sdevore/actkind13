<?php

namespace App\Policies;

use App\Models\Act;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ActPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Act $act): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        return true;
    }

    /**
     * Members the author has blocked cannot comment. The refusal does not say why.
     */
    public function comment(User $user, Act $act): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        return $act->user->hasBlocked($user) ? Response::deny(__('You cannot comment on this act.')) : true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Act $act): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        if ($user->id === $act->user_id || $user->can('edit acts')) {
            return true;
        }

        return false;
    }

    /**
     * Every signed-in member may report someone else's act.
     */
    public function flag(User $user, Act $act): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        return $user->id !== $act->user_id;
    }

    /**
     * Hide an item from members, or bring it back.
     */
    public function moderate(User $user, Act $act): bool
    {
        return $user->isModerator();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Act $act): bool
    {
        if ($user->id === $act->user_id || $user->can('delete acts')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Act $act): bool
    {
        if ($user->id === $act->user_id || $user->can('restore acts')) {
            return true;
        }

        return false;
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore acts');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Act $act): bool
    {
        if ($user->id === $act->user_id || $user->can('delete acts')) {
            return true;
        }

        return false;
    }
}
