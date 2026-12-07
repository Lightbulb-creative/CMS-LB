<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Cms\Core\Database\Seeders\CmsRolesSeeder;
use Cms\Core\Enums\AlertSeverity;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Enums\RoleName;
use Cms\Core\Models\Alert;
use Cms\Core\Models\Category;
use Cms\Core\Models\Event;
use Cms\Core\Models\Menu;
use Cms\Core\Models\Page;
use Cms\Core\Models\Post;
use Cms\Core\Models\Redirect;
use Cms\Core\Models\Site;
use Cms\Core\Settings\GeneralSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CmsRolesSeeder::class);

        // Dane globalne Urzędu Gminy Zagnańsk
        $settings = app(GeneralSettings::class);
        $settings->site_name = 'Gmina Zagnańsk';
        $settings->tagline = 'Powiat Kielecki • Świętokrzyskie';
        $settings->organization_name = 'Urząd Gminy w Zagnańsku';
        $settings->address = 'ul. Spacerowa 8, 26-050 Zagnańsk';
        $settings->phone = '41 300 13 22';
        $settings->email = 'sekretariat@zagnansk.pl';
        $settings->office_hours = "Pon., Wt., Czw., Pt.: 7:00 – 15:00\nŚroda: 7:00 – 17:00\nKasa urzędu (Pn–Pt): 7:30 – 14:00";
        $settings->nip = '959-16-71-296';
        $settings->regon = '291010866';
        $settings->bip_url = 'https://bip.zagnansk.pl';
        $settings->epuap_url = 'https://epuap.gov.pl';
        $settings->edoreczenia_address = 'AE:PL-93434-56434-UCAHW-29';
        $settings->default_seo_title = 'Gmina Zagnańsk — Oficjalny Portal Samorządowy';
        $settings->default_seo_description = 'Oficjalny portal Gminy Zagnańsk — aktualności, sprawy mieszkańców, kalendarz wydarzeń i dziedzictwo Gór Świętokrzyskich. Zgodność z WCAG 2.1 AA.';
        $settings->footer_text = 'Oficjalny portal samorządowy (WCAG 2.1 AA).';
        $settings->rodo_clause = 'Zapoznałem/am się z klauzulą informacyjną RODO (Administrator: Wójt Gminy Zagnańsk, ul. Spacerowa 8, 26-050 Zagnańsk) i wyrażam zgodę na przetwarzanie danych w celu udzielenia odpowiedzi.';
        $settings->save();

        // Pierwsza strona klienta: Gmina Zagnańsk
        $zagnansk = Site::query()->firstOrCreate(
            ['slug' => 'gmina-zagnansk'],
            [
                'name' => 'Gmina Zagnańsk',
                'domain' => 'zagnansk.pl',
                'description' => 'Oficjalny portal samorządowy Gminy Zagnańsk (JST + WCAG 2.1 AA).',
                'is_active' => true,
            ]
        );

        // Konta demonstracyjne dla wszystkich 4 ról RBAC
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@cms.local'],
            [
                'site_id' => null,
                'name' => 'SuperAdmin (Agencja)',
                'password' => Hash::make('AdminCMS!2026#Secure'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles([RoleName::SuperAdmin->value]);

        $clientAdmin = User::query()->firstOrCreate(
            ['email' => 'admin@zagnansk.local'],
            [
                'site_id' => $zagnansk->id,
                'name' => 'Krzysztof Zieliński (Admin UG Zagnańsk)',
                'password' => Hash::make('Zagnansk!2026#Admin'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $clientAdmin->syncRoles([RoleName::ClientAdmin->value]);

        $editor = User::query()->firstOrCreate(
            ['email' => 'redaktor@cms.local'],
            [
                'site_id' => $zagnansk->id,
                'name' => 'Anna Nowak (Redaktor UG Zagnańsk)',
                'password' => Hash::make('Redaktor!2026#Secure'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $editor->syncRoles([RoleName::Editor->value]);

        $author = User::query()->firstOrCreate(
            ['email' => 'autor@cms.local'],
            [
                'site_id' => $zagnansk->id,
                'name' => 'Jan Kowalski (Autor UG Zagnańsk)',
                'password' => Hash::make('AutorCMS!2026#Secure'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $author->syncRoles([RoleName::Author->value]);

        // Kategorie aktualności z prototypu Gminy Zagnańsk
        $catUrzad = Category::query()->firstOrCreate(['slug' => 'urzad'], ['type' => 'post', 'name' => 'Urząd', 'color' => '#123c2b', 'sort_order' => 1]);
        $catInwestycje = Category::query()->firstOrCreate(['slug' => 'inwestycje'], ['type' => 'post', 'name' => 'Inwestycje', 'color' => '#a85824', 'sort_order' => 2]);
        $catKultura = Category::query()->firstOrCreate(['slug' => 'kultura-i-sport'], ['type' => 'post', 'name' => 'Kultura i sport', 'color' => '#1f5940', 'sort_order' => 3]);
        $catKomunikaty = Category::query()->firstOrCreate(['slug' => 'komunikaty'], ['type' => 'post', 'name' => 'Komunikaty', 'color' => '#9f221b', 'sort_order' => 4]);
        $catEventUrzad = Category::query()->firstOrCreate(['slug' => 'wydarzenia-urzedowe'], ['type' => 'event', 'name' => 'Wydarzenia gminne', 'color' => '#123c2b', 'sort_order' => 1]);

        // Strona główna + podstrona Kontakt
        Page::query()->firstOrCreate(
            ['slug' => 'strona-glowna'],
            [
                'title' => 'Gmina Zagnańsk',
                'excerpt' => 'Oficjalny serwis informacyjny urzędu — sprawy mieszkańców, bieżące inwestycje, kalendarz wydarzeń oraz szlaki Puszczy Świętokrzyskiej.',
                'template' => 'home',
                'status' => ContentStatus::Published,
                'is_homepage' => true,
                'published_at' => now(),
                'author_id' => $admin->id,
                'approved_by' => $admin->id,
                'blocks' => [],
            ]
        );

        Page::query()->firstOrCreate(
            ['slug' => 'kontakt'],
            [
                'title' => 'Urząd Gminy w Zagnańsku — Kontakt',
                'excerpt' => 'ul. Spacerowa 8, 26-050 Zagnańsk • Tel. 41 300 13 22 • sekretariat@zagnansk.pl',
                'template' => 'default',
                'status' => ContentStatus::Published,
                'is_homepage' => false,
                'published_at' => now(),
                'author_id' => $admin->id,
                'approved_by' => $admin->id,
                'blocks' => [
                    [
                        'type' => 'contact_form',
                        'data' => [
                            'heading' => 'Wyślij wiadomość do urzędu',
                            'intro' => 'Formularz chroniony przed spamem (bez uciążliwej CAPTCHA), z pełnym szyfrowaniem i automatyczną retencją RODO.',
                            'form_key' => 'contact',
                        ],
                    ],
                ],
            ]
        );

        // 6 aktualności z prototypu Gminy Zagnańsk
        $postsData = [
            [
                'slug' => 'umowa-na-projekt-kalejdoskop-mozliwosci',
                'title' => 'Umowa na projekt „Kalejdoskop możliwości – wsparcie rodzin i dzieci w gminie Zagnańsk”',
                'excerpt' => 'Wójt Gminy Zagnańsk Wojciech Ślefarski, przy kontrasygnacie Skarbnik Gminy Anny Cęcek, podpisał z Marszałek Województwa Świętokrzyskiego Renatą Janik umowę na realizację projektu unijnego dla rodzin i dzieci.',
                'content' => '<h2>Wsparcie dla rodzin i dzieci w Gminie Zagnańsk</h2><p>Wójt Gminy Zagnańsk Wojciech Ślefarski przy kontrasygnacie Skarbnik Gminy Anny Cęcek podpisał z Marszałek Województwa Świętokrzyskiego Renatą Janik umowę na realizację projektu unijnego „Kalejdoskop możliwości – wsparcie rodzin i dzieci w gminie Zagnańsk”.</p><p>Pozyskane środki pozwolą na rozszerzenie oferty wsparcia, warsztatów i zajęć edukacyjnych dla rodzin z terenu całej gminy.</p>',
                'category' => $catInwestycje,
                'is_pinned' => true,
                'published_at' => now()->subHours(2),
                'theme_image' => 'images/zagnansk/hero-bartek.jpg',
                'featured_alt' => 'Dąb Bartek i krajobraz Gminy Zagnańsk',
            ],
            [
                'slug' => 'zaproszenie-na-sesje-rady-gminy-zagnansk',
                'title' => 'Zaproszenie na Sesję Rady Gminy Zagnańsk — 9 grudnia 2026 r.',
                'excerpt' => 'Obrady Rady Gminy Zagnańsk odbędą się 9 grudnia 2026 r. o godz. 15:30 w sali konferencyjnej Urzędu Gminy w Zagnańsku.',
                'content' => '<h2>Porządek obrad i transmisja</h2><p>Wójt Gminy Zagnańsk oraz Przewodniczący Rady Gminy zapraszają na posiedzenie Rady Gminy Zagnańsk, które odbędzie się 9 grudnia 2026 r. o godzinie 15:30 w sali konferencyjnej Urzędu Gminy przy ul. Spacerowej 8.</p><p>Porządek obrad oraz transmisja online dostępne są w Biuletynie Informacji Publicznej.</p>',
                'category' => $catUrzad,
                'is_pinned' => false,
                'published_at' => now()->subHours(6),
                'theme_image' => null,
                'featured_alt' => '',
            ],
            [
                'slug' => 'czasowe-zamkniecia-przejazdow-kolejowych-zachelmie-lekomin',
                'title' => 'Czasowe zamknięcia przejazdów kolejowo-drogowych w Zachełmiu i Lekominie',
                'excerpt' => 'W związku z modernizacją linii kolejowej nr 8 (Skarżysko-Kamienna – Kielce – Kozłów) występują czasowe zamknięcia przejazdów i zmiany w komunikacji lokalnej.',
                'content' => '<h2>Zmiany w organizacji ruchu</h2><p>Informujemy o czasowych zamknięciach przejazdów kolejowo-drogowych m.in. w Zachełmiu oraz w miejscowości Lekomin w związku z prowadzoną modernizacją linii kolejowej nr 8 (odcinek Skarżysko-Kamienna – Kielce – Kozłów).</p><p>Prosimy kierowców i pasażerów lokalnej komunikacji o uwzględnienie objazdów.</p>',
                'category' => $catKomunikaty,
                'is_pinned' => false,
                'published_at' => now()->subDay(),
                'theme_image' => 'images/zagnansk/zachelmie-szlak.jpg',
                'featured_alt' => 'Okolice Zachełmia w gminie Zagnańsk',
            ],
            [
                'slug' => 'dostosowanie-kodow-pkd-2025',
                'title' => 'Przypomnienie dla przedsiębiorców: dostosowanie kodów PKD 2025',
                'excerpt' => 'Przypominamy przedsiębiorcom z terenu gminy o konieczności dostosowania kodów działalności do nowej klasyfikacji PKD 2025 do końca grudnia.',
                'content' => '<h2>Obowiązek aktualizacji wpisu w CEIDG</h2><p>Urząd Gminy przypomina przedsiębiorcom wpisanym do CEIDG o obowiązku dostosowania kodów działalności gospodarczej do nowej klasyfikacji PKD 2025. Zmiany można dokonać bezpłatnie online lub w Urzędzie Gminy w Zagnańsku.</p>',
                'category' => $catUrzad,
                'is_pinned' => false,
                'published_at' => now()->subDays(2),
                'theme_image' => null,
                'featured_alt' => '',
            ],
            [
                'slug' => 'wyniki-konkursu-plastycznego-swietokrzyski-mis',
                'title' => 'Wyniki konkursu plastycznego „Świętokrzyski Miś”',
                'excerpt' => 'Rozstrzygnięto konkurs plastyczny zorganizowany przez Urząd Gminy w Zagnańsku oraz Szkołę Podstawową nr 1 z okazji Światowego Dnia Pluszowego Misia.',
                'content' => '<h2>Laureaci konkursu</h2><p>Znamy laureatów konkursu plastycznego „Świętokrzyski Miś”, zorganizowanego przez Urząd Gminy w Zagnańsku oraz Szkołę Podstawową nr 1 im. Naucieli Tajnego Nauczania w Zagnańsku. Uczestnicy przygotowali prace inspirowane kulturą, przyrodą i tradycją regionu świętokrzyskiego.</p>',
                'category' => $catKultura,
                'is_pinned' => false,
                'published_at' => now()->subDays(3),
                'theme_image' => 'images/zagnansk/samsonow-huta.jpg',
                'featured_alt' => 'Dziedzictwo kulturowe Gminy Zagnańsk — Ruiny Huty Józef w Samsonowie',
            ],
            [
                'slug' => 'komunikaty-pszok-stop-powodzi',
                'title' => 'Komunikaty: czasowe zamknięcie PSZOK-u oraz informacje „STOP Powodzi”',
                'excerpt' => 'Bieżące komunikaty dla mieszkańców dotyczące funkcjonowania Punktu Selektywnej Zbiórki Odpadów Komunalnych oraz profilaktyki przeciwpowodziowej.',
                'content' => '<h2>Ważne ogłoszenia dla mieszkańców</h2><p>Na portalu gminnym opublikowano bieżące ogłoszenie o czasowym zamknięciu PSZOK-u, materiały informacyjne w ramach kampanii „STOP Powodzi” oraz obwieszczenie Wojewody Świętokrzyskiego. Szczegóły dostępne są w Urzędzie Gminy oraz w BIP.</p>',
                'category' => $catKomunikaty,
                'is_pinned' => false,
                'published_at' => now()->subDays(4),
                'theme_image' => null,
                'featured_alt' => '',
            ],
        ];

        foreach ($postsData as $item) {
            $post = Post::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'site_id' => $zagnansk->id,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'status' => ContentStatus::Published,
                    'is_pinned' => $item['is_pinned'],
                    'published_at' => $item['published_at'],
                    'author_id' => $editor->id,
                    'approved_by' => $editor->id,
                    'seo_meta' => [
                        'theme_image' => $item['theme_image'],
                        'featured_alt' => $item['featured_alt'],
                    ],
                ]
            );
            $post->categories()->syncWithoutDetaching([$item['category']->id]);
        }

        // Kalendarz wydarzeń Gminy Zagnańsk
        Event::query()->firstOrCreate(
            ['slug' => 'sesja-rady-gminy-zagnansk-grudzien-2026'],
            [
                'site_id' => $zagnansk->id,
                'category_id' => $catEventUrzad->id,
                'title' => 'Sesja Rady Gminy Zagnańsk',
                'description' => '<p>Posiedzenie Rady Gminy Zagnańsk w sali konferencyjnej Urzędu Gminy przy ul. Spacerowej 8. Porządek obrad oraz transmisja dostępne w BIP.</p>',
                'starts_at' => '2026-12-09 15:30:00',
                'ends_at' => '2026-12-09 18:00:00',
                'location_name' => 'Sala konferencyjna Urzędu Gminy w Zagnańsku',
                'location_address' => 'ul. Spacerowa 8, 26-050 Zagnańsk',
                'organizer' => 'Rada Gminy Zagnańsk',
                'status' => ContentStatus::Published,
                'author_id' => $editor->id,
                'approved_by' => $editor->id,
            ]
        );

        Event::query()->firstOrCreate(
            ['slug' => 'termin-dostosowania-kodow-pkd-2025'],
            [
                'site_id' => $zagnansk->id,
                'category_id' => $catEventUrzad->id,
                'title' => 'Termin dostosowania kodów PKD 2025 dla przedsiębiorców',
                'description' => '<p>Przypomnienie urzędowe dla przedsiębiorców zarejestrowanych w CEIDG o aktualizacji kodów PKD 2025.</p>',
                'starts_at' => '2026-12-31 00:00:00',
                'is_all_day' => true,
                'location_name' => 'CEIDG / Urząd Gminy w Zagnańsku',
                'organizer' => 'Urząd Gminy w Zagnańsku',
                'status' => ContentStatus::Published,
                'author_id' => $editor->id,
                'approved_by' => $editor->id,
            ]
        );

        // Aktywny pilny komunikat (wyłączany 1 kliknięciem w panelu CMS!)
        Alert::query()->firstOrCreate(
            ['severity' => AlertSeverity::Critical, 'is_active' => true],
            [
                'title' => 'Utrudnienia w ruchu',
                'message' => 'czasowe zamknięcia przejazdów kolejowo-drogowych w Zachełmiu i Lekominie w związku z modernizacją linii kolejowej nr 8.',
                'cta_label' => 'Szczegóły komunikatu',
                'cta_url' => '/aktualnosci/czasowe-zamkniecia-przejazdow-kolejowych-zachelmie-lekomin',
                'is_dismissible' => true,
                'priority' => 100,
            ]
        );

        // Menu główne Gminy Zagnańsk
        $headerMenu = Menu::query()->firstOrCreate(['key' => 'header'], ['name' => 'Nawigacja główna']);
        if ($headerMenu->items()->count() === 0) {
            $headerMenu->items()->createMany([
                ['label' => 'Aktualności', 'type' => 'route', 'url' => 'cms.posts.index', 'sort_order' => 1, 'is_visible' => true],
                ['label' => 'Mieszkaniec', 'type' => 'url', 'url' => '/#dla-mieszkanca', 'sort_order' => 2, 'is_visible' => true],
                ['label' => 'Wydarzenia', 'type' => 'route', 'url' => 'cms.events.index', 'sort_order' => 3, 'is_visible' => true],
                ['label' => 'Dziedzictwo i turystyka', 'type' => 'url', 'url' => '/#turystyka', 'sort_order' => 4, 'is_visible' => true],
                ['label' => 'Urząd i kontakt', 'type' => 'url', 'url' => '/#kontakt', 'sort_order' => 5, 'is_visible' => true],
            ]);
        }

        // Przykładowe przekierowanie migracyjne 301 ze starego systemu SPI/ASP
        Redirect::query()->firstOrCreate(
            ['source_path' => '/stara-strona-kontakt.html'],
            [
                'target_url' => '/kontakt',
                'status_code' => 301,
                'is_active' => true,
                'notes' => 'Przykładowe przekierowanie migracyjne 301 ze starego zagnansk.pl',
            ]
        );
    }
}
