# Autorski CMS (`cms/core` + Starter klienta)

Nowoczesny, bezpieczny i dostępny cyfrowo (WCAG 2.1 AA) system CMS oparty na **Laravel 13 + Filament 5 + Tailwind CSS v4 + MySQL 8 + Redis**, zaprojektowany pod hosting **dhosting.pl (Elastyczny Web Hosting — EWH)**.

Rdzeń produktu znajduje się w paczce `packages/cms-core` (`cms/core`), dzięki czemu warstwa klienta (motyw, konfiguracja feature-flag i dedykowane moduły) jest czysto odseparowana od silnika CMS.

---

## Szybkie uruchomienie lokalne (macOS / Linux)

Domyślnie projekt korzysta z lekkiej bazy **SQLite**, więc działa od razu bez instalowania MySQL:

```bash
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

- **Strona główna:** `http://127.0.0.1:8000`
- **Panel administracyjny CMS:** `http://127.0.0.1:8000/panel`
- **Deklaracja dostępności (gov.pl):** `http://127.0.0.1:8000/deklaracja-dostepnosci`

### Konta demonstracyjne (tylko lokalny seeder)

Dane logowania dla 4 lokalnych ról testowych (`SuperAdmin`, `Admin klienta`, `Redaktor`, `Autor`) znajdują się w lokalnym, ignorowanym przez Git pliku `.env`.

---

## Opcjonalny stack Docker 1:1 z dhosting.pl (MySQL 8 + Redis + Mailpit)

```bash
docker compose up -d
```

Następnie w `.env` ustaw `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=cms_local`, `DB_USERNAME=cms`, `DB_PASSWORD=secret`, `CACHE_STORE=redis`, `MAIL_MAILER=smtp`, `MAIL_PORT=1025` (podgląd maili pod `http://127.0.0.1:8025`).

---

## Testy i jakość kodu

```bash
php artisan test
vendor/bin/pint --test
```

---

## Wdrożenie na dhosting.pl (EWH)

1. W **dPanelu** utwórz stronę WWW z **PHP 8.4**, osobną bazę **MySQL 8**, włącz **SSH** oraz **Redis** (*Zaawansowane → Redis*).
2. Przez SSH utwórz strukturę katalogów i plik sekretów:
   ```bash
   mkdir -p /home/<user>/<domena.pl>/{releases,shared}
   chmod 600 /home/<user>/<domena.pl>/shared/.env
   ```
3. Dodaj w **dPanel → Zadania CRON** jeden wpis co minutę:
   ```bash
   * * * * * php84 -c /usr/local/php/php.ini /home/<user>/<domena.pl>/current/artisan schedule:run >> /dev/null 2>&1
   ```
4. Skonfiguruj sekrety środowiska `production` w GitHub Actions (`DHOSTING_HOST`, `DHOSTING_USER`, `DHOSTING_SSH_KEY`, `DHOSTING_APP_ROOT`, `APP_URL`, `CMS_OPCACHE_RESET_TOKEN`) i uruchom workflow `.github/workflows/deploy-production.yml` (atomowy symlink deploy `public_html -> current/public` bez przestoju).

---

## Personalizacja pod klienta (np. Gmina Zagnańsk)

- **Feature flags:** edytuj `config/cms.php` lub zmienne `CMS_FEATURE_*` w `.env` (włączanie/wyłączanie modułu JST/WCAG, wielojęzyczności, wydarzeń, galerii, alertów).
- **Stylistyka i kolory:** edytuj tokeny w `resources/css/app.css`.
- **Nadpisanie widoków Blade:** skopiuj dowolny widok z `packages/cms-core/resources/views/` do `resources/views/vendor/cms/` (Laravel automatycznie użyje wersji klienta bez modyfikacji rdzenia `cms/core`).
