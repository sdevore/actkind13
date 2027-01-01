<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\RelationManagers\ReportsReceivedRelationManager;
use App\Mail\BulkEmailUsers;
use App\Models\User;
use Closure;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconSize;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Spatie\Permission\Models\Role;

use function Filament\Support\generate_icon_html;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole(['administrator', 'super-admin']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['md' => 2])
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): string => $operation === 'create'
                        ? 'Leave blank to email the user a link to set their own password.'
                        : 'Leave blank to keep the current password.'),
                Select::make('roles')
                    ->relationship(
                        name: 'roles',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => self::assignableRoles($query),
                    )
                    ->multiple()
                    ->preload()
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            $assignableRoleIds = self::assignableRoles(Role::query())
                                ->pluck('id')
                                ->map(fn (int $id): string => (string) $id);

                            $unassignableRoleIds = collect($value)
                                ->map(fn (mixed $id): string => (string) $id)
                                ->diff($assignableRoleIds);

                            if ($unassignableRoleIds->isNotEmpty()) {
                                $fail("You can't assign one of the selected roles.");
                            }
                        },
                    ]),
            ]);
    }

    /**
     * Only a super-admin may grant the super-admin role.
     *
     * @param  Builder<Role>  $query
     * @return Builder<Role>
     */
    private static function assignableRoles(Builder $query): Builder
    {
        if (auth()->user()?->hasRole('super-admin')) {
            return $query;
        }

        return $query->where('name', '!=', 'super-admin');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('account_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (User $record): ?string => match (true) {
                        $record->isClosed() => 'Closed',
                        $record->isSuspended() => 'Suspended',
                        default => null,
                    })
                    ->color(fn (string $state): string => $state === 'Closed' ? 'danger' : 'warning'),
                TextColumn::make('acts_count')
                    ->label('Acts')
                    ->counts('acts'),
                TextColumn::make('comments_count')
                    ->label(self::iconLabel('far-comments', 'Comments'))
                    ->counts('comments')
                    ->sortable(),
                TextColumn::make('banned_invitees_count')
                    ->label('Banned invitees')
                    ->counts('bannedInvitees')
                    ->sortable(),
                TextColumn::make('reports_received_count')
                    ->label(self::iconLabel('fas-flag', 'Flags'))
                    ->counts('reportsReceived')
                    ->sortable(),

            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // Checked one by one, so members with a moderation record are skipped.
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    BulkAction::make('email')
                        ->authorize('emailAny')
                        ->icon('heroicon-o-envelope')
                        ->color('primary')
                        ->form([
                            TextInput::make('subject')
                                ->required(),
                            MarkdownEditor::make('body')
                                ->required(),
                            TextInput::make('email')
                                ->label('From Email')
                                ->default(Config::get('mail.from.address'))
                                ->required(),
                            TextInput::make('name')
                                ->label('From name')
                                ->default(Config::get('mail.from.name'))
                                ->required(),

                        ])
                        ->action(function (array $data, Collection $records): void {
                            /** @var User $record */
                            foreach ($records as $record) {
                                $user = new Address($record->email, $record->name);
                                Mail::to($user)->queue(new BulkEmailUsers($data, $record));
                            }
                            Notification::make('success')
                                ->title('Email queued for '.Str::plural('User', $records->count()))
                                ->success()
                                ->icon('heroicon-o-envelope')
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),

            ]);
    }

    public static function getRelations(): array
    {
        return [
            ReportsReceivedRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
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
