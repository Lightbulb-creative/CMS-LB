<?php

declare(strict_types=1);

namespace Cms\Core\Http\Controllers;

use Cms\Core\Models\Page;
use Illuminate\Contracts\View\View;

class PageController
{
    public function home(): View
    {
        $page = Page::query()
            ->published()
            ->where('is_homepage', true)
            ->first()
            ?? Page::query()->published()->orderBy('sort_order')->first();

        return view('cms::pages.show', [
            'page' => $page,
            'isPreview' => false,
        ]);
    }

    public function show(string $slug): View
    {
        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('cms::pages.show', [
            'page' => $page,
            'isPreview' => false,
        ]);
    }

    public function preview(string $token): View
    {
        abort_unless(auth()->check(), 403);

        $page = Page::query()
            ->where('preview_token', $token)
            ->firstOrFail();

        return view('cms::pages.show', [
            'page' => $page,
            'isPreview' => true,
        ]);
    }
}
