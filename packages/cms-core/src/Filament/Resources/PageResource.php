<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Blocks\PageBlocks;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Filament\Resources\PageResource\Pages;
use Cms\Core\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|UnitEnum|null $navigationGroup = 'Treści';

    protected static ?string $navigationLabel = 'Strony statyczne';

    protected static ?string $modelLabel = 'Strona';

    protected static ?string $pluralModelLabel = 'Strony';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('page_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Treść i sekcje')
                            ->icon('heroicon-o-squares-2x2')
                            ->schema([
                                Section::make('Podstawowe informacje')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label('Tytuł strony (H1)')
                                            ->required()
                                            ->maxLength(200)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, Set $set, ?Page $record): void {
                                                if ($record === null && filled($state)) {
                                                    $set('slug', Str::slug($state));
                                                }
                                            }),
                                        TextInput::make('slug')
                                            ->label('Adres URL (slug)')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(200),
                                        Select::make('parent_id')
                                            ->label('Strona nadrzędna')
                                            ->relationship('parent', 'slug')
                                            ->getOptionLabelFromRecordUsing(fn (Page $record): string => (string) $record->title)
                                            ->searchable()
                                            ->preload()
                                            ->nullable(),
                                        Select::make('template')
                                            ->label('Szablon układu')
                                            ->options([
                                                'default' => 'Domyślny',
                                                'home' => 'Strona główna',
                                                'full-width' => 'Pełna szerokość',
                                            ])
                                            ->default('default')
                                            ->required(),
                                        Textarea::make('excerpt')
                                            ->label('Krótkie wprowadzenie (lead)')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),

                                PageBlocks::make('blocks'),
                            ]),

                        Tab::make('Publikacja i załączniki')
                            ->icon('heroicon-o-paper-airplane')
                            ->columns(2)
                            ->schema([
                                Select::make('status')
                                    ->label('Status publikacji')
                                    ->options(fn (): array => auth()->user()?->canPublishContent()
                                        ? ContentStatus::options()
                                        : ContentStatus::authorOptions())
                                    ->default(ContentStatus::Draft->value)
                                    ->required(),
                                DateTimePicker::make('published_at')
                                    ->label('Data publikacji / harmonogram')
                                    ->native(false),
                                Toggle::make('is_homepage')
                                    ->label('Ustaw jako stronę główną')
                                    ->visible(fn (): bool => (bool) auth()->user()?->canPublishContent()),
                                TextInput::make('sort_order')
                                    ->label('Kolejność')
                                    ->numeric()
                                    ->default(0),
                                SpatieMediaLibraryFileUpload::make('featured')
                                    ->label('Zdjęcie wyróżniające (OG / nagłówek)')
                                    ->collection('featured')
                                    ->image()
                                    ->maxSize((int) config('cms.uploads.max_image_kb', 8192))
                                    ->acceptedFileTypes(config('cms.uploads.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp']))
                                    ->customProperties(fn () => ['alt' => '']),
                                SpatieMediaLibraryFileUpload::make('attachments')
                                    ->label('Załączniki do strony (PDF/DOCX)')
                                    ->collection('attachments')
                                    ->multiple()
                                    ->maxSize((int) config('cms.uploads.max_document_kb', 25600))
                                    ->acceptedFileTypes(config('cms.uploads.allowed_document_mimes', ['application/pdf'])),
                            ]),

                        Tab::make('SEO i OpenGraph')
                            ->icon('heroicon-o-magnifying-glass')
                            ->schema([
                                TextInput::make('seo_meta.title')
                                    ->label('Tytuł SEO (meta title)')
                                    ->maxLength(70),
                                Textarea::make('seo_meta.description')
                                    ->label('Opis SEO (meta description)')
                                    ->rows(3)
                                    ->maxLength(160),
                                Toggle::make('seo_meta.noindex')
                                    ->label('Ukryj przed wyszukiwarkami (noindex)')
                                    ->default(false),
                            ]),

                        Tab::make('Strażnik WCAG')
                            ->icon('heroicon-o-shield-check')
                            ->visible(fn (): bool => (bool) config('cms.features.jst_wcag', true))
                            ->schema([
                                Placeholder::make('wcag_summary')
                                    ->label('Ostatni wynik audytu WCAG 2.1 AA')
                                    ->content(function (?Page $record): string {
                                        if (! $record || empty($record->wcag_report)) {
                                            return 'Audyt uruchomi się automatycznie podczas zapisywania strony.';
                                        }
                                        $report = $record->wcag_report;
                                        $status = ($report['passed'] ?? false) ? 'ZALICZONY' : 'WYMAGA POPRAWY';
                                        $errors = count($report['errors'] ?? []);
                                        $warnings = count($report['warnings'] ?? []);

                                        return "Status: {$status} | Wynik: ".($report['score'] ?? 0)."/100 | Błędy krytyczne: {$errors} | Ostrzeżenia: {$warnings}";
                                    }),
                                Placeholder::make('wcag_details')
                                    ->label('Szczegóły uwag')
                                    ->content(function (?Page $record): string {
                                        $report = $record?->wcag_report ?? [];
                                        $lines = array_merge(
                                            array_map(fn (string $e): string => '[BŁĄD] '.$e, $report['errors'] ?? []),
                                            array_map(fn (string $w): string => '[UWAGA] '.$w, $report['warnings'] ?? []),
                                        );

                                        return empty($lines) ? 'Brak wykrytych problemów dostępności.' : implode(' | ', $lines);
                                    }),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Tytuł')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('URL')
                    ->prefix('/')
                    ->searchable(),
                IconColumn::make('is_homepage')
                    ->label('Główna')
                    ->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus $state): string => $state->label())
                    ->color(fn (ContentStatus $state): string => $state->color()),
                TextColumn::make('wcag_report.score')
                    ->label('WCAG')
                    ->suffix('/100')
                    ->visible(fn (): bool => (bool) config('cms.features.jst_wcag', true)),
                TextColumn::make('published_at')
                    ->label('Publikacja')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Zmiana')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ContentStatus::options()),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Podgląd')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Page $record): string => $record->status === ContentStatus::Published
                        ? $record->getPublicUrl()
                        : route('cms.pages.preview', ['token' => $record->preview_token]))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
