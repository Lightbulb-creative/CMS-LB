@php
    $settings = app(\Cms\Core\Settings\GeneralSettings::class);
    $activeAlerts = config('cms.features.alerts', true)
        ? \Cms\Core\Models\Alert::query()->currentlyActive()->get()
        : collect();
    $headerMenu = \Cms\Core\Models\Menu::query()->where('key', 'header')->with('rootItems')->first();

    $pageTitle = ($seoTitle ?? null) ?: ($settings->default_seo_title ?: $settings->site_name);
    $pageDescription = ($seoDescription ?? null) ?: $settings->default_seo_description;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }} — {{ $settings->site_name }}</title>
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

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Natychmiastowe odtworzenie ustawień WCAG przed pierwszym renderowaniem (brak FOUC) --}}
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
<body class="theme-zagnansk min-h-screen flex flex-col">
    <a class="skip-link" href="#main-content">Przejdź do treści głównej</a>

    {{-- 1. Pasek dostępności WCAG 2.1 AA + przejście do prawdziwego Panelu CMS --}}
    @if (config('cms.features.jst_wcag', true))
        <div
            x-data="wcagToolbar()"
            class="wcag-bar"
            role="region"
            aria-label="Narzędzia dostępności i panel administracyjny"
        >
            <div class="zg-container wcag-inner">
                <div class="wcag-group">
                    <span class="wcag-label">Dostępność:</span>
                    <button type="button" class="wcag-btn" @click="setFont('100')" :aria-pressed="fontSize === '100'" title="Domyślny rozmiar czcionki">A</button>
                    <button type="button" class="wcag-btn" @click="setFont('125')" :aria-pressed="fontSize === '125'" title="Powiększona czcionka">A+</button>
                    <button type="button" class="wcag-btn" @click="setFont('150')" :aria-pressed="fontSize === '150'" title="Największa czcionka">A++</button>
                    <span class="wcag-sep" aria-hidden="true"></span>
                    <button type="button" class="wcag-btn" @click="setContrast('normal')" :aria-pressed="contrast === 'normal'" title="Domyślny kontrast">Standard</button>
                    <button type="button" class="wcag-btn" @click="setContrast('black-yellow')" :aria-pressed="contrast === 'black-yellow'" title="Wysoki kontrast żółty na czarnym">Kontrast C/Ż</button>
                    <button type="button" class="wcag-btn" @click="setContrast('yellow-black')" :aria-pressed="contrast === 'yellow-black'" title="Wysoki kontrast czarny na białym">Kontrast B/C</button>
                    <button type="button" class="wcag-btn" @click="toggleUnderline()" :aria-pressed="underlineLinks" title="Podkreśl wszystkie linki">Podkreśl linki</button>
                    <button type="button" class="wcag-btn" @click="resetAll()" title="Przywróć domyślne ustawienia dostępności">Reset</button>
                </div>
                <div class="wcag-group">
                    <a href="{{ route('cms.accessibility-declaration') }}" class="wcag-btn" style="text-decoration:none;">Deklaracja WCAG</a>
                    <a href="{{ url('/'.config('cms.admin_path', 'panel')) }}" class="cms-trigger">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        Panel CMS
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- 2. Pasek pilnych komunikatów (zarządzany 1 kliknięciem w Filament) --}}
    @if ($activeAlerts->isNotEmpty())
        <div role="region" aria-label="Pilne komunikaty">
            @foreach ($activeAlerts as $alert)
                <div x-data="{ open: true }" x-show="open" class="alert-banner" role="alert">
                    <div class="zg-container alert-inner">
                        <div class="alert-main">
                            <span class="alert-tag">{{ $alert->severity->label() }}</span>
                            <span>
                                <strong>{{ $alert->title }}</strong>
                                @if ($alert->message)
                                    — {{ $alert->message }}
                                @endif
                                @if ($alert->cta_url)
                                    <a href="{{ $alert->cta_url }}" style="font-weight:700;text-decoration:underline;margin-left:6px;">
                                        {{ $alert->cta_label ?: 'Więcej informacji' }}
                                    </a>
                                @endif
                            </span>
                        </div>
                        @if ($alert->is_dismissible)
                            <button type="button" class="alert-close" @click="open = false" aria-label="Zamknij komunikat: {{ $alert->title }}">Zamknij</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- 3. Nagłówek z herbem Gminy Zagnańsk i BIP --}}
    <header x-data="{ mobileOpen: false }" class="site-header">
        <div class="zg-container header-inner">
            <a href="{{ route('cms.home') }}" class="brand" aria-label="{{ $settings->site_name }} — strona główna">
                <svg class="brand-crest" viewBox="0 0 40 46" fill="none" aria-hidden="true">
                    <path d="M3 4h34v20c0 11.5-8.2 17.6-17 20C11.2 41.6 3 35.5 3 24V4Z" fill="#123C2B" stroke="#A85824" stroke-width="2"/>
                    <path d="M20 11v22" stroke="#E6C79C" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M20 12c-4.5 1-7.5 4.8-7.5 9.5 0 4.2 3.2 7.2 7.5 7.2s7.5-3 7.5-7.2c0-4.7-3-8.5-7.5-9.5Z" fill="#1F5940" stroke="#E6C79C" stroke-width="1.4"/>
                    <path d="M20 17l-4 3.5M20 21.5l4-3.5M20 25l-3.5-2.5" stroke="#E6C79C" stroke-width="1.2" stroke-linecap="round"/>
                </svg>
                <span>
                    <span class="brand-title">{{ $settings->site_name }}</span>
                    <span class="brand-sub">{{ $settings->tagline ?: 'Powiat Kielecki • Świętokrzyskie' }}</span>
                </span>
            </a>

            <nav class="main-nav" :class="{ 'open': mobileOpen }" id="main-nav" aria-label="Menu główne">
                @if ($headerMenu && $headerMenu->rootItems->isNotEmpty())
                    @foreach ($headerMenu->rootItems as $item)
                        <a
                            href="{{ $item->resolveUrl() }}"
                            @if ($item->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif
                            @click="mobileOpen = false"
                        >
                            {{ $item->label }}
                        </a>
                    @endforeach
                @else
                    <a href="{{ route('cms.posts.index') }}">Aktualności</a>
                    <a href="{{ route('cms.home') }}#dla-mieszkanca">Mieszkaniec</a>
                    <a href="{{ route('cms.events.index') }}">Wydarzenia</a>
                    <a href="{{ route('cms.home') }}#turystyka">Dziedzictwo i turystyka</a>
                    <a href="{{ route('cms.home') }}#kontakt">Urząd i kontakt</a>
                @endif
            </nav>

            <div class="header-actions">
                @if ($settings->bip_url)
                    <a href="{{ $settings->bip_url }}" target="_blank" rel="noopener noreferrer" class="bip-link" aria-label="Biuletyn Informacji Publicznej Gminy Zagnańsk (otwiera się w nowej karcie)">
                        BIP
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>
                @endif
                <button type="button" class="mobile-menu-btn" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen" aria-controls="main-nav">
                    Menu
                </button>
            </div>
        </div>
    </header>

    @if (! empty($isPreview))
        <div class="alert-banner" style="background:var(--accent-tint);border-color:var(--accent);" role="status">
            <div class="zg-container alert-inner" style="justify-content:center;">
                <strong>Tryb podglądu szkicu</strong> — ta treść nie jest jeszcze publicznie dostępna.
            </div>
        </div>
    @endif

    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('content')
    </main>

    {{-- Pasek INFO24 --}}
    <div class="info24-bar" aria-label="Linki do instytucji zewnętrznych INFO24">
        <div class="zg-container info24-links">
            <strong>INFO24</strong>
            @if ($settings->bip_url)
                <a href="{{ $settings->bip_url }}" target="_blank" rel="noopener noreferrer">BIP Zagnańsk</a>
            @endif
            <a href="https://www.powiat.kielce.pl" target="_blank" rel="noopener noreferrer">Starostwo Powiatowe w Kielcach</a>
            <a href="https://www.swietokrzyskie.pro" target="_blank" rel="noopener noreferrer">Urząd Marszałkowski</a>
            <a href="https://www.gov.pl" target="_blank" rel="noopener noreferrer">Portal Gov.pl</a>
        </div>
    </div>

    {{-- 4-kolumnowa stopka redakcyjna --}}
    <footer class="site-footer">
        <div class="zg-container">
            <div class="footer-grid">
                <div>
                    <h3>{{ $settings->organization_name }}</h3>
                    <p style="margin:0 0 10px;">
                        {{ $settings->address }}<br>
                        Tel.: {{ $settings->phone }} • {{ $settings->email }}
                    </p>
                </div>
                <div>
                    <h3>Dla mieszkańca</h3>
                    <ul class="footer-list">
                        <li><a href="{{ route('cms.home') }}#dla-mieszkanca">Gospodarka odpadami</a></li>
                        <li><a href="{{ route('cms.home') }}#dla-mieszkanca">Podatki i opłaty lokalne</a></li>
                        <li><a href="{{ route('cms.events.index') }}">Kalendarz wydarzeń</a></li>
                        <li><a href="{{ route('cms.home') }}#kontakt">Formularz kontaktowy</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Dziedzictwo</h3>
                    <ul class="footer-list">
                        <li><a href="{{ route('cms.home') }}#turystyka">Dąb Bartek</a></li>
                        <li><a href="{{ route('cms.home') }}#turystyka">Ruiny Huty „Józef” w Samsonowie</a></li>
                        <li><a href="{{ route('cms.home') }}#turystyka">Kamieniołom Zachełmie</a></li>
                        <li><a href="{{ route('cms.galleries.index') }}">Galerie zdjęć</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Dostępność i prawo</h3>
                    <ul class="footer-list">
                        <li><a href="{{ route('cms.accessibility-declaration') }}">Deklaracja dostępności (WCAG 2.1 AA)</a></li>
                        <li><a href="{{ route('cms.home') }}#kontakt">Klauzula informacyjna RODO</a></li>
                        <li><a href="{{ url('/'.config('cms.admin_path', 'panel')) }}">Logowanie redaktora (CMS)</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© {{ now()->year }} {{ $settings->organization_name }} — {{ $settings->footer_text }}</span>
                <span>Silnik: Autorski CMS JST (Laravel 13 + Filament 5 + WCAG 2.1 AA)</span>
            </div>
        </div>
    </footer>
</body>
</html>
