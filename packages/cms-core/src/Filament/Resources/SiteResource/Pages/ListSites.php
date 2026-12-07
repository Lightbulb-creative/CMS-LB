<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\Pages;

use Cms\Core\Filament\Resources\SiteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSites extends ListRecords
{
    protected static string $resource = SiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Dodaj stronę klienta'),
        ];
    }
}
