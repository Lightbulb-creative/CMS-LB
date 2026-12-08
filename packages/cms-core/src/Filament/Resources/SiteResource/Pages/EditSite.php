<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\Pages;

use Cms\Core\Filament\Resources\SiteResource;
use Cms\Core\Models\Site;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditSite extends EditRecord
{
    protected static string $resource = SiteResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var Site $record */
        $record = $this->getRecord();

        return $record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Usuń stronę'),
        ];
    }
}
