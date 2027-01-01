<?php

namespace App\Models;

use App\Concerns\BlocksMembers;
use App\Concerns\Erasable;
use App\Concerns\Restrictable;
use App\Enums\StaffRole;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property Carbon|null $terms_accepted_at
 * @property string|null $terms_version
 * @property Carbon|null $suspended_at
 * @property Carbon|null $suspended_until
 * @property string|null $suspension_reason
 * @property Carbon|null $closed_at
 * @property string|null $closed_reason
 * @property Carbon|null $anonymised_at
 * @property Carbon|null $invites_revoked_at
 * @property bool $is_test_account
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'email_verified_at',
    'two_factor_confirmed_at', 'flag_ct', 'terms_accepted_at', 'terms_version',
    'suspended_at', 'suspended_until', 'suspension_reason', 'suspended_by', 'closed_at', 'closed_reason', 'closed_by', 'anonymised_at', 'invites_revoked_at', 'is_test_account'])]
class User extends Authenticatable implements FilamentUser
{
    use BlocksMembers;
    use Erasable;
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    use HasRoles;
    use Restrictable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'anonymised_at' => 'datetime',
            'is_test_account' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->isClosed() && $this->can('view admin panel');
    }

    /**
     * A closed account cannot get back in by resetting its password. It is skipped silently, so the reset form
     * does not reveal which accounts are closed.
     */
    public function sendPasswordResetNotification($token): void
    {
        if (! $this->isClosed()) {
            $this->notify(new ResetPassword($token));
        }
    }

    public function sendInvitation(Invitation $invitation, ?int $userId = null): Invitation
    {
        $invitation->user_id = $userId ?? $this->id;
        $invitation->save();
        $invitation->send(shouldQueue: true);

        return $invitation;
    }

    public function isModerator(): bool
    {
        return $this->hasAnyRole(StaffRole::MODERATOR->andAbove());
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /** @return HasMany<Act, $this> */
    public function acts(): HasMany
    {
        return $this->hasMany(Act::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** @return HasMany<Appreciate, $this> */
    public function appreciates(): HasMany
    {
        return $this->hasMany(Appreciate::class);
    }

    /**
     * Members they invited who were later removed for abuse.
     *
     * @return HasMany<BannedEmail, $this>
     */
    public function bannedInvitees(): HasMany
    {
        return $this->hasMany(BannedEmail::class, 'invited_by')->current();
    }

    /** @return HasMany<Flag, $this> */
    public function reportsReceived(): HasMany
    {
        return $this->hasMany(Flag::class, 'flagged_user_id');
    }

    /** @return HasMany<Flag, $this> */
    public function flags(): HasMany
    {
        return $this->hasMany(Flag::class);
    }
}
