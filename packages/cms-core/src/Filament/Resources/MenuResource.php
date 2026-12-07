<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Filament\Resources\MenuResource\Pages\ManageMenus;
use Cms\Core\Models\Menu;
use Cms\Core\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|UnitEnum|null $navigationGroup = 'Wygląd i nawigacja';

    protected static ?string $navigationLabel = 'Edytor menu';

    protected static ?string $modelLabel = 'Menu';

    protected static ?string $pluralModelLabel = 'Menu nawigacyjne';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nazwa menu')->required()->maxLength(120),
            Select::make('key')
                ->label('Lokalizacja w motywie')
                ->options([
                    'header' => 'Nawigacja główna (nagłówek)',
                    'footer_primary' => 'Stopka — kolumna 1',
                    'footer_secondary' => 'Stopka — kolumna 2',
                    'shortcuts' => 'Skróty na stronie głównej',
                ])
                ->required()
                ->unique(ignoreRecord: true),
            Repeater::make('items')
                ->label('Pozycje menu (przeciągnij, aby zmienić kolejność)')
                ->relationship()
                ->orderColumn('sort_order')
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    TextInput::make('label')->label('Etykieta linku')->required()->maxLength(120),
                    Select::make('type')
                        ->label('Typ docelowy')
                        ->options([
                            'page' => 'Strona statyczna CMS',
                            'route' => 'Moduł wbudowany (Aktualności / Wydarzenia / Kontakt / Deklaracja)',
                            'url' => 'Własny adres URL',
                        ])
                        ->default('page')
                        ->live()
                        ->required(),
                    Select::make('page_id')
                        ->label('Wybierz stronę')
                        ->options(fn (): array => Page::query()->orderBy('slug')->get()->mapWithKeys(fn (Page $p): array => [$p->id => (string) $p->title])->all())
                        ->searchable()
                        ->visible(fn (Get $get): bool => $get('type') === 'page')
                        ->required(fn (Get $get): bool => $get('type') === 'page'),
                    Select::make('url')
                        ->label('Moduł wbudowany')
                        ->options([
                            'cms.home' => 'Strona główna',
                            'cms.posts.index' => 'Aktualności',
                            'cms.events.index' => 'Kalendarz wydarzeń',
                            'cms.galleries.index' => 'Galerie',
                            'cms.accessibility-declaration' => 'Deklaracja dostępności',
                        ])
                        ->visible(fn (Get $get): bool => $get('type') === 'route')
                        ->required(fn (Get $get): bool => $get('type') === 'route'),
                    TextInput::make('url')
                        ->label('Adres URL (https://... lub /sciezka)')
                        ->visible(fn (Get $get): bool => $get('type') === 'url')
                        ->required(fn (Get $get): bool => $get('type') === 'url')
                        ->maxLength(255),
                    Toggle::make('open_in_new_tab')->label('Otwórz w nowej karcie'),
                    Toggle::make('is_visible')->label('Widoczne')->default(true),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nazwa')->searchable(),
                TextColumn::make('key')->label('Lokalizacja')->badge(),
                TextColumn::make('items_count')->counts('items')->label('Pozycji'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMenus::route('/'),
        ];
    }
}
