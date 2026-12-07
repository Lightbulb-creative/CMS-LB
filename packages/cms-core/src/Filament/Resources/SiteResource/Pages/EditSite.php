<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\Pages;

use Cms\Core\Filament\Resources\SiteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSite extends EditRecord
{
    protected static string $resource = SiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Usuń stronę'),
        ];
    }
}
