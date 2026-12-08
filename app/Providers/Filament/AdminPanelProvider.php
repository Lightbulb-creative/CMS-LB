<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Cms\Core\Filament\Resources\EventResource;
use Cms\Core\Filament\Resources\PostResource;
use Cms\Core\Filament\Resources\SiteResource;
use Cms\Core\Filament\Resources\UserResource;
use Cms\Core\Filament\Widgets\CmsOverviewWidget;
use Cms\Core\Models\Site;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path((string) config('cms.admin_path', 'panel'))
            ->brandName(static function (): string {
                $user = auth()->user();

                if (! $user) {
                    return 'Panel CMS';
                }

                if (! $user->isSuperAdmin() && $user->site) {
                    return $user->site->name;
                }

                if ($user->isSuperAdmin()) {
                    $recordParam = request()->route('record');
                    if (request()->routeIs('filament.admin.resources.sites.*') && filled($recordParam)) {
                        $site = $recordParam instanceof Site
                            ? $recordParam
                            : Site::query()->find($recordParam);

                        if ($site) {
                            return $site->name;
                        }
                    }

                    return 'Panel Admina';
                }

                return 'Panel CMS';
            })
            ->login()
            ->profile()
            ->colors([
                'primary' => Color::hex('#123C2B'),
            ])
            ->resources([
                PostResource::class,
                EventResource::class,
                SiteResource::class,
                UserResource::class,
            ])
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
                CmsOverviewWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
