<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Pages;

use BackedEnum;
use Cms\Core\Enums\RoleName;
use Cms\Core\Settings\GeneralSettings;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class ManageGeneralSettings extends SettingsPage
{
    protected static string $settings = GeneralSettings::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Wygląd i nawigacja';

    protected static ?string $navigationLabel = 'Globalne ustawienia strony';

    protected static ?string $title = 'Globalne ustawienia strony';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::ClientAdmin->value,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tożsamość serwisu')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('site_name')->label('Nazwa serwisu')->required()->maxLength(160),
                    TextInput::make('tagline')->label('Podtytuł / hasło')->maxLength(220),
                    TextInput::make('organization_name')->label('Pełna nazwa instytucji / firmy')->required()->maxLength(220),
                    TextInput::make('address')->label('Adres siedziby')->maxLength(255),
                    TextInput::make('phone')->label('Telefon kontaktowy')->maxLength(60),
                    TextInput::make('email')->label('Adres e-mail')->email()->maxLength(160),
                    Textarea::make('office_hours')->label('Godziny pracy / urzędowania')->rows(3)->columnSpanFull(),
                ]),

            Section::make('Dane rejestrowe i linki publiczne (JST / Firma)')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('nip')->label('NIP')->maxLength(30),
                    TextInput::make('regon')->label('REGON')->maxLength(30),
                    TextInput::make('bip_url')->label('Adres BIP (Biuletyn Informacji Publicznej)')->url()->maxLength(255),
                    TextInput::make('epuap_url')->label('Adres skrzynki ePUAP')->url()->maxLength(255),
                    TextInput::make('edoreczenia_address')->label('Adres do e-Doręczeń')->maxLength(120)->columnSpanFull(),
                    Repeater::make('social_links')
                        ->label('Linki zewnętrzne / media społecznościowe')
                        ->schema([
                            TextInput::make('label')->label('Nazwa (np. Facebook, YouTube)')->required(),
                            TextInput::make('url')->label('Adres URL')->url()->required(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),

            Section::make('Domyślne SEO, stopka i klauzula RODO')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('default_seo_title')->label('Domyślny meta title')->maxLength(70),
                    Textarea::make('default_seo_description')->label('Domyślny meta description')->rows(2)->maxLength(160),
                    TextInput::make('footer_text')->label('Tekst w stopce')->maxLength(255),
                    Textarea::make('rodo_clause')->label('Klauzula informacyjna RODO (pod formularzem kontaktowym)')->rows(4),
                ]),
        ]);
    }
}
