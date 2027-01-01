<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A member stops seeing what the people they block post, and those people cannot comment on or appreciate
 * their acts. The blocked member is never told.
 */
trait BlocksMembers
{
    /** @return BelongsToMany<User, $this> */
    public function blockedMembers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    public function hasBlocked(User $member): bool
    {
        return $this->blockedMembers()->whereKey($member->id)->exists();
    }

    /**
     * @return bool false when the member was already blocked
     */
    public function block(User $member): bool
    {
        return $this->blockedMembers()->syncWithoutDetaching([$member->id])['attached'] !== [];
    }

    public function unblock(User $member): void
    {
        $this->blockedMembers()->detach($member->id);
    }
}
