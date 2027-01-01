<?php

namespace App\Concerns;

use App\Models\Act;
use App\Models\Appreciate;
use App\Models\BannedEmail;
use App\Models\Comment;
use App\Models\ContactUs;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Removing a member. Deleting the user takes everything they posted with them; anonymising keeps their acts,
 * comments and appreciations but removes everything that says who they were.
 */
trait Erasable
{
    public const string ANONYMOUS_NAME = 'Former member';

    public static function bootErasable(): void
    {
        static::deleting(function (User $user): void {
            // Before anything goes: both the reports and the invitation are read from what is about to be erased.
            if ($user->wasRemovedForAbuse()) {
                BannedEmail::ban($user, $user->closed_reason ?? $user->suspension_reason ?? 'Reports about them were upheld');
            }

            $user->erasePosts();
            $user->erasePersonalData();
        });
    }

    public function anonymise(): void
    {
        DB::transaction(function (): void {
            $this->erasePersonalData();
            $this->blockedMembers()->detach();
            DB::table('blocks')->where('blocked_id', $this->id)->delete();
            $this->roles()->detach();
            $this->permissions()->detach();

            $this->forceFill([
                'name' => self::ANONYMOUS_NAME,
                'email' => "deleted-{$this->id}@deleted.invalid",
                'password' => Str::random(40),
                'remember_token' => null,
                'email_verified_at' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'profile_photo_path' => null,
                'anonymised_at' => now(),
            ])->save();
        });
    }

    /**
     * Anonymised members have no address to write to.
     */
    public function routeNotificationForMail(): ?string
    {
        return $this->anonymised_at === null ? $this->email : null;
    }

    /**
     * Deleted one by one, so that the comments, appreciations and reports attached to each go too. The
     * database's own cascade would leave them behind.
     */
    private function erasePosts(): void
    {
        $actIds = $this->acts()->withTrashed()->pluck('id');
        $commentIds = Comment::withTrashed()
            ->where(fn (Builder $query) => $query->where('user_id', $this->id)->orWhereIn('act_id', $actIds))
            ->pluck('id');

        $this->acts()->withTrashed()->get()->each->forceDelete();
        $this->comments()->withTrashed()->get()->each->forceDelete();

        Appreciate::withTrashed()
            ->where(fn (Builder $query) => $query
                ->where('appreciable_type', (new Act)->getMorphClass())->whereIn('appreciable_id', $actIds))
            ->orWhere(fn (Builder $query) => $query
                ->where('appreciable_type', (new Comment)->getMorphClass())->whereIn('appreciable_id', $commentIds))
            ->forceDelete();
    }

    private function erasePersonalData(): void
    {
        $this->tokens()->delete();
        $this->notifications()->delete();

        Invitation::withTrashed()
            ->where(fn (Builder $query) => $query
                ->where('user_id', $this->id)
                ->orWhere('joined_id', $this->id)
                ->orWhere('email', $this->email))
            ->forceDelete();

        ContactUs::withTrashed()->where('email', $this->email)->forceDelete();

        DB::table('password_reset_tokens')->where('email', $this->email)->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $this->id)->delete();
        }

        if ($this->profile_photo_path) {
            Storage::disk('public')->delete($this->profile_photo_path);
        }
    }
}
