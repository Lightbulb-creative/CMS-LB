<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\ContactSubmissionResource\Pages;

use Cms\Core\Filament\Resources\ContactSubmissionResource;
use Filament\Resources\Pages\ManageRecords;

class ManageContactSubmissions extends ManageRecords
{
    protected static string $resource = ContactSubmissionResource::class;
}
