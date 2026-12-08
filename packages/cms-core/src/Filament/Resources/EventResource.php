<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Filament\Resources\EventResource\Pages\ManageEvents;
use Cms\Core\Models\Event;
use Cms\Core\Models\Site;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Wydarzenia';

    protected static ?string $modelLabel = 'Wydarzenie';

    protected static ?string $pluralModelLabel = 'Wydarzenia';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('cms.features.events', true)
            && ! (bool) auth()->user()?->isSuperAdmin();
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
        return $schema->components([
            Select::make('site_id')
                ->label('Strona docelowa')
                ->options(fn (): array => Site::query()->orderBy('name')->pluck('name', 'id')->all())
                ->default(fn (): ?int => auth()->user()?->site_id ?? Site::query()->value('id'))
                ->required()
                ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
                ->columnSpanFull(),
            TextInput::make('title')
                ->label('Nazwa wydarzenia')
                ->required()
                ->maxLength(200)
                ->columnSpanFull(),
            DateTimePicker::make('starts_at')
                ->label('Data i godzina rozpoczęcia')
                ->required()
                ->native(false),
            DateTimePicker::make('ends_at')
                ->label('Koniec (opcjonalnie)')
                ->native(false),
            Toggle::make('is_all_day')
                ->label('Wydarzenie całodniowe'),
            Select::make('status')
                ->label('Status')
                ->options(fn (): array => auth()->user()?->canPublishContent()
                    ? [
                        ContentStatus::Published->value => 'Opublikowano (widoczne w kalendarzu)',
                        ContentStatus::InReview->value => 'Do akceptacji',
                        ContentStatus::Draft->value => 'Szkic (ukryte)',
                    ]
                    : ContentStatus::authorOptions())
                ->default(fn (): string => auth()->user()?->canPublishContent()
                    ? ContentStatus::Published->value
                    : ContentStatus::Draft->value)
                ->required(),
            TextInput::make('location_name')
                ->label('Miejsce (np. Sala konferencyjna UG)')
                ->maxLength(160),
            TextInput::make('organizer')
                ->label('Organizator')
                ->maxLength(160),
            RichEditor::make('description')
                ->label('Opis wydarzenia')
                ->toolbarButtons(['bold', 'italic', 'h2', 'h3', 'bulletList', 'orderedList', 'link'])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Wydarzenie')->searchable()->sortable(),
                TextColumn::make('site.name')
                    ->label('Strona')
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin())
                    ->sortable(),
                TextColumn::make('starts_at')->label('Data')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('location_name')->label('Miejsce')->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus $state): string => $state->label())
                    ->color(fn (ContentStatus $state): string => $state->color()),
            ])
            ->filters([
                SelectFilter::make('site_id')
                    ->label('Strona')
                    ->options(fn (): array => Site::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin()),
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

    public static function getPages(): array
    {
        return [
            'index' => ManageEvents::route('/'),
        ];
    }
}
