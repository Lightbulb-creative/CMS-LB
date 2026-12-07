<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class ManagePasskeys extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-finger-print';

    protected static string|UnitEnum|null $navigationGroup = 'Bezpieczeństwo i System';

    protected static ?string $navigationLabel = 'Klucze dostępu (Passkeys)';

    protected static ?string $title = 'Moje klucze dostępu (Passkeys / Biometria)';

    protected static ?int $navigationSort = 3;

    protected string $view = 'cms::filament.pages.manage-passkeys';

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) config('cms.security.passkeys_enabled', true);
    }
}
