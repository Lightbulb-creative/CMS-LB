@extends('cms::layouts.app', [
    'seoTitle' => $page?->seo_meta['title'] ?? $page?->title,
    'seoDescription' => $page?->seo_meta['description'] ?? $page?->excerpt,
    'seoNoindex' => $page?->seo_meta['noindex'] ?? false,
])

@section('content')
    @if ($page && $page->is_homepage)
        @php
            $settings = app(\Cms\Core\Settings\GeneralSettings::class);
            $categories = \Cms\Core\Models\Category::query()->forPosts()->get();
            $posts = \Cms\Core\Models\Post::query()
                ->published()
                ->with(['categories', 'media'])
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->limit(9)
                ->get();
            $events = \Cms\Core\Models\Event::query()
                ->published()
                ->orderBy('starts_at')
                ->limit(5)
                ->get();

            $postsJson = $posts->map(function (\Cms\Core\Models\Post $p): array {
                $media = $p->getFirstMedia('featured');
                $fallbackImg = $p->seo_meta['theme_image'] ?? null;

                return [
                    'id' => $p->id,
                    'slug' => $p->slug,
                    'url' => route('cms.posts.show', $p->slug),
                    'title' => (string) $p->title,
                    'excerpt' => (string) $p->excerpt,
                    'category' => (string) ($p->categories->first()?->name ?? 'Komunikaty'),
                    'date' => $p->published_at?->translatedFormat('d.m.Y') ?? '',
                    'image' => $media ? ($media->hasGeneratedConversion('card') ? $media->getUrl('card') : $media->getUrl()) : ($fallbackImg ? asset($fallbackImg) : ''),
                    'alt' => (string) ($p->seo_meta['featured_alt'] ?? $p->title),
                    'isPinned' => (bool) $p->is_pinned,
                ];
            })->values();

            $polishMonths = [1=>'STY',2=>'LUT',3=>'MAR',4=>'KWI',5=>'MAJ',6=>'CZE',7=>'LIP',8=>'SIE',9=>'WRZ',10=>'PAŹ',11=>'LIS',12=>'GRU'];
        @endphp

        <div
            x-data="{
                posts: {{ \Illuminate\Support\Js::from($postsJson) }},
                activeCategory: 'Wszystkie',
                searchQuery: '',
                modalTitle: '',
                modalHtml: '',
                get filteredPosts() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.posts.filter((item) => {
                        const matchCat = this.activeCategory === 'Wszystkie' || item.category === this.activeCategory;
                        const matchQ = !q || item.title.toLowerCase().includes(q) || item.excerpt.toLowerCase().includes(q) || item.category.toLowerCase().includes(q);
                        return matchCat && matchQ;
                    });
                },
                quickSearch(term) {
                    this.searchQuery = term;
                    document.getElementById('aktualnosci')?.scrollIntoView({ behavior: 'smooth' });
                },
                openService(key) {
                    const map = {
                        odpady: {
                            title: 'Gospodarka odpadami komunalnymi',
                            html: '<p>Najważniejsze informacje o odbiorze odpadów na terenie Gminy Zagnańsk:</p><ul><li><strong>PSZOK Zagnańsk:</strong> czynny w środy (10:00–17:00) i soboty (8:00–14:00).</li><li><strong>Deklaracja o wysokości opłaty:</strong> do złożenia w pokoju nr 8 lub przez ePUAP.</li><li><strong>Ulga kompostownikowa:</strong> obniżenie opłaty dla właścicieli nieruchomości kompostujących bioodpady.</li></ul>'
                        },
                        podatki: {
                            title: 'Podatki i opłaty lokalne',
                            html: '<p>Terminy płatności rat podatku od nieruchomości, rolnego i leśnego:</p><ul><li>I rata — do 15 marca</li><li>II rata — do 15 maja</li><li>III rata — do 15 września</li><li>IV rata — do 15 listopada</li></ul><p>Wpłaty przyjmowane są na indywidualny numer rachunku podany w decyzji lub w kasie Urzędu Gminy.</p>'
                        },
                        epuap: {
                            title: 'Załatw sprawę online (ePUAP / e-Doręczenia)',
                            html: '<p>Sprawy urzędowe załatwisz bez wychodzenia z domu, podpisując wniosek Profilem Zaufanym lub aplikacją mObywatel:</p><ul><li>Adres skrzynki ePUAP: <code>/6r7dx19slz/skrytka</code></li><li>Adres do e-Doręczeń (ADE): <code>AE:PL-93434-56434-UCAHW-29</code></li></ul><p><a href=&quot;https://www.gov.pl&quot; target=&quot;_blank&quot; rel=&quot;noopener noreferrer&quot; class=&quot;btn btn-primary&quot;>Przejdź do Gov.pl</a></p>'
                        },
                        oswiata: {
                            title: 'Oświata, szkoły i żłobek',
                            html: '<p>Wykaz placówek oświatowych prowadzonych przez Gminę Zagnańsk:</p><ul><li>Zespół Szkoły Podstawowej nr 2 i Przedszkola w Zagnańsku</li><li>Zespół Szkoły Podstawowej i Przedszkola w Samsonowie</li><li>Szkoła Podstawowa w Tumlinie oraz w Kajetanowie</li><li>Gminny Żłobek w Zagnańsku — nabór i opłaty</li></ul>'
                        },
                        solectwa: {
                            title: 'Sołectwa Gminy Zagnańsk',
                            html: '<p>Gmina Zagnańsk obejmuje 18 sołectw: Bartków, Belno, Chrusty, Długojów, Goleniawy, Gruszka, Janaszów, Jaworze, Kajetanów, Kaniów, Kołomań, Lekomin, Szałas, Samsonów, Tumlin, Umer, Zachełmie, Zagnańsk.</p>'
                        },
                        bip: {
                            title: 'Biuletyn Informacji Publicznej (BIP)',
                            html: '<p>Biuletyn Informacji Publicznej jest osobnym, niezależnym systemem ustawowym.</p><p><a href=&quot;https://bip.zagnansk.pl&quot; target=&quot;_blank&quot; rel=&quot;noopener noreferrer&quot; class=&quot;btn btn-primary&quot;>Otwórz bip.zagnansk.pl</a></p>'
                        }
                    };
                    if (map[key]) {
                        this.modalTitle = map[key].title;
                        this.modalHtml = map[key].html;
                        this.$refs.serviceDialog.showModal();
                    }
                }
            }"
        >
            {{-- HERO — Dąb Bartek + Wyszukiwarka + Pasek spraw --}}
            <section class="hero" id="top" aria-label="Powitanie i wyszukiwarka">
                <div class="hero-scrim" aria-hidden="true"></div>
                <div class="zg-container hero-body">
                    <div class="hero-grid">
                        <div>
                            <div class="hero-eyebrow">Kraina Dębu Bartka • Góry Świętokrzyskie</div>
                            <h1>{{ $page->title }}</h1>
                            <p class="hero-lead">{{ $page->excerpt }}</p>
                        </div>

                        <div class="hero-search-wrap">
                            <label for="search-input" class="hero-search-label">Wyszukaj sprawę lub komunikat</label>
                            <form class="hero-search" role="search" @submit.prevent="document.getElementById('aktualnosci')?.scrollIntoView({ behavior: 'smooth' })">
                                <input type="search" id="search-input" x-model="searchQuery" placeholder="Np. odpady, podatki, Zachełmie, sesja..." autocomplete="off">
                                <button type="submit">Szukaj</button>
                            </form>
                            <div class="hero-shortcuts" aria-label="Często szukane">
                                <button type="button" @click="quickSearch('Sesja')">Sesja Rady</button>
                                <button type="button" @click="quickSearch('Zachełmi')">Przejazdy kolejowe</button>
                                <button type="button" @click="quickSearch('PKD')">PKD 2025</button>
                                <button type="button" @click="quickSearch('PSZOK')">PSZOK</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Architektoniczny pasek 6 spraw mieszkańca --}}
                <div class="civic-strip" id="dla-mieszkanca" aria-label="Najważniejsze sprawy dla mieszkańca">
                    <div class="zg-container">
                        <div class="civic-grid">
                            <button type="button" class="civic-item" @click="openService('odpady')">
                                <svg class="icon icon-lg" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
                                <strong>Gospodarka odpadami</strong>
                                <span>Harmonogramy, PSZOK i deklaracje</span>
                            </button>
                            <button type="button" class="civic-item" @click="openService('podatki')">
                                <svg class="icon icon-lg" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
                                <strong>Podatki i opłaty</strong>
                                <span>Terminy rat i rachunki bankowe</span>
                            </button>
                            <button type="button" class="civic-item" @click="openService('epuap')">
                                <svg class="icon icon-lg" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 15l2 2 4-4"/></svg>
                                <strong>ePUAP / e-Doręczenia</strong>
                                <span>Załatw sprawę przez internet</span>
                            </button>
                            <button type="button" class="civic-item" @click="openService('oswiata')">
                                <svg class="icon icon-lg" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
                                <strong>Oświata i żłobek</strong>
                                <span>Szkoły, przedszkola, nabory</span>
                            </button>
                            <button type="button" class="civic-item" @click="openService('solectwa')">
                                <svg class="icon icon-lg" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9 20v-6h6v6"/></svg>
                                <strong>Sołectwa i rada</strong>
                                <span>Sołtysi i Fundusz Sołecki</span>
                            </button>
                            <button type="button" class="civic-item" @click="openService('bip')">
                                <svg class="icon icon-lg" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V10"/><path d="M19 21V10"/><path d="M9 21V10"/><path d="M15 21V10"/><path d="M2 10l10-6 10 6Z"/></svg>
                                <strong>BIP i przetargi</strong>
                                <span>Uchwały, ogłoszenia, rejestr umów</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- SEKCJA AKTUALNOŚCI (Zasilana bezpośrednio z bazy CMS / Filament) --}}
            <section class="zg-section" id="aktualnosci" aria-labelledby="news-heading">
                <div class="zg-container">
                    <div class="section-bar">
                        <h2 id="news-heading">Aktualności</h2>
                        <div class="filter-tabs" role="group" aria-label="Filtruj aktualności po kategorii">
                            <button type="button" class="filter-tab" :class="{ active: activeCategory === 'Wszystkie' }" @click="activeCategory = 'Wszystkie'">Wszystkie</button>
                            @foreach ($categories as $category)
                                <button type="button" class="filter-tab" :class="{ active: activeCategory === '{{ addslashes((string) $category->name) }}' }" @click="activeCategory = '{{ addslashes((string) $category->name) }}'">
                                    {{ $category->name }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="searchQuery.trim() !== ''" x-cloak style="margin-bottom:20px;font-size:0.9rem;color:var(--text-muted);">
                        Wyniki wyszukiwania dla: <strong x-text="searchQuery"></strong> (<span x-text="filteredPosts.length"></span>) —
                        <button type="button" class="read-more" style="display:inline;background:none;border:none;cursor:pointer;" @click="searchQuery = ''">Wyczyść filtr</button>
                    </div>

                    <template x-if="filteredPosts.length === 0">
                        <p style="color:var(--text-muted);">Brak aktualności spełniających wybrane kryteria.</p>
                    </template>

                    {{-- Lead story (pierwszy wpis) --}}
                    <template x-if="filteredPosts.length > 0">
                        <article class="news-lead">
                            <div class="news-lead-media">
                                <img :src="filteredPosts[0].image || '/images/zagnansk/hero-bartek.jpg'" :alt="filteredPosts[0].alt">
                            </div>
                            <div class="news-lead-body">
                                <div class="news-meta-line">
                                    <span class="news-cat" x-text="filteredPosts[0].category"></span>
                                    <span>•</span>
                                    <time x-text="filteredPosts[0].date"></time>
                                </div>
                                <h3>
                                    <a :href="filteredPosts[0].url" style="color:inherit;" x-text="filteredPosts[0].title"></a>
                                </h3>
                                <p x-text="filteredPosts[0].excerpt"></p>
                                <a :href="filteredPosts[0].url" class="read-more">Czytaj komunikat →</a>
                            </div>
                        </article>
                    </template>

                    {{-- Pozostałe wpisy w 3-kolumnowej siatce redakcyjnej --}}
                    <div class="news-list-grid" x-show="filteredPosts.length > 1">
                        <template x-for="item in filteredPosts.slice(1)" :key="item.id">
                            <article class="news-entry">
                                <template x-if="item.image">
                                    <div class="news-entry-thumb">
                                        <img :src="item.image" :alt="item.alt" loading="lazy">
                                    </div>
                                </template>
                                <div class="news-meta-line">
                                    <span class="news-cat" x-text="item.category"></span>
                                    <span>•</span>
                                    <time x-text="item.date"></time>
                                </div>
                                <h3><a :href="item.url" style="color:inherit;" x-text="item.title"></a></h3>
                                <p x-text="item.excerpt"></p>
                                <a :href="item.url" class="read-more">Czytaj artykuł →</a>
                            </article>
                        </template>
                    </div>

                    <div style="margin-top:32px;text-align:right;">
                        <a href="{{ route('cms.posts.index') }}" class="btn btn-secondary">Wszystkie aktualności →</a>
                    </div>
                </div>
            </section>

            {{-- KALENDARZ WYDARZEŃ + PANEL URZĘDU GMINY --}}
            <section class="zg-section section-tinted" id="wydarzenia" aria-labelledby="events-heading">
                <div class="zg-container civic-split">
                    <div>
                        <div class="section-bar">
                            <h2 id="events-heading">Kalendarz wydarzeń</h2>
                            <a href="{{ route('cms.events.index') }}" class="read-more">Pełny kalendarz →</a>
                        </div>
                        <div class="event-table">
                            @forelse ($events as $event)
                                <article class="event-row">
                                    <div class="event-date-col" aria-hidden="true">
                                        <strong>{{ $event->starts_at->format('d') }}</strong>
                                        <span>{{ $polishMonths[(int) $event->starts_at->format('n')] ?? $event->starts_at->format('M') }}</span>
                                    </div>
                                    <div>
                                        <h3><a href="{{ route('cms.events.show', $event->slug) }}" style="color:inherit;">{{ $event->title }}</a></h3>
                                        <p>
                                            {{ $event->is_all_day ? $event->starts_at->format('d.m.Y (cały dzień)') : $event->starts_at->format('d.m.Y, H:i') }}
                                            @if ($event->location_name)
                                                • {{ $event->location_name }}
                                            @endif
                                        </p>
                                    </div>
                                </article>
                            @empty
                                <p style="color:var(--text-muted);padding-top:16px;">Brak zaplanowanych wydarzeń.</p>
                            @endforelse
                        </div>
                    </div>

                    <aside class="office-panel" aria-label="Godziny pracy i kontakt do Urzędu Gminy">
                        <h3>{{ $settings->organization_name }}</h3>
                        <ul class="hours-list">
                            <li><span>Pon., Wt., Czw., Pt.</span><strong>7:00 – 15:00</strong></li>
                            <li><span>Środa</span><strong>7:00 – 17:00</strong></li>
                            <li><span>Kasa urzędu (Pn–Pt)</span><strong>7:30 – 14:00</strong></li>
                        </ul>
                        <p class="office-details">
                            {{ $settings->address }}<br>
                            Tel.: <a href="tel:{{ preg_replace('/[^+\d]/', '', (string) $settings->phone) }}"><strong>{{ $settings->phone }}</strong></a><br>
                            E-mail: <a href="mailto:{{ $settings->email }}">{{ $settings->email }}</a><br>
                            @if ($settings->epuap_url)
                                ePUAP: <code>/6r7dx19slz/skrytka</code><br>
                            @endif
                            @if ($settings->edoreczenia_address)
                                e-Doręczenia: <code>{{ $settings->edoreczenia_address }}</code>
                            @endif
                        </p>
                        <div style="display:flex;gap:10px;flex-wrap:wrap;">
                            <a href="#kontakt" class="btn btn-primary">Napisz do urzędu</a>
                            <a href="{{ route('cms.accessibility-declaration') }}" class="btn btn-secondary">Deklaracja dostępności</a>
                        </div>
                    </aside>
                </div>
            </section>

            {{-- DZIEDZICTWO I TURYSTYKA — CIEMNY PAS LEŚNY (MOZAIKA 2:1) --}}
            <section class="dark-section" id="turystyka" aria-labelledby="tourism-heading">
                <div class="zg-container">
                    <div class="section-bar">
                        <h2 id="tourism-heading">Dziedzictwo i turystyka</h2>
                        <p class="dark-section-note">Pomniki przyrody, zabytki Staropolskiego Okręgu Przemysłowego i szlaki geologiczne Gminy Zagnańsk.</p>
                    </div>

                    <div class="heritage-mosaic">
                        <article class="heritage-card featured">
                            <img src="{{ asset('images/zagnansk/hero-bartek.jpg') }}" alt="Pomnikowy Dąb Bartek w Zagnańsku w promieniach popołudniowego słońca" loading="lazy">
                            <div class="heritage-caption">
                                <span class="heritage-place">Bartków • Pomnik przyrody</span>
                                <h3>Dąb Bartek</h3>
                                <p>Blisko 700-letni dąb szypułkowy i najbardziej rozpoznawalny symbol Gminy Zagnańsk, otoczony szlakami Puszczy Świętokrzyskiej.</p>
                            </div>
                        </article>

                        <div class="heritage-stack">
                            <article class="heritage-card">
                                <img src="{{ asset('images/zagnansk/samsonow-huta.jpg') }}" alt="Zabytkowe kamienne ruiny XIX-wiecznej Huty Józef w Samsonowie" loading="lazy">
                                <div class="heritage-caption">
                                    <span class="heritage-place">Samsonów • XIX wiek</span>
                                    <h3>Ruiny Huty „Józef”</h3>
                                    <p>Unikatowy zespół wielkopiecowy Staropolskiego Okręgu Przemysłowego z imponującą kamienną architekturą.</p>
                                </div>
                            </article>

                            <article class="heritage-card">
                                <img src="{{ asset('images/zagnansk/zachelmie-szlak.jpg') }}" alt="Odsłonięcia czerwonego piaskowca i ścieżka widokowa w rezerwacie Zachełmie" loading="lazy">
                                <div class="heritage-caption">
                                    <span class="heritage-place">Zachełmie • Rezerwat geologiczny</span>
                                    <h3>Kamieniołom Zachełmie</h3>
                                    <p>Miejsce światowego odkrycia najstarszych tropów czworonogów (tetrapoda) sprzed 395 milionów lat.</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            {{-- KONTAKT (Prawdziwy formularz RODO + Honeypot + Szyfrowanie) i DANE REJESTROWE --}}
            <section class="zg-section" id="kontakt" aria-labelledby="contact-heading">
                <div class="zg-container contact-layout">
                    <div class="panel-box">
                        <h2 id="contact-heading">Wyślij wiadomość do urzędu</h2>

                        @if (session('cms_contact_success'))
                            <div class="form-status ok" role="status" style="margin-bottom:16px;">
                                {{ session('cms_contact_success') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="form-status err" role="alert" style="margin-bottom:16px;">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('cms.contact.store') }}">
                            @csrf
                            @honeypot
                            <input type="hidden" name="form_key" value="contact">

                            <div class="form-field">
                                <label for="c-name">Imię i nazwisko *</label>
                                <input type="text" id="c-name" name="sender_name" required value="{{ old('sender_name') }}" autocomplete="name" placeholder="Jan Kowalski">
                            </div>
                            <div class="form-field">
                                <label for="c-email">Adres e-mail *</label>
                                <input type="email" id="c-email" name="sender_email" required value="{{ old('sender_email') }}" autocomplete="email" placeholder="jan.kowalski@example.pl">
                            </div>
                            <div class="form-field">
                                <label for="c-topic">Temat sprawy *</label>
                                <input type="text" id="c-topic" name="subject" required value="{{ old('subject') }}" placeholder="Np. Gospodarka odpadami, drogi, dostępność WCAG">
                            </div>
                            <div class="form-field">
                                <label for="c-msg">Treść wiadomości *</label>
                                <textarea id="c-msg" name="message" required placeholder="Opisz krótko swoją sprawę...">{{ old('message') }}</textarea>
                            </div>
                            <label class="checkbox-row">
                                <input type="checkbox" id="c-rodo" name="rodo_accepted" value="1" required>
                                <span>{{ $settings->rodo_clause }} *</span>
                            </label>
                            <button type="submit" class="btn btn-primary">Wyślij wiadomość</button>
                        </form>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:24px;">
                        <div class="panel-box">
                            <h3>Dojazd i dane rejestrowe</h3>
                            <p style="font-size:0.9rem;color:var(--text-muted);margin:0 0 16px;line-height:1.7;">
                                <strong>{{ $settings->organization_name }}</strong><br>
                                {{ $settings->address }}<br>
                                @if ($settings->nip) NIP: {{ $settings->nip }} @endif
                                @if ($settings->regon) • REGON: {{ $settings->regon }} @endif
                                <br>GPS: <code>50.9854° N, 20.6697° E</code>
                            </p>
                            <a href="https://maps.google.com/?q=Urzad+Gminy+Zagnansk+Spacerowa+8" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                                Otwórz w Mapach Google
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                            </a>
                        </div>

                        <div class="panel-box">
                            <h3>Panel Redaktora CMS (Laravel + Filament)</h3>
                            <p style="font-size:0.9rem;color:var(--text-muted);margin:0 0 16px;">
                                Prosty i przejrzysty panel dla pracowników urzędu do dodawania aktualności oraz wydarzeń do kalendarza, z wbudowanym Strażnikiem WCAG 2.1 AA.
                            </p>
                            <a href="{{ url('/'.config('cms.admin_path', 'panel')) }}" class="btn btn-accent">
                                Otwórz Panel CMS →
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Modal dla spraw mieszkańca --}}
            <dialog x-ref="serviceDialog" class="zg-dialog" @click="if ($event.target === $refs.serviceDialog) $refs.serviceDialog.close()">
                <div class="dialog-head">
                    <h3 x-text="modalTitle">Szczegóły</h3>
                    <button type="button" class="dialog-close" @click="$refs.serviceDialog.close()" aria-label="Zamknij okno">✕</button>
                </div>
                <div class="dialog-body cms-prose" x-html="modalHtml"></div>
            </dialog>
        </div>
    @elseif ($page)
        <div style="background:var(--surface);border-bottom:1px solid var(--border);">
            <div class="zg-container" style="padding:40px 0;">
                <h1 style="margin:0;font-family:var(--font-serif);font-size:clamp(2rem,3.5vw,2.75rem);font-weight:500;">{{ $page->title }}</h1>
                @if ($page->excerpt)
                    <p style="margin:12px 0 0;max-width:62ch;color:var(--text-muted);font-size:1.05rem;">{{ $page->excerpt }}</p>
                @endif
            </div>
        </div>

        <x-cms::blocks :blocks="$page->blocks ?? []" />
    @endif
@endsection
