@extends('cms::layouts.app', [
    'seoTitle' => $event->title,
])

@section('content')
    @php($sanitizer = app(\Cms\Core\Services\HtmlSanitizer::class))

    <article class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold text-slate-900">{{ $event->title }}</h1>

        <dl class="mt-6 grid gap-4 rounded-xl border border-slate-200 bg-white p-6 text-sm sm:grid-cols-2">
            <div>
                <dt class="font-semibold text-slate-600">Termin</dt>
                <dd class="mt-1 font-medium text-slate-900">
                    {{ $event->is_all_day ? $event->starts_at->format('d.m.Y (cały dzień)') : $event->starts_at->format('d.m.Y H:i') }}
                    @if ($event->ends_at)
                        – {{ $event->ends_at->format('d.m.Y H:i') }}
                    @endif
                </dd>
            </div>
            @if ($event->location_name)
                <div>
                    <dt class="font-semibold text-slate-600">Miejsce</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $event->location_name }} {{ $event->location_address }}</dd>
                </div>
            @endif
            @if ($event->organizer)
                <div>
                    <dt class="font-semibold text-slate-600">Organizator</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $event->organizer }}</dd>
                </div>
            @endif
            <div>
                <dt class="font-semibold text-slate-600">Kalendarz</dt>
                <dd class="mt-1"><a href="{{ route('cms.events.ics', $event->slug) }}" class="font-semibold text-blue-700 underline">Pobierz plik wydarzenia (.ics)</a></dd>
            </div>
        </dl>

        <div class="cms-prose mt-8 space-y-4 text-slate-800">
            {!! $sanitizer->clean((string) $event->description) !!}
        </div>

        <div class="mt-10 border-t border-slate-200 pt-6">
            <a href="{{ route('cms.events.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Wróć do kalendarza wydarzeń</a>
        </div>
    </article>
@endsection
