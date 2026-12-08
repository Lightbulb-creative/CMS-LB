<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\RelationManagers;

use Cms\Core\Enums\ContentStatus;
use Cms\Core\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Wydarzenia tej strony';

    protected static ?string $modelLabel = 'Wydarzenie';

    protected static ?string $pluralModelLabel = 'Wydarzenia';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Nazwa wydarzenia')->required()->maxLength(200)->columnSpanFull(),
            DateTimePicker::make('starts_at')->label('Początek')->required()->native(false),
            DateTimePicker::make('ends_at')->label('Koniec (opcjonalnie)')->native(false),
            Toggle::make('is_all_day')->label('Całodniowe'),
            Select::make('status')
                ->label('Status')
                ->options([
                    ContentStatus::Published->value => 'Opublikowano',
                    ContentStatus::InReview->value => 'Do akceptacji',
                    ContentStatus::Draft->value => 'Szkic',
                ])
                ->default(ContentStatus::Published->value)
                ->required(),
            TextInput::make('location_name')->label('Miejsce')->maxLength(160),
            TextInput::make('organizer')->label('Organizator')->maxLength(160),
            RichEditor::make('description')
                ->label('Opis wydarzenia')
                ->toolbarButtons(['bold', 'italic', 'h2', 'h3', 'bulletList', 'orderedList', 'link'])
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Wydarzenie')->searchable()->sortable(),
                TextColumn::make('starts_at')->label('Data')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('location_name')->label('Miejsce')->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus $state): string => $state->label())
                    ->color(fn (ContentStatus $state): string => $state->color()),
            ])
            ->headerActions([
                CreateAction::make()->label('Dodaj wydarzenie'),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Podgląd')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Event $record): string => $record->status === ContentStatus::Published
                        ? route('cms.events.show', ['slug' => $record->slug], absolute: false)
                        : route('cms.events.preview', ['event' => $record->id], absolute: false))
                    ->openUrlInNewTab(),
                EditAction::make()->label('Edytuj'),
                DeleteAction::make()->label('Usuń'),
            ])
            ->defaultSort('starts_at', 'desc');
    }
}
