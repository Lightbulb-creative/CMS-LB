<?php

declare(strict_types=1);

namespace Cms\Core\Http\Controllers;

use Cms\Core\Models\Category;
use Cms\Core\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PostController
{
    public function index(Request $request): View
    {
        $categorySlug = $request->string('kategoria')->toString();
        $activeCategory = null;

        $query = Post::query()
            ->published()
            ->with(['categories', 'media'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at');

        if ($categorySlug !== '') {
            $activeCategory = Category::query()->forPosts()->where('slug', $categorySlug)->first();
            if ($activeCategory) {
                $query->whereHas('categories', fn ($q) => $q->whereKey($activeCategory->id));
            }
        }

        return view('cms::posts.index', [
            'posts' => $query->paginate(9)->withQueryString(),
            'categories' => Category::query()->forPosts()->get(),
            'activeCategory' => $activeCategory,
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->with(['categories', 'media', 'author'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('cms::posts.show', [
            'post' => $post,
            'isPreview' => false,
        ]);
    }

    public function preview(string $token): View
    {
        abort_unless(auth()->check(), 403);

        $post = Post::query()
            ->with(['categories', 'media', 'author'])
            ->where('preview_token', $token)
            ->firstOrFail();

        return view('cms::posts.show', [
            'post' => $post,
            'isPreview' => true,
        ]);
    }
}
