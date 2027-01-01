<?php

namespace App\Filament\Actions;

use App\Models\Flag;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use LogicException;

/**
 * Consequences for a member's account. The actions work on the member or on any report about them.
 */
class AccountActions
{
    private const string PERMANENT = 'permanent';

    /**
     * @return array<int, Action>
     */
    public static function all(): array
    {
        return [self::suspend(), self::liftSuspension(), self::revokeInvites(), self::restoreInvites(), self::close(), self::reopen()];
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label('Suspend posting')
            ->icon('heroicon-o-pause-circle')
            ->color('warning')
            ->authorize(fn (User|Flag $record): bool => self::can('suspend', $record))
            ->visible(fn (User|Flag $record): bool => self::member($record)?->isClosed() === false)
            ->schema(fn (User|Flag $record): array => [
                Select::make('length')
                    ->options(self::lengths($record))
                    ->required(),
                self::reason(),
            ])
            ->action(function (User|Flag $record, array $data): void {
                $until = $data['length'] === self::PERMANENT ? null : now()->addDays((int) $data['length']);

                abort_unless(self::can($until === null ? 'suspendPermanently' : 'suspend', $record), 403);

                self::memberOrFail($record)->suspend(auth()->user(), $until, $data['reason']);
            });
    }

    public static function liftSuspension(): Action
    {
        return Action::make('liftSuspension')
            ->label('Lift suspension')
            ->icon('heroicon-o-play-circle')
            ->color('gray')
            ->authorize(fn (User|Flag $record): bool => self::can('suspend', $record))
            ->visible(fn (User|Flag $record): bool => self::member($record)?->isSuspended() === true)
            ->requiresConfirmation()
            ->action(fn (User|Flag $record) => self::memberOrFail($record)->liftSuspension());
    }

    public static function revokeInvites(): Action
    {
        return Action::make('revokeInvites')
            ->label('Stop invitations')
            ->icon('heroicon-o-user-minus')
            ->color('warning')
            ->authorize(fn (User|Flag $record): bool => self::can('manageInvites', $record))
            ->visible(fn (User|Flag $record): bool => self::member($record) !== null && self::member($record)->invites_revoked_at === null)
            ->requiresConfirmation()
            ->modalDescription('They cannot send invitations, and the unused ones they sent stop working.')
            ->action(fn (User|Flag $record) => self::memberOrFail($record)->revokeInvites());
    }

    public static function restoreInvites(): Action
    {
        return Action::make('restoreInvites')
            ->label('Allow invitations')
            ->icon('heroicon-o-user-plus')
            ->color('gray')
            ->authorize(fn (User|Flag $record): bool => self::can('manageInvites', $record))
            ->visible(fn (User|Flag $record): bool => self::member($record)?->invites_revoked_at !== null)
            ->requiresConfirmation()
            ->action(fn (User|Flag $record) => self::memberOrFail($record)->restoreInvites());
    }

    public static function close(): Action
    {
        return Action::make('closeAccount')
            ->label('Close account')
            ->icon('heroicon-o-lock-closed')
            ->color('danger')
            ->authorize(fn (User|Flag $record): bool => self::can('close', $record))
            ->visible(fn (User|Flag $record): bool => self::member($record)?->isClosed() === false)
            ->modalDescription('They are signed out and cannot sign in, reset their password or register again. Nothing is deleted.')
            ->schema([
                self::reason(),
                Checkbox::make('hide_posts')
                    ->label('Also hide their acts and comments from other members'),
            ])
            ->action(fn (User|Flag $record, array $data) => self::memberOrFail($record)
                ->close(auth()->user(), $data['reason'], (bool) $data['hide_posts']));
    }

    public static function reopen(): Action
    {
        return Action::make('reopenAccount')
            ->label('Reopen account')
            ->icon('heroicon-o-lock-open')
            ->color('gray')
            ->authorize(fn (User|Flag $record): bool => self::can('close', $record))
            ->visible(fn (User|Flag $record): bool => self::member($record)?->isClosed() === true)
            ->requiresConfirmation()
            ->modalDescription('Anything hidden when the account was closed becomes visible again.')
            ->action(fn (User|Flag $record) => self::memberOrFail($record)->reopen());
    }

    private static function reason(): TextInput
    {
        return TextInput::make('reason')
            ->helperText('The member sees this.')
            ->required()
            ->maxLength(255);
    }

    /**
     * @return array<int|string, string>
     */
    private static function lengths(User|Flag $record): array
    {
        $lengths = [1 => '1 day', 3 => '3 days', 7 => '7 days', 30 => '30 days', 90 => '90 days'];

        if (self::can('suspendPermanently', $record)) {
            $lengths[self::PERMANENT] = 'Permanent';
        }

        return $lengths;
    }

    private static function can(string $ability, User|Flag $record): bool
    {
        $member = self::member($record);

        return $member !== null && auth()->user()->can($ability, $member);
    }

    private static function member(User|Flag $record): ?User
    {
        if ($record instanceof User) {
            return $record;
        }

        $member = $record->flaggedUser;

        return $member instanceof User ? $member : null;
    }

    private static function memberOrFail(User|Flag $record): User
    {
        return self::member($record) ?? throw new LogicException('This report names no member.');
    }
}
