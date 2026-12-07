<?php

declare(strict_types=1);

use Cms\Core\Http\Controllers\AccessibilityDeclarationController;
use Cms\Core\Http\Controllers\ContactFormController;
use Cms\Core\Http\Controllers\EventController;
use Cms\Core\Http\Controllers\GalleryController;
use Cms\Core\Http\Controllers\PageController;
use Cms\Core\Http\Controllers\PostController;
use Cms\Core\Http\Controllers\SystemController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::middleware('web')->group(function (): void {
    // WebAuthn / Passkeys endpoints (spatie/laravel-passkeys)
    Route::passkeys();

    // System / SEO / Deployment endpoints
    Route::get('/robots.txt', [SystemController::class, 'robots'])->name('cms.robots');
    Route::post('/_internal/opcache-reset', [SystemController::class, 'resetOpcache'])
        ->withoutMiddleware([PreventRequestForgery::class])
        ->name('cms.opcache-reset');

    // Strona główna
    Route::get('/', [PageController::class, 'home'])->name('cms.home');

    // Aktualności
    Route::get('/aktualnosci', [PostController::class, 'index'])->name('cms.posts.index');
    Route::get('/aktualnosci/{slug}', [PostController::class, 'show'])->name('cms.posts.show');

    // Kalendarz wydarzeń
    Route::get('/wydarzenia', [EventController::class, 'index'])->name('cms.events.index');
    Route::get('/wydarzenia/{slug}', [EventController::class, 'show'])->name('cms.events.show');
    Route::get('/wydarzenia/{slug}/kalendarz.ics', [EventController::class, 'ics'])->name('cms.events.ics');

    // Galerie zdjęć
    Route::get('/galerie', [GalleryController::class, 'index'])->name('cms.galleries.index');
    Route::get('/galerie/{slug}', [GalleryController::class, 'show'])->name('cms.galleries.show');

    // Deklaracja dostępności (JST / WCAG 2.1 AA)
    Route::get('/deklaracja-dostepnosci', [AccessibilityDeclarationController::class, 'show'])
        ->name('cms.accessibility-declaration');

    // Formularz kontaktowy (RODO + Honeypot + Rate Limit)
    Route::post('/kontakt/wyslij', [ContactFormController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:cms-contact'])
        ->name('cms.contact.store');

    // Podgląd szkiców (wymaga zalogowania)
    Route::get('/podglad/strona/{token}', [PageController::class, 'preview'])->name('cms.pages.preview');
    Route::get('/podglad/aktualnosc/{token}', [PostController::class, 'preview'])->name('cms.posts.preview');
    Route::get('/podglad/wydarzenie/{event}', [EventController::class, 'preview'])->name('cms.events.preview');

    // Strony statyczne CMS (catch-all z wykluczeniem prefiksów systemowych i panelu)
    $adminPath = preg_quote(trim((string) config('cms.admin_path', 'panel'), '/'), '/');
    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', '^(?!'.$adminPath.'(?:/|$)|livewire(?:/|$)|passkeys(?:/|$)|api(?:/|$)|up$|storage(?:/|$)|_internal(?:/|$))[a-z0-9\-\/]+$')
        ->name('cms.pages.show');
});
