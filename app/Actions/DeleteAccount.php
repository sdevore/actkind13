<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\AccountDeleted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * A member deleting themselves, from the website or the API.
 */
class DeleteAccount
{
    /**
     * @param  bool  $keepPosts  keep their acts, comments and appreciations, without their name
     */
    public function __invoke(User $user, bool $keepPosts = false): void
    {
        $email = $user->email;

        DB::transaction(fn () => $keepPosts ? $user->anonymise() : $user->delete());

        Notification::route('mail', $email)->notify(new AccountDeleted($keepPosts));
    }
}
