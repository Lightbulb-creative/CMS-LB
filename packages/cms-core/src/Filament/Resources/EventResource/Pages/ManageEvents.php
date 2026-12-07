<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\EventResource\Pages;

use Cms\Core\Filament\Concerns\EnforcesContentSecurityAndWcag;
use Cms\Core\Filament\Resources\EventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEvents extends ManageRecords
{
    use EnforcesContentSecurityAndWcag;

    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(fn (array $data): array => $this->processContentPayload(
                    array_merge($data, ['author_id' => auth()->id()]),
                    'description'
                )),
        ];
    }
}
