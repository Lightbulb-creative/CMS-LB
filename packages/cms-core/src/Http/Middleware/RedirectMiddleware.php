<?php

declare(strict_types=1);

namespace Cms\Core\Http\Middleware;

use Closure;
use Cms\Core\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('cms.features.redirects', true) || ! $request->isMethod('GET')) {
            return $next($request);
        }

        $adminPath = trim((string) config('cms.admin_path', 'panel'), '/');
        if ($request->is($adminPath, $adminPath.'/*', 'livewire/*', 'passkeys/*')) {
            return $next($request);
        }

        $normalizedPath = Redirect::normalizePath($request->getPathInfo());

        /** @var array<string, array{id: int, target_url: string, status_code: int}> $map */
        $map = Cache::remember('cms.redirects_map', now()->addHours(6), function (): array {
            return Redirect::query()
                ->where('is_active', true)
                ->get(['id', 'source_path', 'target_url', 'status_code'])
                ->keyBy('source_path')
                ->map(fn (Redirect $r): array => [
                    'id' => $r->id,
                    'target_url' => $r->target_url,
                    'status_code' => $r->status_code,
                ])
                ->all();
        });

        if (! isset($map[$normalizedPath])) {
            return $next($request);
        }

        $rule = $map[$normalizedPath];

        Redirect::query()
            ->whereKey($rule['id'])
            ->update([
                'hits_count' => DB::raw('hits_count + 1'),
                'last_hit_at' => now(),
            ]);

        if ($rule['status_code'] === 410) {
            abort(410);
        }

        return redirect()->to($rule['target_url'], $rule['status_code']);
    }
}
