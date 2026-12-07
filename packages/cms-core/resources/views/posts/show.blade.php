@extends('cms::layouts.app', [
    'seoTitle' => $post->seo_meta['title'] ?? $post->title,
    'seoDescription' => $post->seo_meta['description'] ?? $post->excerpt,
])

@section('content')
    @php($sanitizer = app(\Cms\Core\Services\HtmlSanitizer::class))

    <article class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <header class="border-b border-slate-200 pb-6">
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('d.m.Y H:i') }}</time>
                @foreach ($post->categories as $category)
                    <a href="{{ route('cms.posts.index', ['kategoria' => $category->slug]) }}" class="rounded-full bg-blue-50 px-2.5 py-0.5 font-semibold text-blue-800 hover:underline">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
            <h1 class="mt-3 text-3xl font-bold text-slate-900 sm:text-4xl">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="mt-3 text-lg text-slate-600">{{ $post->excerpt }}</p>
            @endif
        </header>

        @if ($featured = $post->getFirstMedia('featured'))
            <figure class="mt-6">
                <img
                    src="{{ $featured->hasGeneratedConversion('webp') ? $featured->getUrl('webp') : $featured->getUrl() }}"
                    alt="{{ $post->seo_meta['featured_alt'] ?? $post->title }}"
                    class="w-full rounded-xl object-cover shadow-xs"
                >
            </figure>
        @endif

        <div class="cms-prose mt-8 space-y-4 text-slate-800 leading-relaxed">
            {!! $sanitizer->clean((string) $post->content) !!}
        </div>

        @if ($post->getMedia('attachments')->isNotEmpty())
            <section class="mt-10">
                <h2 class="mb-3 text-xl font-bold text-slate-900">Załączniki do pobrania</h2>
                <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                    @foreach ($post->getMedia('attachments') as $attachment)
                        <li class="p-4">
                            <a href="{{ $attachment->getUrl() }}" download class="font-semibold text-blue-800 hover:underline">
                                {{ $attachment->name }}
                                <span class="text-xs font-normal text-slate-600">({{ strtoupper($attachment->extension) }}, {{ $attachment->human_readable_size }})</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="mt-10 border-t border-slate-200 pt-6">
            <a href="{{ route('cms.posts.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Wróć do listy aktualności</a>
        </div>
    </article>
@endsection
