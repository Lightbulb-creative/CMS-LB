<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\AlertResource\Pages;

use Cms\Core\Filament\Resources\AlertResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAlerts extends ManageRecords
{
    protected static string $resource = AlertResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
