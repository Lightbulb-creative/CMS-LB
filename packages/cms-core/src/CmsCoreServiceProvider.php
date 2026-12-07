<?php

declare(strict_types=1);

namespace Cms\Core;

use App\Models\User;
use Cms\Core\Console\Commands\GenerateSitemapCommand;
use Cms\Core\Console\Commands\PruneContactSubmissionsCommand;
use Cms\Core\Listeners\LogAuthenticationEvents;
use Cms\Core\Models\Alert;
use Cms\Core\Models\Category;
use Cms\Core\Models\ContactSubmission;
use Cms\Core\Models\Event;
use Cms\Core\Models\Gallery;
use Cms\Core\Models\Menu;
use Cms\Core\Models\Page;
use Cms\Core\Models\Post;
use Cms\Core\Models\Redirect;
use Cms\Core\Models\Site;
use Cms\Core\Policies\ActivityPolicy;
use Cms\Core\Policies\AdminManagedPolicy;
use Cms\Core\Policies\ContentPolicy;
use Cms\Core\Policies\EditorManagedPolicy;
use Cms\Core\Policies\SitePolicy;
use Cms\Core\Policies\UserPolicy;
use Cms\Core\Services\HtmlSanitizer;
use Cms\Core\Services\SitemapService;
use Cms\Core\Services\WcagAuditorService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

class CmsCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cms.php', 'cms');

        $this->app->singleton(HtmlSanitizer::class);
        $this->app->singleton(WcagAuditorService::class);
        $this->app->singleton(SitemapService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'cms');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/cms.php' => config_path('cms.php'),
            ], 'cms-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/cms'),
            ], 'cms-views');

            $this->commands([
                GenerateSitemapCommand::class,
                PruneContactSubmissionsCommand::class,
            ]);
        }

        $this->registerPolicies();
        $this->registerRateLimiters();

        EventFacade::subscribe(LogAuthenticationEvents::class);
    }

    private function registerPolicies(): void
    {
        Gate::policy(Page::class, ContentPolicy::class);
        Gate::policy(Post::class, ContentPolicy::class);
        Gate::policy(Event::class, ContentPolicy::class);
        Gate::policy(Gallery::class, ContentPolicy::class);

        Gate::policy(Category::class, EditorManagedPolicy::class);
        Gate::policy(Alert::class, EditorManagedPolicy::class);

        Gate::policy(Menu::class, AdminManagedPolicy::class);
        Gate::policy(Redirect::class, AdminManagedPolicy::class);
        Gate::policy(ContactSubmission::class, AdminManagedPolicy::class);

        Gate::policy(Site::class, SitePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('cms-contact', function (Request $request): Limit {
            $max = (int) config('cms.security.contact_rate_limit_per_10_minutes', 3);

            return Limit::perMinutes(10, $max)->by((string) $request->ip());
        });
    }
}
