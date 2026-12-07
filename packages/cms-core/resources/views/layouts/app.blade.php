@php
    $settings = app(\Cms\Core\Settings\GeneralSettings::class);
    $activeAlerts = config('cms.features.alerts', true)
        ? \Cms\Core\Models\Alert::query()->currentlyActive()->get()
        : collect();
    $headerMenu = \Cms\Core\Models\Menu::query()->where('key', 'header')->with('rootItems')->first();
    $footerMenu = \Cms\Core\Models\Menu::query()->where('key', 'footer_primary')->with('rootItems')->first();

    $pageTitle = ($seoTitle ?? null) ?: ($settings->default_seo_title ?: $settings->site_name);
    $pageDescription = ($seoDescription ?? null) ?: $settings->default_seo_description;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }} | {{ $settings->site_name }}</title>
    @if ($pageDescription)
        <meta name="description" content="{{ $pageDescription }}">
    @endif
    @if (! empty($seoNoindex))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta property="og:title" content="{{ $pageTitle }}">
    @if ($pageDescription)
        <meta property="og:description" content="{{ $pageDescription }}">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Natychmiastowe odtworzenie ustawień WCAG przed renderowaniem strony (brak mrugania FOUC) --}}
    <script>
        (function () {
            try {
                var prefs = JSON.parse(localStorage.getItem('cms_wcag_prefs') || '{}');
                var root = document.documentElement;
                if (prefs.fontSize && ['100', '125', '150'].indexOf(prefs.fontSize) !== -1) {
                    root.dataset.wcagFont = prefs.fontSize;
                }
                if (prefs.contrast && ['normal', 'black-yellow', 'yellow-black'].indexOf(prefs.contrast) !== -1) {
                    root.dataset.wcagContrast = prefs.contrast;
                }
                if (prefs.underlineLinks) {
                    root.dataset.wcagUnderline = '1';
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    {{-- Skip-link WCAG 2.1 AA --}}
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-blue-900 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-amber-400"
    >
        Przejdź do głównej treści
    </a>

    {{-- Pasek dostępności WCAG 2.1 AA (dla JST / włączany flagą cms.features.jst_wcag) --}}
    @if (config('cms.features.jst_wcag', true))
        <div
            x-data="wcagToolbar()"
            class="wcag-bar border-b border-slate-200 bg-slate-900 text-slate-100 text-xs"
            role="region"
            aria-label="Pasek narzędzi dostępności WCAG"
        >
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold tracking-wide text-slate-300">Dostępność:</span>

                    <div class="inline-flex items-center rounded border border-slate-700" role="group" aria-label="Rozmiar czcionki">
                        <button type="button" @click="setFont('100')" :aria-pressed="fontSize === '100'" class="px-2 py-1 hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-amber-400" title="Domyślny rozmiar czcionki">A</button>
                        <button type="button" @click="setFont('125')" :aria-pressed="fontSize === '125'" class="border-l border-slate-700 px-2 py-1 font-semibold hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-amber-400" title="Powiększona czcionka (125%)">A+</button>
                        <button type="button" @click="setFont('150')" :aria-pressed="fontSize === '150'" class="border-l border-slate-700 px-2 py-1 font-bold hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-amber-400" title="Duża czcionka (150%)">A++</button>
                    </div>

                    <div class="inline-flex items-center rounded border border-slate-700" role="group" aria-label="Tryb kontrastu">
                        <button type="button" @click="setContrast('normal')" :aria-pressed="contrast === 'normal'" class="px-2 py-1 hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-amber-400" title="Kontrast standardowy">Standard</button>
                        <button type="button" @click="setContrast('black-yellow')" :aria-pressed="contrast === 'black-yellow'" class="border-l border-slate-700 bg-black px-2 py-1 font-bold text-yellow-300 hover:opacity-90 focus-visible:outline-2 focus-visible:outline-amber-400" title="Wysoki kontrast: czarno-żółty">A</button>
                        <button type="button" @click="setContrast('yellow-black')" :aria-pressed="contrast === 'yellow-black'" class="border-l border-slate-700 bg-yellow-300 px-2 py-1 font-bold text-black hover:opacity-90 focus-visible:outline-2 focus-visible:outline-amber-400" title="Wysoki kontrast: żółto-czarny">A</button>
                    </div>

                    <button
                        type="button"
                        @click="toggleUnderline()"
                        :aria-pressed="underlineLinks"
                        class="rounded border border-slate-700 px-2 py-1 underline hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-amber-400"
                    >
                        Podkreśl linki
                    </button>

                    <button
                        type="button"
                        @click="resetAll()"
                        class="rounded border border-slate-700 px-2 py-1 text-slate-300 hover:bg-slate-700 hover:text-white focus-visible:outline-2 focus-visible:outline-amber-400"
                    >
                        Resetuj
                    </button>
                </div>

                <div class="flex items-center gap-4">
                    @if ($settings->bip_url)
                        <a href="{{ $settings->bip_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-amber-300 underline-offset-2 hover:underline">
                            BIP <span class="sr-only">(otwiera się w nowej karcie)</span>
                        </a>
                    @endif
                    <a href="{{ route('cms.accessibility-declaration') }}" class="text-slate-200 underline-offset-2 hover:underline">
                        Deklaracja dostępności
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Pasek pilnych komunikatów / alertów --}}
    @if ($activeAlerts->isNotEmpty())
        <div role="region" aria-label="Pilne komunikaty">
            @foreach ($activeAlerts as $alert)
                @php
                    $severityStyles = match ($alert->severity->value) {
                        'critical' => 'bg-red-700 text-white border-red-800',
                        'warning' => 'bg-amber-400 text-slate-950 border-amber-500',
                        default => 'bg-blue-700 text-white border-blue-800',
                    };
                @endphp
                <div
                    x-data="{ open: true }"
                    x-show="open"
                    class="border-b {{ $severityStyles }}"
                    role="alert"
                >
                    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2.5 text-sm sm:px-6 lg:px-8">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <strong class="font-bold">{{ $alert->title }}</strong>
                            @if ($alert->message)
                                <span>{{ $alert->message }}</span>
                            @endif
                            @if ($alert->cta_url)
                                <a href="{{ $alert->cta_url }}" class="font-semibold underline underline-offset-2">
                                    {{ $alert->cta_label ?: 'Szczegóły komunikatu' }}
                                </a>
                            @endif
                        </div>
                        @if ($alert->is_dismissible)
                            <button
                                type="button"
                                @click="open = false"
                                class="shrink-0 rounded p-1 font-bold hover:opacity-75 focus-visible:outline-2 focus-visible:outline-current"
                                aria-label="Zamknij komunikat: {{ $alert->title }}"
                            >
                                ✕
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Nagłówek i nawigacja główna --}}
    <header x-data="{ mobileOpen: false }" class="border-b border-slate-200 bg-white shadow-xs">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('cms.home') }}" class="flex flex-col focus-visible:outline-2 focus-visible:outline-blue-700">
                <span class="text-xl font-bold tracking-tight text-slate-900">{{ $settings->site_name }}</span>
                @if ($settings->tagline)
                    <span class="text-xs text-slate-600">{{ $settings->tagline }}</span>
                @endif
            </a>

            <button
                type="button"
                @click="mobileOpen = !mobileOpen"
                :aria-expanded="mobileOpen"
                aria-controls="primary-navigation"
                class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-100 md:hidden"
            >
                Menu
            </button>

            <nav aria-label="Nawigacja główna" class="hidden md:flex md:items-center md:gap-6">
                @if ($headerMenu && $headerMenu->rootItems->isNotEmpty())
                    @foreach ($headerMenu->rootItems as $item)
                        <a
                            href="{{ $item->resolveUrl() }}"
                            @if ($item->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
                            class="text-sm font-semibold text-slate-700 transition hover:text-blue-700"
                        >
                            {{ $item->label }}
                            @if ($item->open_in_new_tab)
                                <span class="sr-only">(otwiera się w nowej karcie)</span>
                            @endif
                        </a>
                    @endforeach
                @else
                    <a href="{{ route('cms.home') }}" class="text-sm font-semibold text-slate-700 hover:text-blue-700">Start</a>
                    <a href="{{ route('cms.posts.index') }}" class="text-sm font-semibold text-slate-700 hover:text-blue-700">Aktualności</a>
                    @if (config('cms.features.events', true))
                        <a href="{{ route('cms.events.index') }}" class="text-sm font-semibold text-slate-700 hover:text-blue-700">Wydarzenia</a>
                    @endif
                    @if (config('cms.features.galleries', true))
                        <a href="{{ route('cms.galleries.index') }}" class="text-sm font-semibold text-slate-700 hover:text-blue-700">Galerie</a>
                    @endif
                @endif
            </nav>
        </div>

        <nav id="primary-navigation" x-show="mobileOpen" x-cloak aria-label="Nawigacja mobilna" class="border-t border-slate-200 bg-white px-4 py-3 md:hidden">
            <ul class="space-y-2">
                @if ($headerMenu && $headerMenu->rootItems->isNotEmpty())
                    @foreach ($headerMenu->rootItems as $item)
                        <li>
                            <a href="{{ $item->resolveUrl() }}" class="block rounded px-2 py-1.5 text-sm font-semibold text-slate-800 hover:bg-slate-100">
                                {{ $item->label }}
                            </a>
                        </li>
                    @endforeach
                @else
                    <li><a href="{{ route('cms.home') }}" class="block rounded px-2 py-1.5 text-sm font-semibold text-slate-800">Start</a></li>
                    <li><a href="{{ route('cms.posts.index') }}" class="block rounded px-2 py-1.5 text-sm font-semibold text-slate-800">Aktualności</a></li>
                    @if (config('cms.features.events', true))
                        <li><a href="{{ route('cms.events.index') }}" class="block rounded px-2 py-1.5 text-sm font-semibold text-slate-800">Wydarzenia</a></li>
                    @endif
                    @if (config('cms.features.galleries', true))
                        <li><a href="{{ route('cms.galleries.index') }}" class="block rounded px-2 py-1.5 text-sm font-semibold text-slate-800">Galerie</a></li>
                    @endif
                @endif
            </ul>
        </nav>
    </header>

    {{-- Baner podglądu szkicu --}}
    @if (! empty($isPreview))
        <div class="bg-amber-100 border-b border-amber-300 px-4 py-2 text-center text-sm font-semibold text-amber-950" role="status">
            Tryb podglądu szkicu — ta treść nie jest jeszcze publicznie dostępna.
        </div>
    @endif

    {{-- Główna treść strony --}}
    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('content')
    </main>

    {{-- Stopka --}}
    <footer class="mt-16 border-t border-slate-200 bg-slate-900 text-slate-200">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-3 lg:px-8">
            <div>
                <h2 class="text-base font-bold text-white">{{ $settings->organization_name }}</h2>
                @if ($settings->address)
                    <p class="mt-2 text-sm text-slate-300">{{ $settings->address }}</p>
                @endif
                <dl class="mt-3 space-y-1 text-sm text-slate-300">
                    @if ($settings->phone)
                        <div><dt class="inline font-semibold">Tel.:</dt> <dd class="inline"><a href="tel:{{ preg_replace('/[^+\d]/', '', $settings->phone) }}" class="hover:underline">{{ $settings->phone }}</a></dd></div>
                    @endif
                    @if ($settings->email)
                        <div><dt class="inline font-semibold">E-mail:</dt> <dd class="inline"><a href="mailto:{{ $settings->email }}" class="hover:underline">{{ $settings->email }}</a></dd></div>
                    @endif
                    @if ($settings->nip)
                        <div><dt class="inline font-semibold">NIP:</dt> <dd class="inline">{{ $settings->nip }}</dd></div>
                    @endif
                    @if ($settings->regon)
                        <div><dt class="inline font-semibold">REGON:</dt> <dd class="inline">{{ $settings->regon }}</dd></div>
                    @endif
                    @if ($settings->edoreczenia_address)
                        <div><dt class="inline font-semibold">e-Doręczenia:</dt> <dd class="inline">{{ $settings->edoreczenia_address }}</dd></div>
                    @endif
                </dl>
            </div>

            <div>
                <h2 class="text-base font-bold text-white">Godziny pracy</h2>
                @if ($settings->office_hours)
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-300">{{ $settings->office_hours }}</p>
                @endif
            </div>

            <div>
                <h2 class="text-base font-bold text-white">Na skróty</h2>
                <ul class="mt-2 space-y-1.5 text-sm">
                    @if ($footerMenu && $footerMenu->rootItems->isNotEmpty())
                        @foreach ($footerMenu->rootItems as $item)
                            <li>
                                <a href="{{ $item->resolveUrl() }}" @if ($item->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif class="text-slate-300 hover:text-white hover:underline">
                                    {{ $item->label }}
                                </a>
                            </li>
                        @endforeach
                    @endif
                    @if (config('cms.features.jst_wcag', true))
                        <li><a href="{{ route('cms.accessibility-declaration') }}" class="text-slate-300 hover:text-white hover:underline">Deklaracja dostępności</a></li>
                    @endif
                    @if ($settings->bip_url)
                        <li><a href="{{ $settings->bip_url }}" target="_blank" rel="noopener noreferrer" class="text-slate-300 hover:text-white hover:underline">Biuletyn Informacji Publicznej (BIP)</a></li>
                    @endif
                    @if ($settings->epuap_url)
                        <li><a href="{{ $settings->epuap_url }}" target="_blank" rel="noopener noreferrer" class="text-slate-300 hover:text-white hover:underline">Elektroniczna skrzynka podawcza (ePUAP)</a></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="border-t border-slate-800 py-4 text-center text-xs text-slate-400">
            © {{ now()->year }} {{ $settings->organization_name }}. {{ $settings->footer_text }}
        </div>
    </footer>
</body>
</html>
