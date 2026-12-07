<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\Pages;

use Cms\Core\Filament\Resources\SiteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSite extends CreateRecord
{
    protected static string $resource = SiteResource::class;
}
