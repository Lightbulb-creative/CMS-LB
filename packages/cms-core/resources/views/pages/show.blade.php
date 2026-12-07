@extends('cms::layouts.app', [
    'seoTitle' => $page?->seo_meta['title'] ?? $page?->title,
    'seoDescription' => $page?->seo_meta['description'] ?? $page?->excerpt,
    'seoNoindex' => $page?->seo_meta['noindex'] ?? false,
])

@section('content')
    @if ($page)
        @if ($page->template !== 'home')
            <div class="border-b border-slate-200 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $page->title }}</h1>
                    @if ($page->excerpt)
                        <p class="mt-3 max-w-3xl text-lg text-slate-600">{{ $page->excerpt }}</p>
                    @endif
                </div>
            </div>
        @else
            <h1 class="sr-only">{{ $page->title }}</h1>
        @endif

        <x-cms::blocks :blocks="$page->blocks ?? []" />

        @if ($page->getMedia('attachments')->isNotEmpty())
            <section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                <h2 class="mb-4 text-xl font-bold text-slate-900">Załączniki do pobrania</h2>
                <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                    @foreach ($page->getMedia('attachments') as $attachment)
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
    @else
        <div class="mx-auto max-w-3xl px-4 py-20 text-center">
            <h1 class="text-3xl font-bold text-slate-900">Witamy w systemie CMS</h1>
            <p class="mt-4 text-slate-600">Zaloguj się do panelu administracyjnego, aby utworzyć i opublikować stronę główną.</p>
            <a href="{{ url('/'.config('cms.admin_path', 'panel')) }}" class="mt-6 inline-block rounded-lg bg-blue-800 px-5 py-2.5 text-sm font-semibold text-white">
                Przejdź do panelu CMS
            </a>
        </div>
    @endif
@endsection
