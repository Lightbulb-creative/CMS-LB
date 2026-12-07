<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\PageResource\Pages;

use Cms\Core\Filament\Concerns\EnforcesContentSecurityAndWcag;
use Cms\Core\Filament\Resources\PageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use EnforcesContentSecurityAndWcag;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->processContentPayload($data);
    }
}
