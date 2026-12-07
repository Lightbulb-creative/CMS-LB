<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\ActivityLogResource\Pages;

use Cms\Core\Filament\Resources\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;
}
