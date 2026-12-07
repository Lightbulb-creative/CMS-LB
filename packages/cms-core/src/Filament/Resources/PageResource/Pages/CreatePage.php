<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\PageResource\Pages;

use Cms\Core\Filament\Concerns\EnforcesContentSecurityAndWcag;
use Cms\Core\Filament\Resources\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    use EnforcesContentSecurityAndWcag;

    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();

        return $this->processContentPayload($data);
    }
}
