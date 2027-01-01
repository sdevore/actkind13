<?php

namespace App\Filament\Resources\BannedEmails;

use App\Filament\Resources\BannedEmails\Pages\ListBannedEmails;
use App\Models\BannedEmail;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BannedEmailResource extends Resource
{
    protected static ?string $model = BannedEmail::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    private const string REMOVE_WARNING = 'This lets the address join again. It does not reopen a closed account; use Reopen account in Users.';

    public static function table(Table $table): Table
    {
        return $table
            ->description('Addresses themselves are not stored. Search for a whole address to find its entry.')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reason')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where('email_hash', BannedEmail::hashFor($search)))
                    ->wrap(),
                TextColumn::make('inviter.name')->label('Invited by')->placeholder('Unknown'),
                TextColumn::make('created_at')->label('Banned')->dateTime()->sortable(),
                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->state(fn (BannedEmail $record) => $record->created_at->addYears((int) config('moderation.ban_retention_years')))
                    ->date(),
            ])
            ->recordActions([DeleteAction::make()->label('Remove')->modalDescription(self::REMOVE_WARNING)])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()->label('Remove')->modalDescription(self::REMOVE_WARNING)]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBannedEmails::route('/')];
    }
}
