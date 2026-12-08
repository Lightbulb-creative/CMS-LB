<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\SiteResource\Pages;

use Cms\Core\Filament\Resources\SiteResource;
use Cms\Core\Models\Site;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewSite extends ViewRecord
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
            ActionGroup::make([
                EditAction::make()
                    ->label('Edytuj ustawienia techniczne strony')
                    ->icon('heroicon-o-wrench-screwdriver'),
            ])
                ->label('Ustawienia techniczne')
                ->icon('heroicon-o-ellipsis-vertical')
                ->color('gray'),
        ];
    }
}
