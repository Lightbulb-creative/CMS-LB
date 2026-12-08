<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\RelationManagers;

use Cms\Core\Enums\ContentStatus;
use Cms\Core\Models\Category;
use Cms\Core\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PostsRelationManager extends RelationManager
{
    protected static string $relationship = 'posts';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Aktualności tej strony';

    protected static ?string $modelLabel = 'Aktualność';

    protected static ?string $pluralModelLabel = 'Aktualności';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Tytuł aktualności')->required()->maxLength(220)->columnSpanFull(),
            Select::make('categories')
                ->label('Kategoria')
                ->relationship('categories', 'slug', fn ($q) => $q->forPosts())
                ->getOptionLabelFromRecordUsing(fn (Category $c): string => (string) $c->name)
                ->multiple()
                ->preload(),
            Select::make('status')
                ->label('Status')
                ->options([
                    ContentStatus::Published->value => 'Opublikowano',
                    ContentStatus::InReview->value => 'Do akceptacji',
                    ContentStatus::Draft->value => 'Szkic',
                ])
                ->default(ContentStatus::Published->value)
                ->required(),
            Textarea::make('excerpt')->label('Krótki opis')->rows(2)->columnSpanFull(),
            RichEditor::make('content')
                ->label('Treść')
                ->toolbarButtons(['bold', 'italic', 'h2', 'h3', 'bulletList', 'orderedList', 'link'])
                ->required()
                ->columnSpanFull(),
            DateTimePicker::make('published_at')->label('Data publikacji')->native(false),
            Toggle::make('is_pinned')->label('Wyróżniona'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Tytuł')->searchable()->sortable()->limit(60),
                TextColumn::make('categories.name')->label('Kategoria')->badge(),
                IconColumn::make('is_pinned')->label('Wyróżniona')->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus $state): string => $state->label())
                    ->color(fn (ContentStatus $state): string => $state->color()),
                TextColumn::make('published_at')->label('Publikacja')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->headerActions([
                CreateAction::make()->label('Dodaj aktualność'),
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
}
