<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Filament\Resources\GalleryResource\Pages\ManageGalleries;
use Cms\Core\Models\Gallery;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup = 'Treści';

    protected static ?string $navigationLabel = 'Galerie i media';

    protected static ?string $modelLabel = 'Galeria';

    protected static ?string $pluralModelLabel = 'Galerie';

    protected static ?int $navigationSort = 5;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('cms.features.galleries', true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Nazwa galerii')
                ->required()
                ->maxLength(200)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, Set $set, ?Gallery $record) => $record === null && filled($state) ? $set('slug', Str::slug($state)) : null),
            TextInput::make('slug')
                ->label('Adres URL (slug)')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(200),
            DatePicker::make('event_date')->label('Data wydarzenia')->native(false),
            Select::make('status')
                ->label('Status')
                ->options(fn (): array => auth()->user()?->canPublishContent()
                    ? ContentStatus::options()
                    : ContentStatus::authorOptions())
                ->default(ContentStatus::Draft->value)
                ->required(),
            Textarea::make('description')->label('Opis galerii')->rows(2)->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('photos')
                ->label('Zdjęcia (automatyczna optymalizacja WebP + srcset)')
                ->collection('photos')
                ->multiple()
                ->reorderable()
                ->image()
                ->maxSize((int) config('cms.uploads.max_image_kb', 8192))
                ->acceptedFileTypes(config('cms.uploads.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp']))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Galeria')->searchable()->sortable(),
                TextColumn::make('event_date')->label('Data')->date('d.m.Y')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus $state): string => $state->label())
                    ->color(fn (ContentStatus $state): string => $state->color()),
                TextColumn::make('media_count')->counts('media')->label('Zdjęć'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('event_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGalleries::route('/'),
        ];
    }
}
