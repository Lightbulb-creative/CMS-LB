<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Filament\Resources\PostResource\Pages;
use Cms\Core\Models\Category;
use Cms\Core\Models\Post;
use Cms\Core\Models\Site;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationLabel = 'Aktualności';

    protected static ?string $modelLabel = 'Aktualność';

    protected static ?string $pluralModelLabel = 'Aktualności';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return ! (bool) auth()->user()?->isSuperAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && ! $user->isSuperAdmin() && $user->site_id !== null) {
            $query->where('site_id', $user->site_id);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Treść aktualności')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('site_id')
                            ->label('Strona docelowa')
                            ->options(fn (): array => Site::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->default(fn (): ?int => auth()->user()?->site_id ?? Site::query()->value('id'))
                            ->required()
                            ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->label('Tytuł aktualności')
                            ->required()
                            ->maxLength(220)
                            ->columnSpanFull(),
                        Select::make('categories')
                            ->label('Kategoria')
                            ->relationship('categories', 'slug', fn ($query) => $query->forPosts())
                            ->getOptionLabelFromRecordUsing(fn (Category $record): string => (string) $record->name)
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('name')->label('Nazwa kategorii')->required()->maxLength(120),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $cat = Category::create([
                                    'type' => 'post',
                                    'name' => $data['name'],
                                    'slug' => Str::slug((string) $data['name']),
                                ]);

                                return $cat->id;
                            }),
                        Select::make('status')
                            ->label('Status')
                            ->options(fn (): array => auth()->user()?->canPublishContent()
                                ? [
                                    ContentStatus::Published->value => 'Opublikowano (widoczne na stronie)',
                                    ContentStatus::InReview->value => 'Do akceptacji',
                                    ContentStatus::Draft->value => 'Szkic (ukryte)',
                                ]
                                : ContentStatus::authorOptions())
                            ->default(fn (): string => auth()->user()?->canPublishContent()
                                ? ContentStatus::Published->value
                                : ContentStatus::Draft->value)
                            ->required(),
                        Textarea::make('excerpt')
                            ->label('Krótki opis (widoczny na liście aktualności)')
                            ->rows(2)
                            ->columnSpanFull(),
                        RichEditor::make('content')
                            ->label('Pełna treść komunikatu')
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
                                'undo',
                                'redo',
                            ])
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Zdjęcie, załączniki i publikacja')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('featured')
                            ->label('Zdjęcie główne (opcjonalnie)')
                            ->collection('featured')
                            ->image()
                            ->maxSize((int) config('cms.uploads.max_image_kb', 8192))
                            ->acceptedFileTypes(config('cms.uploads.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp'])),
                        TextInput::make('seo_meta.featured_alt')
                            ->label('Opis alternatywny zdjęcia (WCAG ALT)')
                            ->helperText('Krótki opis dla osób niewidomych — np. „Nowe oświetlenie przy ul. Kieleckiej”.')
                            ->maxLength(255),
                        SpatieMediaLibraryFileUpload::make('attachments')
                            ->label('Załączniki do pobrania (PDF, DOCX)')
                            ->collection('attachments')
                            ->multiple()
                            ->maxSize((int) config('cms.uploads.max_document_kb', 25600))
                            ->acceptedFileTypes(config('cms.uploads.allowed_document_mimes', ['application/pdf']))
                            ->columnSpanFull(),
                        DateTimePicker::make('published_at')
                            ->label('Data publikacji (puste = teraz)')
                            ->native(false),
                        Toggle::make('is_pinned')
                            ->label('Wyróżnij jako główny artykuł na samej górze'),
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
                    ->sortable()
                    ->limit(65),
                TextColumn::make('site.name')
                    ->label('Strona')
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
                    ->sortable(),
                TextColumn::make('categories.name')
                    ->label('Kategoria')
                    ->badge(),
                IconColumn::make('is_pinned')
                    ->label('Wyróżniona')
                    ->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus $state): string => $state->label())
                    ->color(fn (ContentStatus $state): string => $state->color()),
                TextColumn::make('published_at')
                    ->label('Data publikacji')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('site_id')
                    ->label('Strona')
                    ->options(fn (): array => Site::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        ContentStatus::Published->value => 'Opublikowano',
                        ContentStatus::InReview->value => 'Do akceptacji',
                        ContentStatus::Draft->value => 'Szkic',
                    ]),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Podgląd')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Post $record): string => $record->status === ContentStatus::Published
                        ? route('cms.posts.show', ['slug' => $record->slug], absolute: false)
                        : route('cms.posts.preview', ['token' => $record->preview_token], absolute: false))
                    ->openUrlInNewTab(),
                EditAction::make()->label('Edytuj'),
                DeleteAction::make()->label('Usuń'),
            ])
            ->defaultSort('published_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
