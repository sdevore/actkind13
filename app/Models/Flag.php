<?php

namespace App\Models;

use App\Enums\FlagReason;
use App\Enums\StaffRole;
use App\Notifications\ReportReceived;
use Carbon\Carbon;
use Database\Factories\FlagFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Notification;

/**
 * @property int $id
 * @property string|null $reason
 * @property FlagReason $category
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon $deleted_at
 */
class Flag extends Model
{
    /** @use HasFactory<FlagFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'reason',
        'category',
        'user_id',
        'flagged_user_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'id' => 'integer',
        'category' => FlagReason::class,
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function flaggedUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function flaggable(): MorphTo
    {
        return $this->morphTo();
    }

    public function act(): MorphTo
    {
        return $this->morphTo('flaggable');
    }

    public function comment(): MorphTo
    {
        return $this->morphTo('flaggable');
    }

    /**
     * Email moderators about the first report on an item. Later reports add to the same queue entry, and a
     * moderator's own report needs no alert.
     */
    public function alertModerators(): void
    {
        $isFirstReport = self::query()->whereMorphedTo('flaggable', $this->flaggable)->count() === 1;

        if (! $isFirstReport || $this->user->isModerator()) {
            return;
        }

        $this->notifyModerators(new ReportReceived($this));
    }

    /**
     * A moderator's own report alerts nobody.
     */
    public function notifyModerators(ReportReceived $alert): void
    {
        $minimumRole = StaffRole::tryFrom(config('moderation.alert_minimum_role')) ?? StaffRole::MODERATOR;

        $recipients = User::query()
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('name', $minimumRole->andAbove()))
            ->get();

        Notification::send($recipients, $alert);
    }
}
