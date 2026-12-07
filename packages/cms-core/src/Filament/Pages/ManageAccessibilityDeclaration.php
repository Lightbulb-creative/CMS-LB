<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Pages;

use BackedEnum;
use Cms\Core\Enums\RoleName;
use Cms\Core\Settings\AccessibilityDeclarationSettings;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class ManageAccessibilityDeclaration extends SettingsPage
{
    protected static string $settings = AccessibilityDeclarationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|UnitEnum|null $navigationGroup = 'JST i Dostępność (WCAG)';

    protected static ?string $navigationLabel = 'Deklaracja dostępności';

    protected static ?string $title = 'Deklaracja dostępności (WCAG 2.1 AA / gov.pl)';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('cms.features.jst_wcag', true);
    }

    public static function canAccess(): bool
    {
        return (bool) config('cms.features.jst_wcag', true)
            && (bool) auth()->user()?->hasAnyRole([
                RoleName::SuperAdmin->value,
                RoleName::ClientAdmin->value,
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Podstawowe dane podmiotu i status zgodności')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('entity_name')->label('Nazwa podmiotu publicznego')->required(),
                    TextInput::make('website_url')->label('Adres strony internetowej')->url()->required(),
                    DatePicker::make('published_date')->label('Data publikacji strony')->required()->native(false),
                    DatePicker::make('last_updated_date')->label('Data ostatniej istotnej aktualizacji')->required()->native(false),
                    Select::make('compliance_status')
                        ->label('Status pod względem zgodności z ustawą')
                        ->options([
                            'compliant' => 'Zgodna z ustawą o dostępności cyfrowej',
                            'partially_compliant' => 'Częściowo zgodna z ustawą o dostępności cyfrowej',
                            'non_compliant' => 'Niezgodna z ustawą o dostępności cyfrowej',
                        ])
                        ->required(),
                    Select::make('preparation_method')
                        ->label('Sposób sporządzenia deklaracji')
                        ->options([
                            'self_assessment' => 'Samoocena przeprowadzona przez podmiot publiczny',
                            'external_audit' => 'Badanie przeprowadzone przez podmiot zewnętrzny',
                        ])
                        ->required(),
                    DatePicker::make('preparation_date')->label('Data sporządzenia deklaracji')->required()->native(false),
                    DatePicker::make('last_review_date')->label('Data ostatniego przeglądu deklaracji')->required()->native(false),
                    Textarea::make('non_compliant_content')
                        ->label('Treści niedostępne / wyłączenia (jeśli częściowo zgodna)')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Koordynator dostępności i informacje dodatkowe')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('coordinator_name')->label('Imię i nazwisko / stanowisko'),
                    TextInput::make('coordinator_email')->label('E-mail kontaktowy')->email(),
                    TextInput::make('coordinator_phone')->label('Telefon'),
                    Textarea::make('architectural_accessibility')
                        ->label('Dostępność architektoniczna siedziby')
                        ->rows(4)
                        ->columnSpanFull(),
                    Textarea::make('communication_accessibility')
                        ->label('Dostępność komunikacyjno-informacyjna (PJM, pętla indukcyjna)')
                        ->rows(3)
                        ->columnSpanFull(),
                    Textarea::make('mobile_apps_info')
                        ->label('Informacja o aplikacjach mobilnych')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
