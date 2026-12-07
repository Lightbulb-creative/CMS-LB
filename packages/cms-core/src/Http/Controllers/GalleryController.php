<?php

declare(strict_types=1);

namespace Cms\Core\Http\Controllers;

use Cms\Core\Models\Gallery;
use Illuminate\Contracts\View\View;

class GalleryController
{
    public function index(): View
    {
        abort_unless(config('cms.features.galleries', true), 404);

        return view('cms::galleries.index', [
            'galleries' => Gallery::query()
                ->published()
                ->with('media')
                ->orderByDesc('event_date')
                ->paginate(12),
        ]);
    }

    public function show(string $slug): View
    {
        abort_unless(config('cms.features.galleries', true), 404);

        $gallery = Gallery::query()
            ->published()
            ->with('media')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('cms::galleries.show', ['gallery' => $gallery]);
    }
}
