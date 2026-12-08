# Autorski CMS (`cms/core` + Starter klienta)

Lekki, bezpieczny i dostępny cyfrowo (**WCAG 2.1 AA**) system CMS budowany jako własna baza produktowa do wdrażania stron internetowych dla firm oraz instytucji publicznych / samorządów (JST).

Pierwszym wdrożeniem referencyjnym osadzonym na tym silniku jest nowy portal dla **Gminy Zagnańsk**.

> **Status projektu:** aktywny rozwój lokalny (etap MVP + moduł JST/WCAG + panel wielostronowy dla SuperAdmina). Docelowy deployment produkcyjny nastąpi po zamknięciu prac rozwojowych.

---

## Stack technologiczny

| Warstwa | Technologia |
| :--- | :--- |
| **Backend** | PHP 8.3+ (docelowo 8.4), **Laravel 13** |
| **Panel CMS** | **Filament 5** (Livewire 4) |
| **Frontend** | **Blade + Tailwind CSS v4 + Alpine.js** (budowane przez Vite) |
| **Baza danych** | SQLite (szybki dev lokalny) / **MySQL 8** + **Redis** (Docker / produkcja) |
| **Bezpieczeństwo i jakość** | Spatie Permission (RBAC), HTMLPurifier, Spatie CSP, Honeypot, Laravel Pint, PHPUnit |

---

## Wymagania lokalne

- **PHP >= 8.3** (z rozszerzeniami: `pdo_sqlite`, `pdo_mysql`, `mbstring`, `openssl`, `gd`, `exif`, `intl`, `bcmath`, `zip`)
- **Composer 2.x**
- **Node.js 22+** i **npm**
- *(Opcjonalnie)* **Docker** — jeśli chcesz pracować lokalnie na MySQL 8 + Redis + Mailpit

---

## Szybki start (uruchomienie w 2 minuty)

```bash
# 1. Klonowanie repozytorium
git clone git@github.com:Lightbulb-creative/CMS-LB.git
cd CMS-LB

# 2. Instalacja zależności PHP (w tym lokalnej paczki packages/cms-core)
composer install

# 3. Konfiguracja środowiska i bazy SQLite
cp .env.example .env
php artisan key:generate
touch database/database.sqlite

# 4. Migracje i dane startowe (role, strona Gmina Zagnańsk, aktualności, wydarzenia)
php artisan migrate --seed

# 5. Zbudowanie stylów i skryptów frontu
npm install
npm run build

# 6. Uruchomienie serwera lokalnego
php artisan serve --host=127.0.0.1 --port=8000
```

Po uruchomieniu masz dostęp do:
- **Strona główna (motyw Gmina Zagnańsk):** `http://127.0.0.1:8000`
- **Panel administracyjny CMS:** `http://127.0.0.1:8000/panel`
- **Deklaracja dostępności (WCAG / gov.pl):** `http://127.0.0.1:8000/deklaracja-dostepnosci`

> **Wskazówka (macOS):** uruchamiaj serwer na `127.0.0.1:8000` zgodnie z `APP_URL=http://127.0.0.1:8000` w `.env.example`. Podczas pracy nad CSS/JS/Blade możesz w drugim terminalu odpalić `npm run dev` (Vite HMR).

### Lokalne konta testowe

Seeder [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) tworzy 4 lokalne konta demonstracyjne (po jednym dla każdej roli):

- `admin@cms.local` — **SuperAdmin (Agencja)**
- `admin@zagnansk.local` — **Admin klienta (UG Zagnańsk)**
- `redaktor@cms.local` — **Redaktor (UG Zagnańsk)**
- `autor@cms.local` — **Autor (UG Zagnańsk)**

Hasła testowe do środowiska lokalnego znajdziesz w `database/seeders/DatabaseSeeder.php` *(nigdy nie używaj ich poza środowiskiem lokalnym)*.

---

## Opcjonalny stack Docker (MySQL 8 + Redis + Mailpit)

Jeśli chcesz testować aplikację w środowisku zbliżonym 1:1 do produkcyjnego:

```bash
docker compose up -d
```

Następnie zmień w `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cms_local
DB_USERNAME=cms
DB_PASSWORD=secret
CACHE_STORE=redis
MAIL_MAILER=smtp
MAIL_PORT=1025
```
Podgląd wysłanych lokalnie e-maili (Mailpit): `http://127.0.0.1:8025`.

---

## Architektura projektu (Core vs Theme)

