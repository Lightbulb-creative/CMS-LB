<?php

declare(strict_types=1);

namespace Cms\Core\Blocks;

use Cms\Core\Models\Category;
use Cms\Core\Models\Gallery;
use Cms\Core\Services\WcagAuditorService;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;

class PageBlocks
{
    public static function make(string $name = 'blocks'): Builder
    {
        return Builder::make($name)
            ->label('Sekcje strony (układ kontrolowany)')
            ->addActionLabel('Dodaj sekcję')
            ->collapsible()
            ->cloneable()
            ->blockNumbers(false)
            ->blocks([
                Block::make('hero')
                    ->label('Sekcja powitalna (Hero)')
                    ->icon('heroicon-o-sparkles')
                    ->schema([
                        TextInput::make('heading')
                            ->label('Nagłówek sekcji (H2)')
                            ->required()
                            ->maxLength(160),
                        Textarea::make('subheading')
                            ->label('Podtytuł / wprowadzenie')
                            ->rows(2)
                            ->maxLength(400),
                        TextInput::make('cta_label')
                            ->label('Tekst przycisku (opcjonalnie)')
                            ->maxLength(60),
                        TextInput::make('cta_url')
                            ->label('Adres przycisku')
                            ->maxLength(255),
                        FileUpload::make('image')
                            ->label('Zdjęcie w tle / wyróżnione')
                            ->image()
                            ->disk('public')
                            ->directory('cms/blocks')
                            ->maxSize((int) config('cms.uploads.max_image_kb', 8192))
                            ->acceptedFileTypes(config('cms.uploads.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp'])),
                        Toggle::make('is_decorative')
                            ->label('Zdjęcie wyłącznie dekoracyjne (bez opisu ALT)')
                            ->live()
                            ->default(false),
                        TextInput::make('image_alt')
                            ->label('Tekst alternatywny zdjęcia (WCAG ALT)')
                            ->helperText('Opisz krótko, co przedstawia zdjęcie dla osób korzystających z czytników ekranu.')
                            ->required(fn (Get $get): bool => filled($get('image')) && ! $get('is_decorative'))
                            ->visible(fn (Get $get): bool => ! $get('is_decorative'))
                            ->maxLength(255),
                    ]),

                Block::make('rich_text')
                    ->label('Treść tekstowa')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextInput::make('heading')
                            ->label('Nagłówek sekcji H2 (opcjonalnie)')
                            ->maxLength(160),
                        RichEditor::make('body')
                            ->label('Treść (dozwolone nagłówki H2–H4)')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'h2',
                                'h3',
                                'bulletList',
                                'orderedList',
                                'link',
                                'blockquote',
                                'table',
                                'undo',
                                'redo',
                            ])
                            ->required(),
                    ]),

                Block::make('image_with_text')
                    ->label('Zdjęcie z tekstem')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        TextInput::make('heading')
                            ->label('Nagłówek sekcji (H2)')
                            ->maxLength(160),
                        Select::make('alignment')
                            ->label('Położenie zdjęcia')
                            ->options([
                                'left' => 'Zdjęcie po lewej',
                                'right' => 'Zdjęcie po prawej',
                            ])
                            ->default('left')
                            ->required(),
                        FileUpload::make('image')
                            ->label('Zdjęcie')
                            ->image()
                            ->required()
                            ->disk('public')
                            ->directory('cms/blocks')
                            ->maxSize((int) config('cms.uploads.max_image_kb', 8192))
                            ->acceptedFileTypes(config('cms.uploads.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp'])),
                        Toggle::make('is_decorative')
                            ->label('Zdjęcie wyłącznie dekoracyjne')
                            ->live()
                            ->default(false),
                        TextInput::make('image_alt')
                            ->label('Tekst alternatywny (WCAG ALT)')
                            ->required(fn (Get $get): bool => ! $get('is_decorative'))
                            ->visible(fn (Get $get): bool => ! $get('is_decorative'))
                            ->maxLength(255),
                        TextInput::make('caption')
                            ->label('Podpis pod zdjęciem (opcjonalnie)')
                            ->maxLength(255),
                        RichEditor::make('body')
                            ->label('Tekst obok zdjęcia')
                            ->toolbarButtons(['bold', 'italic', 'h3', 'bulletList', 'orderedList', 'link'])
                            ->required(),
                    ]),

                Block::make('cards_grid')
                    ->label('Siatka kafelków / skrótów')
                    ->icon('heroicon-o-squares-2x2')
                    ->schema([
                        TextInput::make('heading')
                            ->label('Nagłówek sekcji (H2)')
                            ->maxLength(160),
                        Select::make('columns')
                            ->label('Liczba kolumn na desktopie')
                            ->options([
                                '2' => '2 kolumny',
                                '3' => '3 kolumny',
                                '4' => '4 kolumny',
                            ])
                            ->default('3'),
                        Repeater::make('items')
                            ->label('Kafelki')
                            ->schema([
                                TextInput::make('title')->label('Tytuł kafelka')->required()->maxLength(120),
                                Textarea::make('text')->label('Krótki opis')->rows(2)->maxLength(300),
                                TextInput::make('url')->label('Link docelowy (opcjonalnie)')->maxLength(255),
                                TextInput::make('link_label')->label('Etykieta linku (WCAG — opisowa)')->maxLength(80),
                            ])
                            ->minItems(1)
                            ->maxItems(12)
                            ->collapsible(),
                    ]),

                Block::make('attachments_list')
                    ->label('Lista załączników (PDF/DOCX)')
                    ->icon('heroicon-o-paper-clip')
                    ->schema([
                        TextInput::make('heading')
                            ->label('Nagłówek sekcji (H2)')
                            ->default('Dokumenty do pobrania')
                            ->maxLength(160),
                        Repeater::make('items')
                            ->label('Pliki')
                            ->schema([
                                TextInput::make('title')->label('Opisowa nazwa dokumentu (WCAG)')->required()->maxLength(200),
                                FileUpload::make('file')
                                    ->label('Plik dokumentu')
                                    ->required()
                                    ->disk('public')
                                    ->directory('cms/documents')
                                    ->maxSize((int) config('cms.uploads.max_document_kb', 25600))
                                    ->acceptedFileTypes(config('cms.uploads.allowed_document_mimes', ['application/pdf'])),
                            ])
                            ->minItems(1)
                            ->collapsible(),
                    ]),

                Block::make('accordion_faq')
                    ->label('Akordeon / FAQ')
                    ->icon('heroicon-o-question-mark-circle')
                    ->schema([
                        TextInput::make('heading')
                            ->label('Nagłówek sekcji (H2)')
                            ->default('Najczęściej zadawane pytania')
                            ->maxLength(160),
                        Repeater::make('items')
                            ->label('Pozycje')
                            ->schema([
                                TextInput::make('question')->label('Pytanie / Nagłówek')->required()->maxLength(200),
                                RichEditor::make('answer')
                                    ->label('Odpowiedź')
                                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link'])
                                    ->required(),
                            ])
                            ->minItems(1)
                            ->collapsible(),
                    ]),

                Block::make('cta_banner')
                    ->label('Baner wyróżniony (CTA)')
                    ->icon('heroicon-o-megaphone')
                    ->schema([
                        TextInput::make('heading')->label('Nagłówek (H2)')->required()->maxLength(160),
                        Textarea::make('text')->label('Treść komunikatu')->rows(2)->maxLength(400),
                        TextInput::make('button_label')->label('Tekst przycisku')->required()->maxLength(80),
                        TextInput::make('button_url')->label('Adres docelowy')->required()->maxLength(255),
                    ]),

                Block::make('latest_posts')
                    ->label('Najnowsze aktualności (automatyczne)')
                    ->icon('heroicon-o-newspaper')
                    ->schema([
                        TextInput::make('heading')->label('Nagłówek sekcji (H2)')->default('Aktualności')->maxLength(160),
                        Select::make('category_id')
                            ->label('Kategoria (puste = wszystkie)')
                            ->options(fn (): array => Category::query()->forPosts()->get()->mapWithKeys(fn (Category $c): array => [$c->id => $c->name])->all())
                            ->searchable()
                            ->nullable(),
                        Select::make('limit')
                            ->label('Liczba wpisów')
                            ->options([3 => '3 wpisy', 6 => '6 wpisów', 9 => '9 wpisów'])
                            ->default(3),
                    ]),

                Block::make('upcoming_events')
                    ->label('Nadchodzące wydarzenia (automatyczne)')
                    ->icon('heroicon-o-calendar-days')
                    ->schema([
                        TextInput::make('heading')->label('Nagłówek sekcji (H2)')->default('Nadchodzące wydarzenia')->maxLength(160),
                        Select::make('limit')
                            ->label('Liczba wydarzeń')
                            ->options([3 => '3 wydarzenia', 6 => '6 wydarzeń'])
                            ->default(3),
                    ]),

                Block::make('gallery_embed')
                    ->label('Osadzona galeria zdjęć')
                    ->icon('heroicon-o-rectangle-stack')
                    ->schema([
                        Select::make('gallery_id')
                            ->label('Wybierz galerię')
                            ->options(fn (): array => Gallery::query()->published()->get()->mapWithKeys(fn (Gallery $g): array => [$g->id => $g->title])->all())
                            ->searchable()
                            ->required(),
                    ]),

                Block::make('contact_form')
                    ->label('Formularz kontaktowy (RODO)')
                    ->icon('heroicon-o-envelope')
                    ->schema([
                        TextInput::make('heading')->label('Nagłówek formularza (H2)')->default('Formularz kontaktowy')->maxLength(160),
                        Textarea::make('intro')->label('Krótkie wprowadzenie (opcjonalnie)')->rows(2),
                        TextInput::make('form_key')->label('Klucz formularza')->default('contact')->required()->maxLength(50),
                    ]),

                Block::make('safe_embed')
                    ->label('Bezpieczne osadzenie (YouTube / Mapa)')
                    ->icon('heroicon-o-play-circle')
                    ->schema([
                        TextInput::make('title')
                            ->label('Opisowa nazwa osadzenia (WCAG iframe title)')
                            ->required()
                            ->maxLength(160),
                        TextInput::make('embed_url')
                            ->label('Adres HTTPS do osadzenia (wyłącznie zaufane domeny)')
                            ->helperText('Dozwolone domeny: '.implode(', ', (array) config('cms.allowed_embed_hosts', [])))
                            ->url()
                            ->required()
                            ->rule(static function () {
                                return static function (string $attribute, mixed $value, \Closure $fail): void {
                                    if (! app(WcagAuditorService::class)->isAllowedEmbedHost((string) $value)) {
                                        $fail('Podana domena nie znajduje się na białej liście bezpiecznych źródeł.');
                                    }
                                };
                            }),
                    ]),
            ]);
    }
}
