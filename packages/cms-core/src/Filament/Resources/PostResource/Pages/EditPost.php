<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources\PostResource\Pages;

use Cms\Core\Enums\ContentStatus;
use Cms\Core\Filament\Concerns\EnforcesContentSecurityAndWcag;
use Cms\Core\Filament\Resources\PostResource;
use Cms\Core\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    use EnforcesContentSecurityAndWcag;

    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Podgląd na stronie')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(function (): string {
                    /** @var Post $record */
                    $record = $this->getRecord();

                    return $record->status === ContentStatus::Published
                        ? route('cms.posts.show', ['slug' => $record->slug], absolute: false)
                        : route('cms.posts.preview', ['token' => $record->preview_token], absolute: false);
                })
                ->openUrlInNewTab(),
            DeleteAction::make()->label('Usuń'),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->processContentPayload($data, 'content');
    }
}
