<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\BannedEmailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * An address that may not be invited or registered, because its owner was removed for abuse. Only a keyed hash
 * of the address is kept, with no name or content, and the entry expires.
 *
 * @property string $email_hash
 * @property string $reason
 * @property int|null $invited_by
 * @property Carbon $created_at
 */
#[Fillable(['email_hash', 'reason', 'invited_by'])]
class BannedEmail extends Model
{
    /** @use HasFactory<BannedEmailFactory> */
    use HasFactory, MassPrunable;

    /**
     * Letter case and `+tag` variants reach the same mailbox, so they share a hash.
     */
    public static function hashFor(string $email): string
    {
        $email = Str::lower(trim($email));
        $local = Str::before(Str::beforeLast($email, '@'), '+');

        return hash_hmac('sha256', $local.'@'.Str::afterLast($email, '@'), (string) config('moderation.blocklist_key'));
    }

    public static function isBanned(string $email): bool
    {
        return self::query()->current()->where('email_hash', self::hashFor($email))->exists();
    }

    /**
     * An entry that is still current keeps its original date, so banning again does not extend it.
     */
    public static function ban(User $user, string $reason): void
    {
        $hash = self::hashFor($user->email);

        if (self::query()->current()->where('email_hash', $hash)->exists()) {
            return;
        }

        self::query()->where('email_hash', $hash)->delete();

        self::query()->create([
            'email_hash' => $hash,
            'reason' => Str::limit($reason, 250),
            'invited_by' => $user->inviterId(),
        ]);
    }

    public static function lift(string $email): void
    {
        self::query()->where('email_hash', self::hashFor($email))->delete();
    }

    /** @param Builder<BannedEmail> $query */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->where('created_at', '>', now()->subYears((int) config('moderation.ban_retention_years')));
    }

    /**
     * Expired entries are deleted by the scheduled `model:prune`.
     *
     * @return Builder<BannedEmail>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<=', now()->subYears((int) config('moderation.ban_retention_years')));
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
