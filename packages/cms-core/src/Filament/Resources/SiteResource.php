<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Enums\RoleName;
use Cms\Core\Filament\Resources\SiteResource\Pages;
use Cms\Core\Filament\Resources\SiteResource\RelationManagers\EventsRelationManager;
use Cms\Core\Filament\Resources\SiteResource\RelationManagers\PostsRelationManager;
use Cms\Core\Filament\Resources\SiteResource\RelationManagers\UsersRelationManager;
use Cms\Core\Models\Site;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class SiteResource extends Resource
{
    protected static ?string $model = Site::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationLabel = 'Strony (Klienci)';

    protected static ?string $modelLabel = 'Strona';

    protected static ?string $pluralModelLabel = 'Strony (Klienci)';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informacje o stronie')
                ->columns(3)
                ->columnSpanFull()
                ->compact()
                ->schema([
                    TextEntry::make('domain')
                        ->label('Domena')
                        ->placeholder('Nie przypisano'),
                    IconEntry::make('is_active')
                        ->label('Status')
                        ->boolean(),
                    TextEntry::make('description')
                        ->label('Opis')
                        ->placeholder('—'),
                ]),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ustawienia techniczne strony')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nazwa strony / klienta')
                        ->required()
                        ->maxLength(160)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, ?Site $record) => $record === null && filled($state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Identyfikator (slug)')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(160),
                    TextInput::make('domain')
                        ->label('Domena (np. zagnansk.pl)')
                        ->unique(ignoreRecord: true)
                        ->maxLength(160),
                    Toggle::make('is_active')
                        ->label('Strona aktywna')
                        ->default(true),
                    Textarea::make('description')
                        ->label('Opis / notatka wewnętrzna')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Strona')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('domain')
                    ->label('Domena')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('admins_count')
                    ->label('Admini')
                    ->badge()
                    ->color('primary')
                    ->state(fn (Site $record): int => $record->countUsersByRole(RoleName::ClientAdmin)),
                TextColumn::make('editors_count')
                    ->label('Redaktorzy')
                    ->badge()
                    ->color('success')
                    ->state(fn (Site $record): int => $record->countUsersByRole(RoleName::Editor)),
                TextColumn::make('authors_count')
                    ->label('Autorzy')
                    ->badge()
                    ->color('warning')
                    ->state(fn (Site $record): int => $record->countUsersByRole(RoleName::Author)),
                TextColumn::make('posts_count')
                    ->counts('posts')
                    ->label('Aktualności'),
                TextColumn::make('events_count')
                    ->counts('events')
                    ->label('Wydarzenia'),
                IconColumn::make('is_active')
                    ->label('Aktywna')
                    ->boolean(),
            ])
            ->recordUrl(fn (Site $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->label('Otwórz stronę'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            UsersRelationManager::class,
            PostsRelationManager::class,
            EventsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSites::route('/'),
            'create' => Pages\CreateSite::route('/create'),
            'view' => Pages\ViewSite::route('/{record}'),
            'edit' => Pages\EditSite::route('/{record}/edit'),
        ];
    }
}
