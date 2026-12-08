<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Widgets;

use App\Models\User;
use Cms\Core\Models\Event;
use Cms\Core\Models\Post;
use Cms\Core\Models\Site;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CmsOverviewWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();

        if ($user?->isSuperAdmin()) {
            $sitesCount = Site::query()->where('is_active', true)->count();
            $clientUsersCount = User::query()->whereNotNull('site_id')->count();

            return [
                Stat::make('Aktywne strony klientów', (string) $sitesCount)
                    ->description('Kliknij Strony (Klienci), aby zarządzać wybraną stroną')
                    ->color('primary'),
                Stat::make('Użytkownicy na stronach klientów', (string) $clientUsersCount)
                    ->description('Admini klientów, Redaktorzy i Autorzy')
                    ->color('success'),
            ];
        }

        $siteId = $user?->site_id;
        $postsQuery = Post::query()->when($siteId, fn ($q) => $q->where('site_id', $siteId));
        $eventsQuery = Event::query()->when($siteId, fn ($q) => $q->where('site_id', $siteId));

        $publishedPosts = (clone $postsQuery)->published()->count();
        $draftPosts = (clone $postsQuery)->whereIn('status', ['draft', 'in_review'])->count();
        $upcomingEvents = (clone $eventsQuery)->upcoming()->count();

        return [
            Stat::make('Opublikowane aktualności', (string) $publishedPosts)
                ->description($draftPosts > 0 ? "Szkice / do akceptacji: {$draftPosts}" : 'Wszystkie aktualności opublikowane')
                ->color('success'),
            Stat::make('Nadchodzące wydarzenia', (string) $upcomingEvents)
                ->description('Widoczne w kalendarzu na stronie')
                ->color('info'),
        ];
    }
}
