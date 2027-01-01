<?php

namespace App\Actions;

use App\Models\Act;
use App\Models\Appreciate;
use App\Models\BannedEmail;
use App\Models\Comment;
use App\Models\Flag;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;

/**
 * The accounts needed for manual testing, and the removal of everything they leave behind.
 */
class TestAccounts
{
    /**
     * Accounts on the main mailbox, and the role of each.
     */
    private const array ACCOUNTS = [
        'admin' => 'administrator',
        'moderator' => 'moderator',
        'member1' => null,
        'member2' => null,
        'member3' => null,
        'twofactor' => null,
        'delete' => null,
        'keep' => null,
    ];

    /**
     * Accounts meant to be suspended or closed. Blocklist entries ignore `+tag`, so these share one entry and
     * have a mailbox of their own, where banning them cannot ban the accounts above.
     */
    private const array BLOCKED_ACCOUNTS = ['suspend', 'close', 'ban'];

    /**
     * Create the accounts, or put existing ones back to how they started.
     *
     * @return array{accounts: list<array{string, string, string}>, code: string, secret: string, recoveryCodes: list<string>}
     *
     * @throws InvalidArgumentException when the mailboxes match, or an address belongs to a real account
     */
    public function create(string $email, string $blockedEmail, string $password): array
    {
        if (BannedEmail::hashFor($email) === BannedEmail::hashFor($blockedEmail)) {
            throw new InvalidArgumentException('The two base addresses must be different mailboxes, not just different +tags.');
        }

        $addresses = [
            ...$this->addresses($email, array_keys(self::ACCOUNTS)),
            ...$this->addresses($blockedEmail, self::BLOCKED_ACCOUNTS),
        ];

        $taken = User::query()->whereIn('email', $addresses)->where('is_test_account', false)->pluck('email');

        if ($taken->isNotEmpty()) {
            throw new InvalidArgumentException('Real accounts already use: '.$taken->implode(', '));
        }

        return DB::transaction(function () use ($email, $addresses, $password): array {
            $users = [];

            foreach ($addresses as $key => $address) {
                $users[$key] = $this->account($key, $address, $password);
            }

            foreach ($users as $key => $user) {
                if ($key !== 'admin') {
                    $this->invite($users['admin'], $user);
                }
            }

            [$secret, $recoveryCodes] = $this->enableTwoFactor($users['twofactor']);

            $accounts = [];

            foreach ($users as $key => $user) {
                $accounts[] = [$key, self::ACCOUNTS[$key] ?? 'member', $user->email];
            }

            return [
                'accounts' => $accounts,
                'code' => $this->unusedCode($users['admin'], $this->addresses($email, ['invitee'])['invitee']),
                'secret' => $secret,
                'recoveryCodes' => $recoveryCodes,
            ];
        });
    }

    /** @return Collection<int, User> */
    public function all(): Collection
    {
        return User::query()->where('is_test_account', true)->orderBy('id')->get();
    }

