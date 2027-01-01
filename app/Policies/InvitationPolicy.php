<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InvitationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view invitations');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Invitation $invitation): bool
    {
        return $user->id === $invitation->user_id || $user->id === $invitation->joined_id || $user->can('view invitations');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        if ($user->invites_revoked_at !== null) {
            return Response::deny(__('You can no longer send invitations. To appeal, email :email.', ['email' => config('moderation.appeal_email')]));
        }

        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Invitation $invitation): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        if ($user->invites_revoked_at !== null) {
            return Response::deny(__('You can no longer send invitations. To appeal, email :email.', ['email' => config('moderation.appeal_email')]));
        }

        if ($user->id === $invitation->user_id || $user->can('edit invitations')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->id === $invitation->user_id || $user->can('delete invitations') ? true : false;

    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Invitation $invitation): bool
    {
        if ($user->id === $invitation->user_id || $user->can('restore invitations')) {
            return true;
        }

        return false;
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore invitations');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Invitation $invitation): bool
    {
        if ($user->id === $invitation->user_id || $user->can('delete invitations')) {
            return true;
        }

        return false;
    }
}
