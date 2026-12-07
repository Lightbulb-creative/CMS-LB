@props(['blocks' => []])

@php
    $sanitizer = app(\Cms\Core\Services\HtmlSanitizer::class);
    $settings = app(\Cms\Core\Settings\GeneralSettings::class);
@endphp

@foreach ($blocks ?? [] as $block)
    @php
        $type = $block['type'] ?? '';
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];
    @endphp

    @switch($type)
        @case('hero')
            <section class="bg-blue-950 text-white">
                <div class="mx-auto grid max-w-7xl items-center gap-8 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:px-8">
                    <div>
                        <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $data['heading'] ?? '' }}</h2>
                        @if (! empty($data['subheading']))
                            <p class="mt-4 text-lg text-blue-100">{{ $data['subheading'] }}</p>
                        @endif
                        @if (! empty($data['cta_label']) && ! empty($data['cta_url']))
                            <div class="mt-6">
                                <a href="{{ $data['cta_url'] }}" class="inline-flex items-center rounded-lg bg-amber-400 px-5 py-3 text-sm font-bold text-slate-950 hover:bg-amber-300">
                                    {{ $data['cta_label'] }}
                                </a>
                            </div>
                        @endif
                    </div>
                    @if (! empty($data['image']))
                        <div>
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($data['image']) }}"
                                alt="{{ ! empty($data['is_decorative']) ? '' : ($data['image_alt'] ?? '') }}"
                                @if (! empty($data['is_decorative'])) aria-hidden="true" @endif
                                class="w-full rounded-xl object-cover shadow-lg"
                                loading="eager"
                            >
                        </div>
                    @endif
                </div>
            </section>
            @break

        @case('rich_text')
            <section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                @if (! empty($data['heading']))
                    <h2 class="mb-4 text-2xl font-bold text-slate-900">{{ $data['heading'] }}</h2>
                @endif
                <div class="cms-prose space-y-4 text-slate-800 leading-relaxed">
                    {!! $sanitizer->clean($data['body'] ?? '') !!}
                </div>
            </section>
            @break

        @case('image_with_text')
            <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="grid items-center gap-8 lg:grid-cols-2">
                    <div class="{{ ($data['alignment'] ?? 'left') === 'right' ? 'lg:order-2' : '' }}">
                        @if (! empty($data['image']))
                            <figure>
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($data['image']) }}"
                                    alt="{{ ! empty($data['is_decorative']) ? '' : ($data['image_alt'] ?? '') }}"
                                    @if (! empty($data['is_decorative'])) aria-hidden="true" @endif
                                    class="w-full rounded-xl object-cover shadow-sm"
                                    loading="lazy"
                                >
                                @if (! empty($data['caption']))
                                    <figcaption class="mt-2 text-xs text-slate-600">{{ $data['caption'] }}</figcaption>
                                @endif
                            </figure>
                        @endif
                    </div>
                    <div>
                        @if (! empty($data['heading']))
                            <h2 class="mb-4 text-2xl font-bold text-slate-900">{{ $data['heading'] }}</h2>
                        @endif
                        <div class="cms-prose space-y-4 text-slate-800">
                            {!! $sanitizer->clean($data['body'] ?? '') !!}
                        </div>
                    </div>
                </div>
            </section>
            @break

        @case('cards_grid')
            @php
                $colClass = match ((string) ($data['columns'] ?? '3')) {
                    '2' => 'md:grid-cols-2',
                    '4' => 'md:grid-cols-2 lg:grid-cols-4',
                    default => 'md:grid-cols-3',
                };
            @endphp
            <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                @if (! empty($data['heading']))
                    <h2 class="mb-6 text-2xl font-bold text-slate-900">{{ $data['heading'] }}</h2>
                @endif
                <div class="grid gap-6 {{ $colClass }}">
                    @foreach ($data['items'] ?? [] as $item)
                        <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">{{ $item['title'] ?? '' }}</h3>
                                @if (! empty($item['text']))
                                    <p class="mt-2 text-sm text-slate-700">{{ $item['text'] }}</p>
                                @endif
                            </div>
                            @if (! empty($item['url']))
                                <div class="mt-4">
                                    <a href="{{ $item['url'] }}" class="text-sm font-semibold text-blue-700 hover:underline">
                                        {{ $item['link_label'] ?: ($item['title'] ?? 'Przejdź') }} →
                                    </a>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
            @break

        @case('attachments_list')
            <section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                @if (! empty($data['heading']))
                    <h2 class="mb-4 text-2xl font-bold text-slate-900">{{ $data['heading'] }}</h2>
                @endif
                <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                    @foreach ($data['items'] ?? [] as $item)
                        @php
                            $filePath = $item['file'] ?? null;
                            $disk = \Illuminate\Support\Facades\Storage::disk('public');
                            $ext = $filePath ? strtoupper(pathinfo($filePath, PATHINFO_EXTENSION)) : 'PLIK';
                            $sizeKb = ($filePath && $disk->exists($filePath)) ? max(1, (int) round($disk->size($filePath) / 1024)) : null;
                        @endphp
                        @if ($filePath)
                            <li class="flex items-center justify-between gap-4 p-4">
                                <a href="{{ $disk->url($filePath) }}" download class="font-semibold text-blue-800 hover:underline">
                                    {{ $item['title'] ?? basename($filePath) }}
                                    <span class="ml-1 text-xs font-normal text-slate-600">({{ $ext }}{{ $sizeKb ? ", {$sizeKb} KB" : '' }})</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </section>
            @break

        @case('accordion_faq')
            <section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                @if (! empty($data['heading']))
                    <h2 class="mb-4 text-2xl font-bold text-slate-900">{{ $data['heading'] }}</h2>
                @endif
                <div class="space-y-3">
                    @foreach ($data['items'] ?? [] as $item)
                        <details class="rounded-xl border border-slate-200 bg-white p-4">
                            <summary class="cursor-pointer font-semibold text-slate-900">
                                {{ $item['question'] ?? '' }}
                            </summary>
                            <div class="cms-prose mt-3 border-t border-slate-100 pt-3 text-sm text-slate-700">
                                {!! $sanitizer->clean($item['answer'] ?? '') !!}
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>
            @break

        @case('cta_banner')
            <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-blue-900 p-8 text-white md:flex-row md:items-center">
                    <div>
                        <h2 class="text-2xl font-bold">{{ $data['heading'] ?? '' }}</h2>
                        @if (! empty($data['text']))
                            <p class="mt-2 text-blue-100">{{ $data['text'] }}</p>
                        @endif
                    </div>
                    @if (! empty($data['button_label']) && ! empty($data['button_url']))
                        <a href="{{ $data['button_url'] }}" class="shrink-0 rounded-lg bg-amber-400 px-5 py-3 text-sm font-bold text-slate-950 hover:bg-amber-300">
                            {{ $data['button_label'] }}
                        </a>
                    @endif
                </div>
            </section>
            @break

        @case('latest_posts')
            @php
                $postsQuery = \Cms\Core\Models\Post::query()->published()->with('categories')->orderByDesc('is_pinned')->orderByDesc('published_at');
                if (! empty($data['category_id'])) {
                    $postsQuery->whereHas('categories', fn ($q) => $q->whereKey($data['category_id']));
                }
                $latestPosts = $postsQuery->limit((int) ($data['limit'] ?? 3))->get();
            @endphp
            <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="mb-6 flex items-center justify-between gap-4">
                    <h2 class="text-2xl font-bold text-slate-900">{{ $data['heading'] ?? 'Aktualności' }}</h2>
                    <a href="{{ route('cms.posts.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">Wszystkie aktualności →</a>
                </div>
                <div class="grid gap-6 md:grid-cols-3">
                    @forelse ($latestPosts as $post)
                        <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                            <div>
                                <time datetime="{{ $post->published_at?->toDateString() }}" class="text-xs font-medium text-slate-500">
                                    {{ $post->published_at?->format('d.m.Y') }}
                                </time>
                                <h3 class="mt-2 text-lg font-bold text-slate-900">
                                    <a href="{{ route('cms.posts.show', $post->slug) }}" class="hover:text-blue-700 hover:underline">
                                        {{ $post->title }}
                                    </a>
                                </h3>
                                @if ($post->excerpt)
                                    <p class="mt-2 text-sm text-slate-700">{{ $post->excerpt }}</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="text-sm text-slate-600">Brak opublikowanych aktualności.</p>
                    @endforelse
                </div>
            </section>
            @break

        @case('upcoming_events')
            @php
                $upcomingEvents = \Cms\Core\Models\Event::query()->upcoming()->limit((int) ($data['limit'] ?? 3))->get();
            @endphp
            <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="mb-6 flex items-center justify-between gap-4">
                    <h2 class="text-2xl font-bold text-slate-900">{{ $data['heading'] ?? 'Nadchodzące wydarzenia' }}</h2>
                    <a href="{{ route('cms.events.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">Pełny kalendarz →</a>
                </div>
                <div class="grid gap-6 md:grid-cols-3">
                    @forelse ($upcomingEvents as $event)
                        <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                            <p class="text-xs font-bold uppercase tracking-wide text-blue-700">
                                {{ $event->starts_at->format('d.m.Y H:i') }}
                            </p>
                            <h3 class="mt-2 text-lg font-bold text-slate-900">
                                <a href="{{ route('cms.events.show', $event->slug) }}" class="hover:underline">{{ $event->title }}</a>
                            </h3>
                            @if ($event->location_name)
                                <p class="mt-2 text-sm text-slate-600">{{ $event->location_name }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-slate-600">Brak nadchodzących wydarzeń.</p>
                    @endforelse
                </div>
            </section>
            @break

        @case('gallery_embed')
            @php
                $embeddedGallery = ! empty($data['gallery_id'])
                    ? \Cms\Core\Models\Gallery::query()->published()->with('media')->find($data['gallery_id'])
                    : null;
            @endphp
            @if ($embeddedGallery)
                <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                    <h2 class="mb-4 text-2xl font-bold text-slate-900">{{ $embeddedGallery->title }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                        @foreach ($embeddedGallery->getMedia('photos') as $photo)
                            <a href="{{ $photo->getUrl() }}" class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                <img
                                    src="{{ $photo->hasGeneratedConversion('thumb') ? $photo->getUrl('thumb') : $photo->getUrl() }}"
                                    alt="{{ $photo->getCustomProperty('alt') ?: $embeddedGallery->title }}"
                                    class="h-48 w-full object-cover"
                                    loading="lazy"
                                >
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
            @break

        @case('contact_form')
            <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
                    <h2 class="text-2xl font-bold text-slate-900">{{ $data['heading'] ?? 'Formularz kontaktowy' }}</h2>
                    @if (! empty($data['intro']))
                        <p class="mt-2 text-sm text-slate-700">{{ $data['intro'] }}</p>
                    @endif

                    @if (session('cms_contact_success'))
                        <div class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm font-medium text-emerald-900" role="status">
                            {{ session('cms_contact_success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-4 rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900" role="alert">
                            <p class="font-semibold">Popraw błędy w formularzu:</p>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('cms.contact.store') }}" class="mt-6 space-y-4">
                        @csrf
                        @honeypot
                        <input type="hidden" name="form_key" value="{{ $data['form_key'] ?? 'contact' }}">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="sender_name" class="block text-sm font-semibold text-slate-800">Imię i nazwisko *</label>
                                <input id="sender_name" name="sender_name" type="text" required value="{{ old('sender_name') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="sender_email" class="block text-sm font-semibold text-slate-800">Adres e-mail *</label>
                                <input id="sender_email" name="sender_email" type="email" required value="{{ old('sender_email') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="sender_phone" class="block text-sm font-semibold text-slate-800">Telefon (opcjonalnie)</label>
                                <input id="sender_phone" name="sender_phone" type="tel" value="{{ old('sender_phone') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="subject" class="block text-sm font-semibold text-slate-800">Temat wiadomości *</label>
                                <input id="subject" name="subject" type="text" required value="{{ old('subject') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>

                        <div>
                            <label for="message" class="block text-sm font-semibold text-slate-800">Treść wiadomości *</label>
                            <textarea id="message" name="message" rows="5" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('message') }}</textarea>
                        </div>

                        @if ($settings->rodo_clause)
                            <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                                {{ $settings->rodo_clause }}
                            </div>
                        @endif

                        <div class="flex items-start gap-2">
                            <input id="rodo_accepted" name="rodo_accepted" type="checkbox" value="1" required class="mt-1 h-4 w-4 rounded border-slate-300">
                            <label for="rodo_accepted" class="text-xs text-slate-800">
                                Potwierdzam zapoznanie się z klauzulą informacyjną RODO i wyrażam zgodę na przetwarzanie danych w celu obsługi zapytania. *
                            </label>
                        </div>

                        <button type="submit" class="rounded-lg bg-blue-800 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">
                            Wyślij wiadomość
                        </button>
                    </form>
                </div>
            </section>
            @break

        @case('safe_embed')
            @if (! empty($data['embed_url']) && app(\Cms\Core\Services\WcagAuditorService::class)->isAllowedEmbedHost($data['embed_url']))
                <section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                    <div class="aspect-video overflow-hidden rounded-xl border border-slate-200 bg-black">
                        <iframe
                            src="{{ $data['embed_url'] }}"
                            title="{{ $data['title'] ?? 'Osadzony materiał zewnętrzny' }}"
                            class="h-full w-full"
                            loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                        ></iframe>
                    </div>
                </section>
            @endif
            @break
    @endswitch
@endforeach