Projekt rozdziela **wspólny rdzeń CMS** od **warstwy motywu i konfiguracji klienta**, dzięki czemu kolejne wdrożenia nie wymagają duplikowania logiki silnika:

```text
├── packages/cms-core/                 # RDZEŃ CMS (paczka Composer: cms/core)
│   ├── config/cms.php                 # Feature flagi i polityki bezpieczeństwa/WCAG
│   ├── database/
│   │   ├── migrations/                # Migracje rdzenia (sites, posts, events, alerts, pages...)
│   │   ├── settings/                  # Migracje ustawień (GeneralSettings, Deklaracja WCAG)
│   │   └── seeders/                   # CmsRolesSeeder (4 role RBAC)
│   ├── routes/web.php                 # Routing frontu + podglądy szkiców + robots.txt
│   ├── resources/views/               # Domyślne widoki Blade (nadpisywalne w motywie)
│   └── src/
│       ├── Blocks/                    # Kontrolowany edytor sekcji (Builder — 12 bloków)
│       ├── Enums/                     # RoleName, ContentStatus, AlertSeverity
│       ├── Filament/                  # Zasoby, RelationManagery, strony ustawień, widgety
│       ├── Http/                      # Kontrolery, CSP Preset, SecurityHeaders, Redirects 301
│       ├── Models/                    # Site, Post, Event, Page, Category, Alert, Menu, Gallery...
│       ├── Policies/                  # Izolacja stron i uprawnień (SitePolicy, UserPolicy, ContentPolicy)
│       └── Services/                  # WcagAuditorService (Strażnik WCAG), HtmlSanitizer, SitemapService
│
├── app/
│   ├── Models/User.php                # Użytkownik (site_id, RBAC, przygotowany pod MFA i Passkeys)
│   └── Providers/Filament/
│       └── AdminPanelProvider.php     # Konfiguracja aktywnych zasobów i dynamicznego nagłówka panelu
│
├── resources/                         # WARSTWA MOTYWU KLIENTA (obecnie: Gmina Zagnańsk)
│   ├── css/
│   │   ├── app.css                    # Tailwind CSS v4 + import motywu
│   │   └── theme-zagnansk.css         # Paleta, typografia i tryby wysokiego kontrastu WCAG
│   ├── js/
│   │   ├── app.js                     # Alpine.js
│   │   └── wcag-toolbar.js            # Pasek dostępności (rozmiar czcionki, kontrast, podkreślenia)
│   └── views/vendor/cms/              # Nadpisania widoków rdzenia dla konkretnego klienta
│
├── public/images/zagnansk/            # Grafiki motywu Gmina Zagnańsk
├── deploy/ & .github/workflows/       # CI (Pint + PHPUnit) oraz szkielet deploymentu SSH
└── tests/Feature/                     # Testy bezpieczeństwa, RBAC, WCAG i panelu Filament
```

> **Zasada nadpisywania widoków:** Laravel najpierw szuka widoków w `resources/views/vendor/cms/`, a dopiero potem w `packages/cms-core/resources/views/`. Dzięki temu wygląd klienta zmieniasz bez modyfikacji rdzenia `cms/core`.

---

## Role i widoki w panelu (`/panel`)

Panel jest celowo maksymalnie prosty dla nietechnicznych redaktorów i dynamicznie dostosowuje menu oraz nagłówek do zalogowanej roli:

| Rola | Nagłówek panelu | Menu boczne | Zakres uprawnień |
| :--- | :--- | :--- | :--- |
| **SuperAdmin** *(Agencja)* | `Panel Admina` *(po wejściu w stronę: nazwa tej strony, np. `Gmina Zagnańsk`)* | Pulpit, **Strony (Klienci)**, **Użytkownicy** | Lista wszystkich stron klientów, podgląd strony z zakładkami *Użytkownicy / Aktualności / Wydarzenia* oraz ukryte *Ustawienia techniczne* strony. |
| **Admin klienta** | Nazwa przypisanej strony (np. `Gmina Zagnańsk`) | Pulpit, Aktualności, Wydarzenia, **Użytkownicy** | Pełne zarządzanie treściami swojej strony oraz dodawanie/edycja **Redaktorów** i **Autorów** w ramach swojej strony (brak dostępu do innych stron i SuperAdmina). |
| **Redaktor** | Nazwa przypisanej strony | Pulpit, Aktualności, Wydarzenia | Tworzenie, edycja, podgląd i publikacja treści swojej strony (w tym akceptacja szkiców Autorów). |
| **Autor** | Nazwa przypisanej strony | Pulpit, Aktualności, Wydarzenia | Tworzenie i edycja **wyłącznie własnych szkiców** (`Szkic` / `Do akceptacji`), bez możliwości publikacji. |

