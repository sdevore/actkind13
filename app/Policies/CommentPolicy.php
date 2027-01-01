<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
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
    public function view(User $user, Comment $comment): bool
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
     * Determine whether the user can update the model.
     */
    public function update(User $user, Comment $comment): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        if ($user->id === $comment->user_id || $user->can('edit comments')) {
            return true;
        }

        return false;
    }

    /**
     * Every signed-in member may report someone else's comment.
     */
    public function flag(User $user, Comment $comment): bool|Response
    {
        if ($message = $user->restrictionMessage()) {
            return Response::deny($message);
        }

        return $user->id !== $comment->user_id;
    }

    /**
     * Hide an item from members, or bring it back.
     */
    public function moderate(User $user, Comment $comment): bool
    {
        return $user->isModerator();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Comment $comment): bool
    {
        if ($user->id === $comment->user_id || $user->can('delete comments')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Comment $comment): bool
    {
        if ($user->id === $comment->user_id || $user->can('restore comments')) {
            return true;
        }

        return false;
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore comments');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Comment $comment): bool
    {
        if ($user->id === $comment->user_id || $user->can('delete comments')) {
            return true;
        }

        return false;
    }
}
