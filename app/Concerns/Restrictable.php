<?php

namespace App\Concerns;

use App\Enums\FlagOutcome;
use App\Enums\StaffRole;
use App\Models\Act;
use App\Models\BannedEmail;
use App\Models\Comment;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AccountClosed;
use App\Notifications\AccountSuspended;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The consequences a member can face: suspension stops them posting, closure also stops them signing in.
 * Neither deletes anything, so the evidence and the appeal route both survive.
 */
trait Restrictable
{
    /**
     * Marks what closing an account hid, so that reopening restores exactly that.
     */
    public const string HIDDEN_BY_CLOSURE = 'The account that posted this has been closed.';

    public function initializeRestrictable(): void
    {
        $this->mergeCasts(['suspended_at' => 'datetime', 'suspended_until' => 'datetime', 'closed_at' => 'datetime', 'invites_revoked_at' => 'datetime']);
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null && ($this->suspended_until === null || $this->suspended_until->isFuture());
    }

    public function isSuspendedPermanently(): bool
    {
        return $this->suspended_at !== null && $this->suspended_until === null;
    }

    /**
     * Whether deleting this account would destroy evidence: it has been reported, suspended or closed.
     */
    public function hasModerationRecord(): bool
    {
        return $this->isClosed()
            || $this->suspended_at !== null
            || $this->reportsReceived()->withTrashed()->exists();
    }

    /**
     * Whether their address belongs on the blocklist if the account goes.
     */
    public function wasRemovedForAbuse(): bool
    {
        return $this->isClosed()
            || $this->suspended_at !== null
            || $this->reportsReceived()->withTrashed()->where('outcome', FlagOutcome::HIDDEN)->exists();
    }

    public function inviterId(): ?int
    {
        return Invitation::withTrashed()->where('joined_id', $this->id)->value('user_id');
    }

    public function revokeInvites(): void
    {
        $this->forceFill(['invites_revoked_at' => now()])->save();
    }

    public function restoreInvites(): void
    {
        $this->forceFill(['invites_revoked_at' => null])->save();
    }

    /**
     * What to tell a member who may not post, or null when they may.
     */
    public function restrictionMessage(): ?string
    {
        $appeal = __('To appeal, email :email.', ['email' => config('moderation.appeal_email')]);

        if ($this->isClosed()) {
            return __('Your account has been closed: :reason', ['reason' => Str::finish((string) $this->closed_reason, '.')]).' '.$appeal;
        }

        if (! $this->isSuspended()) {
            return null;
        }

        $reason = Str::finish((string) $this->suspension_reason, '.');

        $message = $this->suspended_until === null
            ? __('You can no longer post: :reason', ['reason' => $reason])
            : __('You cannot post until :date: :reason', [
                'date' => $this->suspended_until->format('j F Y \a\t H:i T'),
                'reason' => $reason,
            ]);

        return $message.' '.$appeal;
    }

    /**
     * Members rank lowest, then each staff role in turn.
     */
    public function staffRank(): int
    {
        foreach (array_reverse(StaffRole::cases(), preserve_keys: true) as $position => $role) {
            if ($this->hasRole($role->value)) {
                return $position + 1;
            }
        }

        return 0;
    }

    /**
     * @param  CarbonInterface|null  $until  null suspends permanently
     */
    public function suspend(User $by, ?CarbonInterface $until, string $reason): void
    {
        $this->forceFill([
            'suspended_at' => now(),
            'suspended_until' => $until,
            'suspension_reason' => $reason,
            'suspended_by' => $by->id,
        ])->save();

        $this->notify(new AccountSuspended($this->restrictionMessage() ?? $reason));
    }

    public function liftSuspension(): void
    {
        $this->forceFill([
            'suspended_at' => null,
            'suspended_until' => null,
            'suspension_reason' => null,
            'suspended_by' => null,
        ])->save();
    }

    public function close(User $by, string $reason, bool $hidePosts = false): void
    {
        DB::transaction(function () use ($by, $reason, $hidePosts): void {
            $this->forceFill([
                'closed_at' => now(),
                'closed_reason' => $reason,
                'closed_by' => $by->id,
                'remember_token' => Str::random(60),
            ])->save();

            $this->tokens()->delete();

            BannedEmail::ban($this, $reason);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $this->id)->delete();
            }

            if ($hidePosts) {
                $hidden = ['hidden_at' => now(), 'hidden_by' => $by->id, 'hidden_reason' => self::HIDDEN_BY_CLOSURE];

                Act::query()->where('user_id', $this->id)->whereNull('hidden_at')->update($hidden);
                Comment::query()->where('user_id', $this->id)->whereNull('hidden_at')->update($hidden);
            }
        });

        $this->notify(new AccountClosed($this->restrictionMessage() ?? $reason));
    }

    public function reopen(): void
    {
        DB::transaction(function (): void {
            $this->forceFill(['closed_at' => null, 'closed_reason' => null, 'closed_by' => null])->save();

            BannedEmail::lift($this->email);

            $visible = ['hidden_at' => null, 'hidden_by' => null, 'hidden_reason' => null];

            Act::query()->where('user_id', $this->id)->where('hidden_reason', self::HIDDEN_BY_CLOSURE)->update($visible);
            Comment::query()->where('user_id', $this->id)->where('hidden_reason', self::HIDDEN_BY_CLOSURE)->update($visible);
        });
    }
}
