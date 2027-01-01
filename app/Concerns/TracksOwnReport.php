<?php

namespace App\Concerns;

use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Adds `has_reported`: whether this member reported the item. Who else did is never exposed.
 */
trait TracksOwnReport
{
    /** @param Builder<static> $query */
    #[Scope]
    protected function withOwnReport(Builder $query, ?User $user): void
    {
        if ($user !== null) {
            $query->withExists(self::ownReport($user));
        }
    }

    public function loadOwnReport(?User $user): static
    {
        if ($user !== null) {
            $this->loadExists(self::ownReport($user));
        }

        return $this;
    }

    /** @return array<string, Closure> */
    private static function ownReport(User $user): array
    {
        return ['flags as has_reported' => fn (Builder $query) => $query->where('user_id', $user->id)];
    }
}
