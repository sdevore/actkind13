<?php

namespace App\Filament\Resources\Flags;

use App\Enums\FlagReason;
use App\Filament\Actions\ModerationActions;
use App\Filament\Resources\Flags\Pages\CreateFlag;
use App\Filament\Resources\Flags\Pages\EditFlag;
use App\Filament\Resources\Flags\Pages\ListFlags;
use App\Filament\Resources\Flags\Pages\ViewFlag;
use App\Models\Act;
use App\Models\Comment;
use App\Models\Flag;
use App\Models\User;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FlagResource extends Resource
{
    protected static ?string $model = Flag::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category')
                    ->options(FlagReason::class)
                    ->required(),
                Textarea::make('reason')
                    ->columnSpanFull(),
                TextInput::make('flaggable_type')
                    ->required(),
                TextInput::make('flaggable_id')
                    ->required()
                    ->numeric(),
                TextInput::make('user_id')
                    ->required()
                    ->numeric(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Reported item')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('item')
                            ->state(fn (Flag $record): string => self::itemText($record))
                            ->columnSpanFull(),
                        TextEntry::make('flaggedUser.name')->label('Author'),
                        TextEntry::make('inviter')
                            ->label('Invited by')
                            ->state(fn (Flag $record): string => self::inviterSummary($record)),
                        TextEntry::make('hidden')
                            ->state(function (Flag $record): string {
                                $item = $record->flaggable;

                                return ($item instanceof Act || $item instanceof Comment ? $item->hidden_reason : null) ?? 'Visible to members';
                            }),
                    ]),
                Section::make('Reports on this item')
                    ->columnSpanFull()
                    ->schema([
                        self::reportList('reports', fn (Flag $record): Builder => $record->reportsOnItem()),
                    ]),
                Section::make('Earlier reports about this member')
                    ->columnSpanFull()
                    ->collapsed()
                    ->schema([
                        self::reportList('history', fn (Flag $record): Builder => Flag::query()
                            ->withTrashed()
                            ->where('flagged_user_id', $record->flagged_user_id)
                            ->whereNot(fn (Builder $query) => $query
                                ->where('flaggable_type', $record->flaggable_type)
                                ->where('flaggable_id', $record->flaggable_id))),
                    ]),
            ]);
    }

    /**
     * @param  Closure(Flag): Builder<Flag>  $reports
     */
    private static function reportList(string $name, Closure $reports): RepeatableEntry
    {
        return RepeatableEntry::make($name)
            ->hiddenLabel()
            ->placeholder('None')
            ->state(fn (Flag $record) => $reports($record)->with(['user', 'reviewer'])->latest('id')->get())
            ->columns(3)
            ->schema([
                TextEntry::make('user.name')->label('Reported by'),
                TextEntry::make('category')->badge(),
                TextEntry::make('created_at')->label('Reported')->dateTime(),
                TextEntry::make('reason')->label('Details')->placeholder('None')->columnSpanFull(),
                TextEntry::make('outcome')->badge()->placeholder('Open'),
                TextEntry::make('reviewer.name')->label('Reviewed by')->placeholder('-'),
                TextEntry::make('reviewed_at')->dateTime()->placeholder('-'),
                TextEntry::make('review_note')->label('Internal note')->placeholder('None')->columnSpanFull(),
            ]);
    }

    private static function inviterSummary(Flag $flag): string
    {
        $author = $flag->flaggedUser;
        $inviter = $author instanceof User ? User::query()->withCount('bannedInvitees')->find($author->inviterId()) : null;

        return $inviter === null ? 'Unknown' : "{$inviter->name} ({$inviter->banned_invitees_count} of their invitees banned)";
    }

    private static function itemText(Flag $flag): string
    {
        $item = $flag->flaggable;

        return match (true) {
            $item instanceof Act => "{$item->title}: {$item->description}",
            $item instanceof Comment => $item->body,
            default => 'Removed',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            // One row per reported item: its newest report, which is open whenever any report on it is.
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn(
                'flags.id',
                Flag::query()->selectRaw('max(id)')->groupBy('flaggable_type', 'flaggable_id'),
            ))
            ->defaultSort(fn (Builder $query) => $query
                ->orderByRaw('case when reviewed_at is null then 0 else 1 end')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('flaggable_type')
                    ->label('Flagged Type')
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            Act::class => 'Act',
                            Comment::class => 'Comment',
                            default => $state,
                        };
                    })
                    ->badge()
                    ->color(function ($state) {
                        return match ($state) {
                            Act::class => 'primary',
                            Comment::class => 'info',
                            default => 'secondary',
                        };
                    })
                    ->searchable(),
                TextColumn::make('category')
                    ->badge()
                    ->sortable(),
                TextColumn::make('reports')
                    ->state(fn (Flag $record): int => $record->reportsOnItem()->count()),
                TextColumn::make('outcome')
                    ->badge()
                    ->placeholder('Open'),
                TextColumn::make('flaggedUser.name')
                    ->description(function (Flag $record) {
                        $flaggable = $record->flaggable;
                        if ($flaggable instanceof Act) {
                            return $flaggable->title;
                        }
                        if ($flaggable instanceof Comment) {
                            return $flaggable->body;
                        }

                        return 'unknown';
                    }, position: 'above')
                    ->wrap()
                    ->label('Flagged'),
                TextColumn::make('user.name')
                    ->label('Flag')
                    ->description(function (Flag $record) {
                        return $record->reason;
                    }, position: 'above')->wrap()
                    ->searchable(),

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
                TernaryFilter::make('reviewed_at')
                    ->label('Status')
                    ->nullable()
                    ->placeholder('All')
                    ->trueLabel('Reviewed')
                    ->falseLabel('Open'),
            ])
            ->recordActions([
                ViewAction::make(),
                ModerationActions::hide(),
                ModerationActions::dismiss(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([

                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlags::route('/'),
            'create' => CreateFlag::route('/create'),
            'view' => ViewFlag::route('/{record}'),
            'edit' => EditFlag::route('/{record}/edit'),
        ];
    }
}
