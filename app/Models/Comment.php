<?php

namespace App\Models;

use App\Concerns\Hideable;
use App\Concerns\TracksOwnReport;
use App\Enums\FlagReason;
use Carbon\Carbon;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\UnauthorizedException;

/**
 * @property int $id
 * @property string $body
 * @property int $user_id
 * @property int $act_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon $deleted_at
 * @property Carbon|null $hidden_at
 * @property int|null $hidden_by
 * @property string|null $hidden_reason
 * @property int|null $unhidden_after_flag_id
 */
#[Hidden(['deleted_at'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory, Hideable, SoftDeletes, TracksOwnReport;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'body',
        'user_id',
        'act_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'act_id' => 'integer',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Act, $this> */
    public function act(): BelongsTo
    {
        return $this->belongsTo(Act::class);
    }

    /** @return MorphMany<Appreciate, $this> */
    public function appreciates(): MorphMany
    {
        return $this->morphMany(Appreciate::class, 'appreciable');
    }

    /** @return MorphMany<Flag, $this> */
    public function flags(): MorphMany
    {
        return $this->morphMany(Flag::class, 'flaggable');
    }

    public function flag(User $user, ?string $reason = null, FlagReason $category = FlagReason::OTHER): Flag|false
    {
        if (! $user->can('flag', $this)) {
            throw new UnauthorizedException('You are not authorized to flag comments');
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

        static::deleted(function (Comment $comment) {
            foreach ($comment->flags as $flag) {
                $flag->delete();
            }

            foreach ($comment->appreciates as $appreciate) {
                $appreciate->delete();
            }
        });

        static::restoring(function (Comment $comment) {
            $comment->flags()->onlyTrashed()->where('deleted_at', '>=', $comment->deleted_at)->restore();
            $comment->appreciates()->onlyTrashed()->where('deleted_at', '>=', $comment->deleted_at)->restore();
        });
    }
}
