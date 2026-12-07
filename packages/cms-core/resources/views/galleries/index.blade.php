@extends('cms::layouts.app', [
    'seoTitle' => 'Galerie zdjęć',
])

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">Galerie zdjęć</h1>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-6 md:grid-cols-3">
            @forelse ($galleries as $gallery)
                @php($cover = $gallery->getFirstMedia('photos'))
                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    @if ($cover)
                        <img
                            src="{{ $cover->hasGeneratedConversion('thumb') ? $cover->getUrl('thumb') : $cover->getUrl() }}"
                            alt="{{ $cover->getCustomProperty('alt') ?: $gallery->title }}"
                            class="h-48 w-full object-cover"
                            loading="lazy"
                        >
                    @endif
                    <div class="p-6">
                        @if ($gallery->event_date)
                            <p class="text-xs text-slate-500">{{ $gallery->event_date->format('d.m.Y') }}</p>
                        @endif
                        <h2 class="mt-1 text-lg font-bold text-slate-900">
                            <a href="{{ route('cms.galleries.show', $gallery->slug) }}" class="hover:text-blue-700 hover:underline">{{ $gallery->title }}</a>
                        </h2>
                    </div>
                </article>
            @empty
                <p class="col-span-full text-slate-600">Brak opublikowanych galerii.</p>
            @endforelse
        </div>
        <div class="mt-8">{{ $galleries->links() }}</div>
    </div>
@endsection
