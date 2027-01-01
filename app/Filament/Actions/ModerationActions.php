<?php

namespace App\Filament\Actions;

use App\Models\Act;
use App\Models\Comment;
use App\Models\Flag;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use LogicException;

/**
 * Moderator decisions about an act or comment. Each one also closes the item's open reports. The actions work
 * on the item itself or on any report about it.
 */
class ModerationActions
{
    public static function hide(): Action
    {
        return Action::make('hide')
            ->authorize(fn (): bool => auth()->user()->isModerator())
            ->icon('heroicon-o-eye-slash')
            ->color('warning')
            ->visible(fn (Act|Comment|Flag $record): bool => ! self::item($record)->isHidden() || self::hasOpenReports($record))
            ->schema([
                TextInput::make('reason')
                    ->helperText('The author sees this.')
                    ->required()
                    ->maxLength(255),
                self::note(),
            ])
            ->action(fn (Act|Comment|Flag $record, array $data) => self::item($record)
                ->upholdReports(auth()->user(), $data['reason'], $data['note'] ?? null));
    }

    /**
     * Find no violation. A hidden item becomes visible again.
     */
    public static function dismiss(): Action
    {
        return Action::make('dismiss')
            ->authorize(fn (): bool => auth()->user()->isModerator())
            ->label(fn (Act|Comment|Flag $record): string => self::item($record)->isHidden() ? 'Restore item' : 'Dismiss')
            ->icon('heroicon-o-check')
            ->color('gray')
            ->visible(fn (Act|Comment|Flag $record): bool => self::item($record)->isHidden() || self::hasOpenReports($record))
            ->schema([self::note()])
            ->action(fn (Act|Comment|Flag $record, array $data) => self::item($record)
                ->dismissReports(auth()->user(), $data['note'] ?? null));
    }

    private static function note(): Textarea
    {
        return Textarea::make('note')
            ->label('Internal note')
            ->helperText('Only moderators see this.')
            ->maxLength(1000);
    }

    private static function item(Act|Comment|Flag $record): Act|Comment
    {
        $item = $record instanceof Flag ? $record->flaggable : $record;

        if (! $item instanceof Act && ! $item instanceof Comment) {
            throw new LogicException('Only acts and comments can be moderated.');
        }

        return $item;
    }

    private static function hasOpenReports(Act|Comment|Flag $record): bool
    {
        return self::item($record)->flags()->whereNull('reviewed_at')->exists();
    }
}
