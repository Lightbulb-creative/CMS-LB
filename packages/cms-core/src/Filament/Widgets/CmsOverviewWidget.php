<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Widgets;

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
        $siteId = ($user && ! $user->isSuperAdmin()) ? $user->site_id : null;

        $postsQuery = Post::query()->when($siteId, fn ($q) => $q->where('site_id', $siteId));
        $eventsQuery = Event::query()->when($siteId, fn ($q) => $q->where('site_id', $siteId));

        $publishedPosts = (clone $postsQuery)->published()->count();
        $draftPosts = (clone $postsQuery)->whereIn('status', ['draft', 'in_review'])->count();
        $upcomingEvents = (clone $eventsQuery)->upcoming()->count();

        $stats = [];

        if ($user?->isSuperAdmin()) {
            $sitesCount = Site::query()->where('is_active', true)->count();
            $stats[] = Stat::make('Aktywne strony klientów', (string) $sitesCount)
                ->description('Zarządzanie w zakładce Strony (Klienci)')
                ->color('primary');
        }

        $stats[] = Stat::make('Opublikowane aktualności', (string) $publishedPosts)
            ->description($draftPosts > 0 ? "Szkice / do akceptacji: {$draftPosts}" : 'Wszystkie aktualności opublikowane')
            ->color('success');

        $stats[] = Stat::make('Nadchodzące wydarzenia', (string) $upcomingEvents)
            ->description('Widoczne w kalendarzu na stronie głównej')
            ->color('info');

        return $stats;
    }
}
