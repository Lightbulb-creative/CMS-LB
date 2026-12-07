<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\UserResource\Pages;

use Cms\Core\Filament\Resources\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Dodaj użytkownika')
                ->mutateDataUsing(function (array $data): array {
                    // Admin klienta zawsze tworzy użytkowników przypisanych wyłącznie do swojej strony
                    $user = auth()->user();
                    if ($user && ! $user->isSuperAdmin()) {
                        $data['site_id'] = $user->site_id;
                    }

                    return $data;
                }),
        ];
    }
}
