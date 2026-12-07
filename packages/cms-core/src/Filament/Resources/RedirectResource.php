<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Filament\Resources\RedirectResource\Pages\ManageRedirects;
use Cms\Core\Models\Redirect;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static string|UnitEnum|null $navigationGroup = 'SEO i Migracje';

    protected static ?string $navigationLabel = 'Przekierowania 301';

    protected static ?string $modelLabel = 'Przekierowanie';

    protected static ?string $pluralModelLabel = 'Przekierowania 301';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('cms.features.redirects', true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('source_path')
                ->label('Stary adres (ścieżka, np. /stara-strona.html)')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            TextInput::make('target_url')
                ->label('Nowy adres docelowy (np. /aktualnosci lub https://...)')
                ->required()
                ->maxLength(255),
            Select::make('status_code')
                ->label('Kod HTTP')
                ->options([
                    301 => '301 — Trwałe przeniesienie (SEO)',
                    302 => '302 — Tymczasowe przekierowanie',
                    410 => '410 — Zasób usunięty trwale (Gone)',
                ])
                ->default(301)
                ->required(),
            Toggle::make('is_active')->label('Aktywne')->default(true),
            TextInput::make('notes')->label('Notatka (np. migracja ze starej strony)')->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_path')->label('Z adresu')->searchable()->copyable(),
                TextColumn::make('target_url')->label('Na adres')->searchable()->limit(45),
                TextColumn::make('status_code')->label('Kod')->badge(),
                ToggleColumn::make('is_active')->label('Aktywne'),
                TextColumn::make('hits_count')->label('Trafienia')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label('Ostatnie użycie')->since()->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('hits_count', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRedirects::route('/'),
        ];
    }
}
