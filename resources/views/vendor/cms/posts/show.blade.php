@extends('cms::layouts.app', [
    'seoTitle' => $post->seo_meta['title'] ?? $post->title,
    'seoDescription' => $post->seo_meta['description'] ?? $post->excerpt,
])

@section('content')
    @php
        $sanitizer = app(\Cms\Core\Services\HtmlSanitizer::class);
        $featured = $post->getFirstMedia('featured');
        $imageUrl = $featured
            ? ($featured->hasGeneratedConversion('webp') ? $featured->getUrl('webp') : $featured->getUrl())
            : (! empty($post->seo_meta['theme_image']) ? asset($post->seo_meta['theme_image']) : null);
    @endphp

    <article class="zg-container" style="max-width:860px;padding:48px 0 64px;">
        <header style="border-bottom:1px solid var(--border);padding-bottom:24px;">
            <div class="news-meta-line">
                @foreach ($post->categories as $category)
                    <span class="news-cat">{{ $category->name }}</span>
                    <span>•</span>
                @endforeach
                <time datetime="{{ $post->published_at?->toDateString() }}">
                    {{ $post->published_at?->format('d.m.Y H:i') ?? $post->created_at?->format('d.m.Y') }}
                </time>
            </div>
            <h1 style="margin:8px 0 0;font-family:var(--font-serif);font-weight:500;font-size:clamp(1.9rem,3.4vw,2.7rem);line-height:1.15;">
                {{ $post->title }}
            </h1>
            @if ($post->excerpt)
                <p style="margin:16px 0 0;font-size:1.08rem;color:var(--text-muted);line-height:1.6;">
                    {{ $post->excerpt }}
                </p>
            @endif
        </header>

        @if ($imageUrl)
            <figure style="margin:28px 0;">
                <img
                    src="{{ $imageUrl }}"
                    alt="{{ $post->seo_meta['featured_alt'] ?? $post->title }}"
                    style="width:100%;max-height:460px;object-fit:cover;border:1px solid var(--border);"
                >
            </figure>
        @endif

        <div class="cms-prose" style="margin-top:28px;font-size:1.02rem;line-height:1.75;">
            {!! $sanitizer->clean((string) $post->content) !!}
        </div>

        @if ($post->getMedia('attachments')->isNotEmpty())
            <section style="margin-top:36px;padding:20px 24px;background:var(--surface);border:1px solid var(--border);">
                <h2 style="margin:0 0 12px;font-family:var(--font-serif);font-size:1.3rem;font-weight:500;">Załączniki do pobrania</h2>
                <ul style="list-style:none;padding:0;margin:0;display:grid;gap:10px;">
                    @foreach ($post->getMedia('attachments') as $attachment)
                        <li>
                            <a href="{{ $attachment->getUrl() }}" download style="font-weight:600;">
                                {{ $attachment->name }}
                                <span style="font-size:0.82rem;font-weight:400;color:var(--text-muted);">({{ strtoupper($attachment->extension) }}, {{ $attachment->human_readable_size }})</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div style="margin-top:40px;padding-top:24px;border-top:1px solid var(--border);display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <a href="{{ route('cms.home') }}#aktualnosci" class="btn btn-secondary">← Strona główna</a>
            <a href="{{ route('cms.posts.index') }}" class="read-more">Wszystkie aktualności →</a>
        </div>
    </article>
@endsection
