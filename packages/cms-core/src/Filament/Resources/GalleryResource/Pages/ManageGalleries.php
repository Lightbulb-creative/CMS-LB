<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\GalleryResource\Pages;

use Cms\Core\Filament\Resources\GalleryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGalleries extends ManageRecords
{
    protected static string $resource = GalleryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
