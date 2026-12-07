@extends('cms::layouts.app', [
    'seoTitle' => $gallery->title,
])

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold text-slate-900">{{ $gallery->title }}</h1>
        @if ($gallery->description)
            <p class="mt-2 max-w-3xl text-slate-700">{{ $gallery->description }}</p>
        @endif

        <div class="mt-8 grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($gallery->getMedia('photos') as $index => $photo)
                <a href="{{ $photo->getUrl() }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                    <img
                        src="{{ $photo->hasGeneratedConversion('thumb') ? $photo->getUrl('thumb') : $photo->getUrl() }}"
                        alt="{{ $photo->getCustomProperty('alt') ?: ($gallery->title.' — zdjęcie '.($index + 1)) }}"
                        class="h-52 w-full object-cover transition hover:scale-105"
                        loading="lazy"
                    >
                </a>
            @endforeach
        </div>

        <div class="mt-10">
            <a href="{{ route('cms.galleries.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Wróć do listy galerii</a>
        </div>
    </div>
@endsection
