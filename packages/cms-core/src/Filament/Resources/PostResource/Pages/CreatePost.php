<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\PostResource\Pages;

use Cms\Core\Filament\Concerns\EnforcesContentSecurityAndWcag;
use Cms\Core\Filament\Resources\PostResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    use EnforcesContentSecurityAndWcag;

    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();

        return $this->processContentPayload($data, 'content');
    }
}
