<?php

namespace App\Filament\Resources\Acts;

use App\Enums\ActType;
use App\Filament\Actions\ModerationActions;
use App\Filament\Resources\Acts\Pages\CreateAct;
use App\Filament\Resources\Acts\Pages\EditAct;
use App\Filament\Resources\Acts\Pages\ListActs;
use App\Filament\Resources\Acts\Pages\ViewAct;
use App\Filament\Resources\Acts\RelationManagers\CommentsRelationManager;
use App\Filament\Resources\Acts\Widgets\AppreciatesStatsWidget;
use App\Models\Act;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconSize;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\View\ComponentAttributeBag;

use function Filament\Support\generate_icon_html;

class ActResource extends Resource
{
    protected static ?string $model = Act::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                Select::make('type')
                    ->options(ActType::class)
                    ->default(ActType::DID)
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->words(4)
                    ->searchable(),
                TextColumn::make('type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('user.name')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('appreciates_count')
                    ->label(self::iconLabel('fas-hand-heart', 'Appreciates'))
                    ->counts('appreciates')
                    ->sortable(),
                TextColumn::make('comments_count')
                    ->label(self::iconLabel('far-comments', 'Comments'))
                    ->counts('comments')
                    ->sortable(),
                TextColumn::make('flags_count')
                    ->label(self::iconLabel('fas-flag', 'Flags'))
                    ->counts('flags')
                    ->sortable(),
                TextColumn::make('hidden_at')
                    ->label('Hidden')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ModerationActions::hide(),
                ModerationActions::dismiss(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            CommentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActs::route('/'),
            'create' => CreateAct::route('/create'),
            'view' => ViewAct::route('/{record}'),
            'edit' => EditAct::route('/{record}/edit'),
        ];
    }

    public static function getWidgets(): array
    {
        return [
            AppreciatesStatsWidget::class,
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * An icon-only column header that screen readers announce by its label.
     */
    private static function iconLabel(string $icon, string $label): ?Htmlable
    {
        return generate_icon_html($icon, attributes: new ComponentAttributeBag([
            'role' => 'img',
            'aria-label' => $label,
        ]), size: IconSize::Small);
    }
}
