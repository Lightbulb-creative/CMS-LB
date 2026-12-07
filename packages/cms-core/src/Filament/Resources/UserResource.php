<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use App\Models\User;
use BackedEnum;
use Cms\Core\Enums\RoleName;
use Cms\Core\Filament\Resources\UserResource\Pages\ManageUsers;
use Cms\Core\Models\Site;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Użytkownicy';

    protected static ?string $modelLabel = 'Użytkownik';

    protected static ?string $pluralModelLabel = 'Użytkownicy';

    protected static ?int $navigationSort = 4;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::ClientAdmin->value,
        ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user?->isSuperAdmin()) {
            $query
                ->where('site_id', $user?->site_id)
                ->whereDoesntHave('roles', fn (Builder $q) => $q->where('name', RoleName::SuperAdmin->value));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('site_id')
                ->label('Przypisana strona')
                ->options(fn (): array => Site::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->nullable()
                ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
                ->helperText('Zostaw puste wyłącznie dla konta SuperAdmin (dostęp do wszystkich stron).'),
            TextInput::make('name')->label('Imię i nazwisko')->required()->maxLength(120),
            TextInput::make('email')->label('Adres e-mail')->email()->required()->unique(ignoreRecord: true)->maxLength(160),
            TextInput::make('password')
                ->label('Hasło (min. 12 znaków)')
                ->password()
                ->revealable()
                ->rule(Password::min(12)->mixedCase()->numbers()->symbols())
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create'),
            Select::make('roles')
                ->label('Rola w CMS')
                ->relationship(
                    name: 'roles',
                    titleAttribute: 'name',
                    modifyQueryUsing: function (Builder $query): Builder {
                        if (! auth()->user()?->isSuperAdmin()) {
                            $query->whereIn('name', [RoleName::Editor->value, RoleName::Author->value]);
                        }

                        return $query;
                    }
                )
                ->getOptionLabelFromRecordUsing(fn ($record): string => RoleName::tryFrom($record->name)?->label() ?? $record->name)
                ->preload()
                ->required(),
            Toggle::make('is_active')->label('Konto aktywne')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Użytkownik')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('site.name')
                    ->label('Strona')
                    ->placeholder('Wszystkie (Agencja)')
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Rola')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => RoleName::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        RoleName::SuperAdmin->value => 'danger',
                        RoleName::ClientAdmin->value => 'primary',
                        RoleName::Editor->value => 'success',
                        RoleName::Author->value => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')->label('Aktywny')->boolean(),
                TextColumn::make('last_login_at')->label('Ostatnie logowanie')->since()->placeholder('Nigdy'),
            ])
            ->filters([
                SelectFilter::make('site_id')
                    ->label('Strona')
                    ->options(fn (): array => Site::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin()),
                SelectFilter::make('role')
                    ->label('Rola')
                    ->options(fn (): array => auth()->user()?->isSuperAdmin()
                        ? RoleName::options()
                        : [
                            RoleName::ClientAdmin->value => RoleName::ClientAdmin->label(),
                            RoleName::Editor->value => RoleName::Editor->label(),
                            RoleName::Author->value => RoleName::Author->label(),
                        ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('roles', fn (Builder $q) => $q->where('name', $data['value']))
                        : $query),
            ])
            ->recordActions([
                EditAction::make()->label('Edytuj'),
                DeleteAction::make()->label('Usuń'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
