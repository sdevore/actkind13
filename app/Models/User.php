<?php

namespace App\Models;

use App\Enums\StaffRole;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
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
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'email_verified_at',
    'two_factor_confirmed_at', 'flag_ct', 'terms_accepted_at', 'terms_version'])]
class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    use HasRoles;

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
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->can('view admin panel');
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
