<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\RelationManagers;

use Cms\Core\Enums\RoleName;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Użytkownicy przypisani do tej strony';

    protected static ?string $modelLabel = 'Użytkownik';

    protected static ?string $pluralModelLabel = 'Użytkownicy';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Imię i nazwisko')->required()->maxLength(120),
            TextInput::make('email')->label('E-mail')->email()->required()->unique(ignoreRecord: true)->maxLength(160),
            TextInput::make('password')
                ->label('Hasło (min. 12 znaków)')
                ->password()
                ->revealable()
                ->rule(Password::min(12)->mixedCase()->numbers()->symbols())
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create'),
            Select::make('roles')
                ->label('Rola na tej stronie')
                ->relationship(
                    name: 'roles',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Builder $query): Builder => $query->whereIn('name', [
                        RoleName::ClientAdmin->value,
                        RoleName::Editor->value,
                        RoleName::Author->value,
                    ])
                )
                ->getOptionLabelFromRecordUsing(fn ($record): string => RoleName::tryFrom($record->name)?->label() ?? $record->name)
                ->preload()
                ->required(),
            Toggle::make('is_active')->label('Konto aktywne')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Użytkownik')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('roles.name')
                    ->label('Rola')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => RoleName::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        RoleName::ClientAdmin->value => 'primary',
                        RoleName::Editor->value => 'success',
                        RoleName::Author->value => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')->label('Aktywny')->boolean(),
                TextColumn::make('last_login_at')->label('Ostatnie logowanie')->since()->placeholder('Nigdy'),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Filtruj po roli')
                    ->options([
                        RoleName::ClientAdmin->value => RoleName::ClientAdmin->label(),
                        RoleName::Editor->value => RoleName::Editor->label(),
                        RoleName::Author->value => RoleName::Author->label(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('roles', fn (Builder $q) => $q->where('name', $data['value']))
                        : $query),
            ])
            ->headerActions([
                CreateAction::make()->label('Dodaj użytkownika strony'),
            ])
            ->recordActions([
                EditAction::make()->label('Edytuj'),
                DeleteAction::make()->label('Usuń'),
            ]);
    }
}
