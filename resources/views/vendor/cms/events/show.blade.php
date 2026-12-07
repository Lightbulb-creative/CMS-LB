@extends('cms::layouts.app', [
    'seoTitle' => $event->title,
])

@section('content')
    @php($sanitizer = app(\Cms\Core\Services\HtmlSanitizer::class))

    <article class="zg-container" style="max-width:860px;padding:48px 0 64px;">
        <header style="border-bottom:1px solid var(--border);padding-bottom:20px;">
            <span class="news-cat">Kalendarz wydarzeń</span>
            <h1 style="margin:8px 0 0;font-family:var(--font-serif);font-weight:500;font-size:clamp(1.9rem,3.4vw,2.6rem);line-height:1.15;">
                {{ $event->title }}
            </h1>
        </header>

        <dl style="margin:24px 0;padding:24px;background:var(--surface);border:1px solid var(--border);display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));font-size:0.94rem;">
            <div>
                <dt style="font-weight:700;color:var(--text-muted);font-size:0.8rem;text-transform:uppercase;">Termin</dt>
                <dd style="margin:4px 0 0;font-weight:600;">
                    {{ $event->is_all_day ? $event->starts_at->format('d.m.Y (cały dzień)') : $event->starts_at->format('d.m.Y, H:i') }}
                    @if ($event->ends_at)
                        – {{ $event->ends_at->format('d.m.Y, H:i') }}
                    @endif
                </dd>
            </div>
            @if ($event->location_name)
                <div>
                    <dt style="font-weight:700;color:var(--text-muted);font-size:0.8rem;text-transform:uppercase;">Miejsce</dt>
                    <dd style="margin:4px 0 0;font-weight:600;">{{ $event->location_name }} {{ $event->location_address }}</dd>
                </div>
            @endif
            @if ($event->organizer)
                <div>
                    <dt style="font-weight:700;color:var(--text-muted);font-size:0.8rem;text-transform:uppercase;">Organizator</dt>
                    <dd style="margin:4px 0 0;font-weight:600;">{{ $event->organizer }}</dd>
                </div>
            @endif
            <div>
                <dt style="font-weight:700;color:var(--text-muted);font-size:0.8rem;text-transform:uppercase;">Dodaj do kalendarza</dt>
                <dd style="margin:4px 0 0;">
                    <a href="{{ route('cms.events.ics', $event->slug) }}" style="font-weight:700;text-decoration:underline;">Pobierz plik .ics</a>
                </dd>
            </div>
        </dl>

        <div class="cms-prose" style="margin-top:24px;font-size:1.02rem;line-height:1.75;">
            {!! $sanitizer->clean((string) $event->description) !!}
        </div>

        <div style="margin-top:40px;padding-top:24px;border-top:1px solid var(--border);display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <a href="{{ route('cms.home') }}#wydarzenia" class="btn btn-secondary">← Strona główna</a>
            <a href="{{ route('cms.events.index') }}" class="read-more">Pełny kalendarz wydarzeń →</a>
        </div>
    </article>
@endsection
