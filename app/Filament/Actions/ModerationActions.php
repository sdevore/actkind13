<?php

namespace App\Filament\Actions;

use App\Models\Act;
use App\Models\Comment;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;

class ModerationActions
{
    public static function hide(): Action
    {
        return Action::make('hide')
            ->authorize('moderate')
            ->icon('heroicon-o-eye-slash')
            ->color('warning')
            ->visible(fn (Act|Comment $record): bool => ! $record->isHidden())
            ->schema([
                TextInput::make('reason')
                    ->helperText('The author sees this.')
                    ->required()
                    ->maxLength(255),
            ])
            ->action(fn (Act|Comment $record, array $data) => $record->hide(auth()->user(), $data['reason']));
    }

    public static function unhide(): Action
    {
        return Action::make('unhide')
            ->authorize('moderate')
            ->icon('heroicon-o-eye')
            ->requiresConfirmation()
            ->visible(fn (Act|Comment $record): bool => $record->isHidden())
            ->action(fn (Act|Comment $record) => $record->unhide());
    }
}
