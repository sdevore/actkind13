<?php

namespace App\Models;

use App\Concerns\Hideable;
use App\Concerns\TracksOwnReport;
use App\Enums\ActType;
use App\Enums\FlagReason;
use App\Notifications\ActAppreciated;
use App\Notifications\ActCommented;
use Carbon\Carbon;
use Database\Factories\ActFactory;
use Exception;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\UnauthorizedException;

/**
 * @property int $id
 * @property string $title
 * @property string $description
 * @property ActType $type
 * @property int $user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon $deleted_at
 * @property Carbon|null $hidden_at
 * @property int|null $hidden_by
 * @property string|null $hidden_reason
 * @property int|null $unhidden_after_flag_id
 */
class Act extends Model
{
    /** @use HasFactory<ActFactory> */
    use HasFactory, Hideable, SoftDeletes, TracksOwnReport;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'type',
        'user_id',

    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'type' => ActType::class,
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function comment(User $user, string $body): Comment
    {
        $comment = new Comment([
            'body' => $body,
            'user_id' => $user->id,
        ]);
        $this->comments()->save($comment);

        $this->user->notify(new ActCommented($comment));

        return $comment;
    }

    /** @return MorphMany<Appreciate, $this> */
    public function appreciates(): MorphMany
    {
        return $this->morphMany(Appreciate::class, 'appreciable');
    }

    /**
     * @throws Exception
     */
    public function appreciate(User $user): bool
    {
        if ($this->user_id === $user->id) {
            throw new Exception('You cannot appreciate your own act');
        }
        $appreciation = $this->appreciates()->firstOrNew(
            ['user_id' => $user->id]
        );
        if (! $appreciation->exists) {
            $appreciation->save();
            $this->user->notify(new ActAppreciated($appreciation));

            return true;
        }

        return false;
    }

    /** @param Builder<Act> $query */
    #[Scope]
    protected function withEngagementCounts(Builder $query, ?User $viewer = null): void
    {
        $query->withCount(self::engagementCounts($viewer));
    }

    /**
     * Counts shown beside an act. Hidden comments do not count, nor do comments by members the viewer blocked.
     *
     * @return array<int|string, mixed>
     */
    public static function engagementCounts(?User $viewer = null): array
    {
        return [
            'appreciates',
            'comments' => fn (Builder $query) => $query->whereNull('hidden_at')->scopes(['withoutBlocked' => [$viewer]]),
        ];
    }

    /** @param Builder<Act> $query */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /** @return MorphMany<Flag, $this> */
    public function flags(): MorphMany
    {
        return $this->morphMany(Flag::class, 'flaggable');
    }

    public function flag(User $user, ?string $reason = null, FlagReason $category = FlagReason::OTHER): Flag|false
    {
        if (! $user->can('flag', $this)) {
            throw new UnauthorizedException('You are not authorized to flag acts');
        }
        $flag = $this->flags()->firstOrNew([
            'user_id' => $user->id,
            'flagged_user_id' => $this->user_id,
        ]);
        if (! $flag->id) {
            $flag->reason = $reason;
            $flag->category = $category;
            $flag->save();
            $flag->alertModerators();
            $this->hideIfReported($flag);

            return $flag;
        }

        return false;
    }

    protected static function boot()
    {
        parent::boot();

        static::deleted(function (Act $act) {
            foreach ($act->comments as $comment) {
                $comment->delete();
            }

            foreach ($act->appreciates as $appreciate) {
                $appreciate->delete();
            }

            foreach ($act->flags as $flag) {
                $flag->delete();
            }
        });

        static::restoring(function (Act $act) {
            $act->comments()
                ->onlyTrashed()
                ->where('deleted_at', '>=', $act->deleted_at)
                ->each(fn (Comment $comment) => $comment->restore());

            $act->appreciates()->onlyTrashed()->where('deleted_at', '>=', $act->deleted_at)->restore();
            $act->flags()->onlyTrashed()->where('deleted_at', '>=', $act->deleted_at)->restore();
        });
    }
}
