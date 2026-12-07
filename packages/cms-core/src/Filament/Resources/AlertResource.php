<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Enums\AlertSeverity;
use Cms\Core\Filament\Resources\AlertResource\Pages\ManageAlerts;
use Cms\Core\Models\Alert;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class AlertResource extends Resource
{
    protected static ?string $model = Alert::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static string|UnitEnum|null $navigationGroup = 'Komunikacja';

    protected static ?string $navigationLabel = 'Pilne komunikaty / Alerty';

    protected static ?string $modelLabel = 'Komunikat';

    protected static ?string $pluralModelLabel = 'Pilne komunikaty';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('cms.features.alerts', true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Nagłówek komunikatu')->required()->maxLength(160),
            Select::make('severity')
                ->label('Poziom ważności')
                ->options(AlertSeverity::options())
                ->default(AlertSeverity::Warning->value)
                ->required(),
            Textarea::make('message')->label('Treść komunikatu')->rows(2)->columnSpanFull(),
            TextInput::make('cta_label')->label('Etykieta linku (opcjonalnie)')->maxLength(80),
            TextInput::make('cta_url')->label('Adres linku')->maxLength(255),
            DateTimePicker::make('starts_at')->label('Aktywny od')->native(false),
            DateTimePicker::make('ends_at')->label('Wygasa (automatycznie wyłączany)')->native(false),
            Toggle::make('is_active')->label('Aktywny teraz')->default(true),
            Toggle::make('is_dismissible')->label('Użytkownik może zamknąć pasek')->default(true),
            TextInput::make('priority')->label('Priorytet (wyższy = pierwszy)')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ToggleColumn::make('is_active')->label('Aktywny (1 klik)'),
                TextColumn::make('title')->label('Komunikat')->searchable(),
                TextColumn::make('severity')
                    ->label('Ważność')
                    ->badge()
                    ->formatStateUsing(fn (AlertSeverity $state): string => $state->label())
                    ->color(fn (AlertSeverity $state): string => $state->color()),
                TextColumn::make('ends_at')->label('Wygasa')->dateTime('d.m.Y H:i')->placeholder('Bezterminowo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('priority', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAlerts::route('/'),
        ];
    }
}
