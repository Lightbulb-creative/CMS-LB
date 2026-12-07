<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Filament\Resources\ContactSubmissionResource\Pages\ManageContactSubmissions;
use Cms\Core\Models\ContactSubmission;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ContactSubmissionResource extends Resource
{
    protected static ?string $model = ContactSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static string|UnitEnum|null $navigationGroup = 'Komunikacja';

    protected static ?string $navigationLabel = 'Zgłoszenia z formularzy';

    protected static ?string $modelLabel = 'Zgłoszenie';

    protected static ?string $pluralModelLabel = 'Zgłoszenia kontaktowe';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('cms.features.contact_forms', true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sender_name')->label('Nadawca')->disabled(),
            TextInput::make('sender_email')->label('E-mail')->disabled(),
            TextInput::make('sender_phone')->label('Telefon')->disabled(),
            TextInput::make('subject')->label('Temat')->disabled(),
            Textarea::make('message')->label('Wiadomość')->rows(5)->disabled()->columnSpanFull(),
            Select::make('status')
                ->label('Status obsługi')
                ->options([
                    'new' => 'Nowe',
                    'in_progress' => 'W trakcie',
                    'closed' => 'Zamknięte',
                ])
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Data')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('form_key')->label('Formularz')->badge(),
                TextColumn::make('sender_name')->label('Nadawca'),
                TextColumn::make('subject')->label('Temat')->limit(40),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'new' => 'Nowe',
                        'in_progress' => 'W trakcie',
                        default => 'Zamknięte',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'in_progress' => 'info',
                        default => 'success',
                    }),
                TextColumn::make('retain_until')->label('Auto-usunięcie RODO')->date('d.m.Y'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContactSubmissions::route('/'),
        ];
    }
}
