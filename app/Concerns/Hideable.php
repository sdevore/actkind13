<?php

namespace App\Concerns;

use App\Enums\FlagOutcome;
use App\Models\Comment;
use App\Models\Flag;
use App\Models\User;
use App\Notifications\ContentHidden;
use App\Notifications\ReportReceived;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Str;

/**
 * Hiding takes an act or comment away from everyone but its author without deleting it. It is separate from
 * soft deletion so that authors cannot undo it by restoring the item.
 */
trait Hideable
{
    public function initializeHideable(): void
    {
        $this->mergeCasts(['hidden_at' => 'datetime']);
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * Whether this user may open the item directly. Moderators may, so they can review it in context.
     */
    public function isViewableBy(?User $user): bool
    {
        if ($user !== null && ($user->id === $this->user_id || $user->isModerator())) {
            return true;
        }

        if ($this->isHidden()) {
            return false;
        }

        return $user === null || ! $user->blockedMembers()->whereKey($this->user_id)->exists();
    }

    /**
     * What belongs in a list for this user: everything that is not hidden, plus their own, less what members
     * they have blocked posted.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $user): void
    {
        $query->where(function (Builder $query) use ($user) {
            $query->whereNull($query->qualifyColumn('hidden_at'));

            if ($user !== null) {
                $query->orWhere($query->qualifyColumn('user_id'), $user->id);
            }
        });

        $this->withoutBlocked($query, $user);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withoutBlocked(Builder $query, ?User $user): void
    {
        if ($user !== null) {
            $query->whereNotIn(
                $query->qualifyColumn('user_id'),
                fn (QueryBuilder $blocks) => $blocks->select('blocked_id')->from('blocks')->where('blocker_id', $user->id),
            );
        }
    }

    /**
     * @param  User|null  $by  null when the item was hidden automatically
     */
    public function hide(?User $by, string $reason): void
    {
        $this->forceFill(['hidden_at' => now(), 'hidden_by' => $by?->id, 'hidden_reason' => $reason])->save();
    }

    /**
     * Reports made up to now no longer count towards hiding the item again.
     */
    public function unhide(): void
    {
        $this->forceFill([
            'hidden_at' => null,
            'hidden_by' => null,
            'hidden_reason' => null,
            'unhidden_after_flag_id' => $this->flags()->withTrashed()->max('id'),
        ])->save();
    }

    public function upholdReports(User $moderator, string $reason, ?string $note = null): void
    {
        // News to the author unless a moderator already decided it. Hidden pending review is not yet decided.
        $isNews = ! $this->isHidden() || ($this->flags()->whereNull('reviewed_at')->exists()
            && ! $this->flags()->where('outcome', FlagOutcome::HIDDEN)->exists());

        $this->hide($moderator, $reason);
        $this->closeReports($moderator, FlagOutcome::HIDDEN, $note);

        if ($isNews) {
            $this->tellAuthorItIsHidden($reason);
        }
    }

    public function dismissReports(User $moderator, ?string $note = null): void
    {
        $this->unhide();
        $this->closeReports($moderator, FlagOutcome::DISMISSED, $note);
    }

    /**
     * A closed account has had its own email, so its items are not announced one by one.
     */
    private function tellAuthorItIsHidden(string $reason): void
    {
        $author = $this->user;

        if ($author === null || $author->isClosed()) {
            return;
        }

        $act = $this instanceof Comment ? $this->act : $this;

        $author->notify(new ContentHidden(
            kind: $this instanceof Comment ? 'comment' : 'act',
            excerpt: Str::limit(Str::squish($this instanceof Comment ? $this->body : $this->title), 80),
            reason: $reason,
            url: $act?->isViewableBy($author) ? route('acts.show', $act) : null,
        ));
    }

    private function closeReports(User $moderator, FlagOutcome $outcome, ?string $note): void
    {
        $this->flags()->whereNull('reviewed_at')->update([
            'outcome' => $outcome->value,
            'reviewed_at' => now(),
            'reviewed_by' => $moderator->id,
            'review_note' => $note,
        ]);
    }

    /**
     * A moderator's report hides an item at once. Members' reports hide it when enough of them agree.
     */
    public function hideIfReported(Flag $flag): void
    {
        if ($this->isHidden()) {
            return;
        }

        if ($flag->user->isModerator()) {
            $this->hide($flag->user, 'It was reported and is waiting for a moderator to review it.');

            return;
        }

        $reporters = $this->flags()->where('id', '>', $this->unhidden_after_flag_id ?? 0)->distinct()->count('user_id');

        if ($reporters < config('moderation.auto_hide_report_count')) {
            return;
        }

        $this->hide(null, 'It was reported and is waiting for a moderator to review it.');

        $flag->notifyModerators(new ReportReceived($flag, autoHidden: true));
    }
}
