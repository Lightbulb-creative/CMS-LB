<?php

declare(strict_types=1);

namespace Cms\Core\Services;

use Cms\Core\Models\Event;
use Cms\Core\Models\Gallery;
use Cms\Core\Models\Page;
use Cms\Core\Models\Post;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapService
{
    public function generate(?string $outputPath = null): string
    {
        $path = $outputPath ?? public_path('sitemap.xml');

        $sitemap = Sitemap::create();

        Page::query()->published()->each(function (Page $page) use ($sitemap): void {
            $sitemap->add(
                Url::create($page->getPublicUrl())
                    ->setLastModificationDate($page->updated_at ?? now())
                    ->setPriority($page->is_homepage ? 1.0 : 0.8)
            );
        });

        Post::query()->published()->each(function (Post $post) use ($sitemap): void {
            $sitemap->add(
                Url::create($post->getPublicUrl())
                    ->setLastModificationDate($post->updated_at ?? now())
                    ->setPriority(0.7)
            );
        });

        if (config('cms.features.events', true)) {
            Event::query()->published()->each(function (Event $event) use ($sitemap): void {
                $sitemap->add(
                    Url::create(route('cms.events.show', ['slug' => $event->slug]))
                        ->setLastModificationDate($event->updated_at ?? now())
                        ->setPriority(0.6)
                );
            });
        }

        if (config('cms.features.galleries', true)) {
            Gallery::query()->published()->each(function (Gallery $gallery) use ($sitemap): void {
                $sitemap->add(
                    Url::create(route('cms.galleries.show', ['slug' => $gallery->slug]))
                        ->setLastModificationDate($gallery->updated_at ?? now())
                        ->setPriority(0.5)
                );
            });
        }

        if (config('cms.features.jst_wcag', true)) {
            $sitemap->add(
                Url::create(route('cms.accessibility-declaration'))
                    ->setPriority(0.6)
            );
        }

        $sitemap->writeToFile($path);

        return $path;
    }
}