    /**
     * Delete the test accounts with everything they made or caused. No mail is sent.
     */
    public function remove(): int
    {
        return DB::transaction(function (): int {
            $users = $this->all();
            $ids = $users->modelKeys();

            if ($ids === []) {
                return 0;
            }

            $this->restoreHiddenContent($ids);
            $this->removeReports($ids);
            $this->removeNotificationsAbout($ids);

            Appreciate::withTrashed()->whereIn('user_id', $ids)->forceDelete();
            BannedEmail::query()->whereIn('invited_by', $ids)->delete();

            foreach ($users as $user) {
                $email = $user->email;
                $user->delete();

                // Deleting a suspended or closed account records its address, so this comes afterwards.
                BannedEmail::lift($email);
            }

            return count($ids);
        });
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private function addresses(string $base, array $keys): array
    {
        $local = Str::before(Str::beforeLast($base, '@'), '+');
        $domain = Str::afterLast($base, '@');

        return array_combine($keys, array_map(fn (string $key): string => Str::lower("{$local}+test-{$key}@{$domain}"), $keys));
    }

    private function account(string $key, string $email, string $password): User
    {
        $user = User::query()->where('email', $email)->first() ?? new User;

        if ($user->isClosed()) {
            $user->reopen();
        }

        $user->forceFill([
            'name' => 'Test '.Str::headline($key),
            'email' => $email,
            'password' => $password,
            'email_verified_at' => now(),
            'terms_accepted_at' => now(),
            'terms_version' => config('legal.terms_version'),
            'suspended_at' => null,
            'suspended_until' => null,
            'suspension_reason' => null,
            'suspended_by' => null,
            'invites_revoked_at' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'is_test_account' => true,
        ])->save();

        BannedEmail::lift($email);

        $role = self::ACCOUNTS[$key] ?? null;
        $user->syncRoles($role === null ? [] : [$role]);

        return $user;
    }

    private function invite(User $inviter, User $member): void
    {
        Invitation::query()->firstOrCreate(
            ['joined_id' => $member->id],
            ['user_id' => $inviter->id, 'name' => $member->name, 'email' => $member->email, 'code' => Str::random(10), 'joined_at' => now()],
        );
    }

    private function unusedCode(User $inviter, string $email): string
    {
        return Invitation::query()->firstOrCreate(
            ['user_id' => $inviter->id, 'joined_id' => null],
            ['name' => 'Test Invitee', 'email' => $email, 'code' => Str::random(10)],
        )->code;
    }

    /**
     * @return array{string, list<string>} the secret and the recovery codes
     */
    private function enableTwoFactor(User $user): array
    {
        $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
        $recoveryCodes = SupportCollection::times(8, fn (): string => RecoveryCode::generate())->values()->all();

        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$secret, $recoveryCodes];
    }

    /**
     * Bring back real members' acts and comments that are hidden only because of testing.
     *
     * @param  array<int, int|string>  $ids
     */
    private function restoreHiddenContent(array $ids): void
    {
        foreach ([Act::class, Comment::class] as $model) {
            $items = $model::withTrashed()
                ->whereNotNull('hidden_at')
                ->whereNotIn('user_id', $ids)
                ->where(fn ($query) => $query
                    ->whereIn('hidden_by', $ids)
                    ->orWhere(fn ($automatic) => $automatic
                        ->whereNull('hidden_by')
                        ->whereHas('flags', fn ($flags) => $flags->whereIn('user_id', $ids))))
                ->get();

            foreach ($items as $item) {
                $realReporters = $item->flags()->whereNotIn('user_id', $ids)->distinct()->count('user_id');

                if ($item->hidden_by !== null || $realReporters < config('moderation.auto_hide_report_count')) {
                    $item->forceFill(['hidden_at' => null, 'hidden_by' => null, 'hidden_reason' => null])->save();
                }
            }
        }
    }

    /**
     * Reports filed by or about test accounts go. Real reports that a test moderator decided are reopened.
     *
     * @param  array<int, int|string>  $ids
     */
    private function removeReports(array $ids): void
    {
        Flag::withTrashed()
            ->where(fn ($query) => $query->whereIn('user_id', $ids)->orWhereIn('flagged_user_id', $ids))
            ->forceDelete();

        Flag::withTrashed()
            ->whereIn('reviewed_by', $ids)
            ->update(['outcome' => null, 'reviewed_at' => null, 'reviewed_by' => null, 'review_note' => null]);
    }

    /**
     * Notifications in real members' inboxes that a test account caused.
     *
     * @param  array<int, int|string>  $ids
     */
    private function removeNotificationsAbout(array $ids): void
    {
        DatabaseNotification::query()
            ->lazyById()
            ->filter(fn (DatabaseNotification $notification): bool => in_array($notification->data['user_id'] ?? null, $ids))
            ->each(fn (DatabaseNotification $notification) => $notification->delete());
    }
}
