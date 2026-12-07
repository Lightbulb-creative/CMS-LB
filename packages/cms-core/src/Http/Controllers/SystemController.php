<?php

declare(strict_types=1);

namespace Cms\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SystemController
{
    public function robots(): Response
    {
        $adminPath = trim((string) config('cms.admin_path', 'panel'), '/');

        $lines = [
            'User-agent: *',
            "Disallow: /{$adminPath}",
            'Disallow: /passkeys',
            'Disallow: /podglad/',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    public function resetOpcache(Request $request): Response
    {
        $expectedToken = (string) config('cms.security.opcache_reset_token');
        $providedToken = (string) $request->bearerToken();

        if ($expectedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            abort(403);
        }

        $cleared = function_exists('opcache_reset') ? opcache_reset() : false;

        return response($cleared ? 'OPCACHE_RESET_OK' : 'OPCACHE_NOT_ENABLED', 200, [
            'Content-Type' => 'text/plain',
        ]);
    }
}
