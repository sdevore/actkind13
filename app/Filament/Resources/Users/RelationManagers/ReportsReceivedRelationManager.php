<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Flags\FlagResource;
use App\Models\Flag;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * What has been reported about this member and what moderators did about it.
 */
class ReportsReceivedRelationManager extends RelationManager
{
    protected static string $relationship = 'reportsReceived';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScope(SoftDeletingScope::class)->latest('id'))
            ->columns([
                TextColumn::make('created_at')->label('Reported')->dateTime(),
                TextColumn::make('category')->badge(),
                TextColumn::make('user.name')->label('Reported by'),
                TextColumn::make('outcome')->badge()->placeholder('Open'),
                TextColumn::make('reviewer.name')->label('Reviewed by')->placeholder('-'),
                TextColumn::make('review_note')->label('Internal note')->wrap()->placeholder('-'),
            ])
            ->recordActions([
                Action::make('view')
                    ->icon('heroicon-o-eye')
                    ->visible(fn (Flag $record): bool => ! $record->trashed())
                    ->url(fn (Flag $record): string => FlagResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
