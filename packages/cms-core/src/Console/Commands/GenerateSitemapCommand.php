<?php

declare(strict_types=1);

namespace Cms\Core\Console\Commands;

use Cms\Core\Services\SitemapService;
use Illuminate\Console\Command;

class GenerateSitemapCommand extends Command
{
    protected $signature = 'cms:sitemap:generate {--path= : Ścieżka docelowa pliku sitemap.xml}';

    protected $description = 'Generuje aktualną mapę witryny sitemap.xml dla wszystkich opublikowanych treści CMS.';

    public function handle(SitemapService $sitemapService): int
    {
        $path = $sitemapService->generate($this->option('path') ?: null);
        $this->info("Wygenerowano sitemap.xml: {$path}");

        return self::SUCCESS;
    }
}
