@extends('cms::layouts.app', [
    'seoTitle' => $showPast ? 'Archiwum wydarzeń' : 'Kalendarz wydarzeń',
])

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ $showPast ? 'Archiwum wydarzeń' : 'Kalendarz wydarzeń' }}</h1>
            <div class="flex gap-2">
                <a href="{{ route('cms.events.index') }}" class="rounded-lg border px-4 py-2 text-sm font-semibold {{ ! $showPast ? 'border-blue-800 bg-blue-800 text-white' : 'border-slate-300 bg-white text-slate-800' }}">Nadchodzące</a>
                <a href="{{ route('cms.events.index', ['archiwum' => 1]) }}" class="rounded-lg border px-4 py-2 text-sm font-semibold {{ $showPast ? 'border-blue-800 bg-blue-800 text-white' : 'border-slate-300 bg-white text-slate-800' }}">Archiwum</a>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-700">
                            {{ $event->is_all_day ? $event->starts_at->format('d.m.Y (cały dzień)') : $event->starts_at->format('d.m.Y H:i') }}
                        </p>
                        <h2 class="mt-2 text-lg font-bold text-slate-900">
                            <a href="{{ route('cms.events.show', $event->slug) }}" class="hover:text-blue-700 hover:underline">{{ $event->title }}</a>
                        </h2>
                        @if ($event->location_name)
                            <p class="mt-2 text-sm text-slate-700">{{ $event->location_name }}</p>
                        @endif
                    </div>
                    <div class="mt-4 flex items-center justify-between text-xs font-semibold">
                        <a href="{{ route('cms.events.show', $event->slug) }}" class="text-blue-700 hover:underline">Szczegóły wydarzenia →</a>
                        <a href="{{ route('cms.events.ics', $event->slug) }}" class="text-slate-600 hover:underline">Dodaj do kalendarza (.ics)</a>
                    </div>
                </article>
            @empty
                <p class="col-span-full text-slate-600">Brak wydarzeń do wyświetlenia.</p>
            @endforelse
        </div>
        <div class="mt-8">{{ $events->links() }}</div>
    </div>
@endsection
