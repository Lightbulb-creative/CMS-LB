@extends('cms::layouts.app', [
    'seoTitle' => $activeCategory ? 'Aktualności: '.$activeCategory->name : 'Aktualności',
])

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">
                {{ $activeCategory ? 'Aktualności: '.$activeCategory->name : 'Aktualności' }}
            </h1>
            @if ($categories->isNotEmpty())
                <nav aria-label="Kategorie aktualności" class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('cms.posts.index') }}" class="rounded-full border px-3 py-1 text-xs font-semibold {{ ! $activeCategory ? 'border-blue-800 bg-blue-800 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100' }}">
                        Wszystkie
                    </a>
                    @foreach ($categories as $category)
                        <a href="{{ route('cms.posts.index', ['kategoria' => $category->slug]) }}" class="rounded-full border px-3 py-1 text-xs font-semibold {{ $activeCategory?->id === $category->id ? 'border-blue-800 bg-blue-800 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100' }}">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-6 md:grid-cols-3">
            @forelse ($posts as $post)
                <article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    @if ($featured = $post->getFirstMedia('featured'))
                        <img
                            src="{{ $featured->hasGeneratedConversion('card') ? $featured->getUrl('card') : $featured->getUrl() }}"
                            alt="{{ $post->seo_meta['featured_alt'] ?? $post->title }}"
                            class="h-48 w-full object-cover"
                            loading="lazy"
                        >
                    @endif
                    <div class="flex flex-1 flex-col justify-between p-6">
                        <div>
                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('d.m.Y') }}</time>
                                @if ($post->is_pinned)
                                    <span class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-900">Wyróżnione</span>
                                @endif
                            </div>
                            <h2 class="mt-2 text-lg font-bold text-slate-900">
                                <a href="{{ route('cms.posts.show', $post->slug) }}" class="hover:text-blue-700 hover:underline">{{ $post->title }}</a>
                            </h2>
                            @if ($post->excerpt)
                                <p class="mt-2 text-sm text-slate-700">{{ $post->excerpt }}</p>
                            @endif
                        </div>
                        <div class="mt-4">
                            <a href="{{ route('cms.posts.show', $post->slug) }}" class="text-sm font-semibold text-blue-700 hover:underline">
                                Czytaj artykuł: {{ \Illuminate\Support\Str::limit($post->title, 40) }} →
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <p class="col-span-full text-slate-600">Brak aktualności w wybranej kategorii.</p>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $posts->links() }}
        </div>
    </div>
@endsection