---

## Co jest już zaimplementowane

- **Uproszczony panel CMS dla redaktorów:** Aktualności (z kategoriami tworzonymi inline, zdjęciami WebP i załącznikami PDF/DOCX), Kalendarz wydarzeń (z eksportem `.ics`), działający **Podgląd** zarówno opublikowanych wpisów, jak i szkiców.
- **Panel wielostronowy (`cms_sites`):** czysta lista stron dla SuperAdmina z licznikami ról (Admini / Redaktorzy / Autorzy) i widokiem `ViewSite` bez zbędnego formularza edycji na wierzchu.
- **Moduł JST & WCAG 2.1 AA:**
  - **Strażnik WCAG (`WcagAuditorService`):** walidacja opisu `alt`, zakaz `<h1>` w treści, wykrywanie przeskoków nagłówków i niejednoznacznych linków.
  - **Pasek dostępności** na froncie (`A / A+ / A++`, wysoki kontrast czarno-żółty i żółto-czarny, podkreślanie linków, skip-link, brak FOUC).
  - **Deklaracja dostępności** (`/deklaracja-dostepnosci`) ze standaryzowanymi znacznikami HTML gov.pl (`#a11y-deklaracja`, `#a11y-podmiot`, `#a11y-status` itd.).
- **Bezpieczeństwo:** polityki RBAC + izolacja per `site_id`, serwerowa sanityzacja HTML (`HtmlSanitizer` / HTMLPurifier), nagłówki bezpieczeństwa HTTP + CSP, formularz kontaktowy z honeypotem, rate-limitingiem i szyfrowaniem danych RODO w bazie.
- **Gotowe w rdzeniu `packages/cms-core` (wyłączone w uproszczonym panelu, gotowe do aktywacji per klient):** Strony statyczne z kontrolowanym Builderem 12 bloków, Pasek pilnych alertów, Edytor menu, Galerie, Menedżer przekierowań 301, Audit Log, Globalne ustawienia, logowanie Passkeys / 2FA TOTP, szyfrowane backupy S3.

---

## Praca zespołowa, testy i konwencje

Przed każdym commitem / Pull Requestem uruchom:

```bash
# Formatowanie kodu (Laravel Pint — wymagane przez CI)
vendor/bin/pint

# Pełna pula testów automatycznych (bezpieczeństwo, RBAC, WCAG, panel Filament, podgląd)
php artisan test
```

### Kilka ważnych zasad w tym repozytorium
1. **Gałęzie:** pracuj na osobnych branchach (`feature/krotka-nazwa`, `fix/krotka-nazwa`) i łącz zmiany do `main` przez Pull Request (GitHub Actions automatycznie odpali Pint + testy + build Vite).
2. **Sekrety i baza lokalna:** pliki `.env` oraz `database/*.sqlite` są w `.gitignore` — nigdy ich nie commituj. Nowe zmienne środowiskowe dopisuj jako puste/przykładowe klucze do `.env.example`.
3. **Cache w Laravel 13:** Laravel 13 domyślnie blokuje deserializację obiektów w cache (`serializable_classes => false`). Jeśli dodajesz `Cache::remember(...)`, zapisuj **wyłącznie proste tablice / typy skalarne**, nigdy surowe modele ani kolekcje Eloquent.
4. **Czysta granica Core vs Theme:** funkcje ogólne (wspólne dla każdego klienta) rozwijaj w `packages/cms-core/`, a zmiany wizualne lub specyficzne dla jednego wdrożenia w `resources/` i `app/`.

---

## Kolejne planowane kroki (Roadmapa)

- [ ] Dopracowanie pełnych podstron i modułów pod Gminę Zagnańsk (m.in. zarządzanie pilnymi komunikatami i galerią wg potrzeb urzędu).
- [ ] Testy użyteczności panelu na realnych scenariuszach redaktora oraz audyt dostępności WCAG (Lighthouse / axe-core).
- [ ] Wydzielenie `packages/cms-core` do prywatnej paczki Composer po ustabilizowaniu wersji `v1.0`.
- [ ] Konfiguracja środowiska produkcyjnego i automatycznego wdrożenia (dhosting.pl EWH lub VPS w UE).
