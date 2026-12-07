<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('cms_general.site_name', 'Portal Informacyjny');
        $this->migrator->add('cms_general.tagline', 'Nowoczesny i dostępny serwis internetowy');
        $this->migrator->add('cms_general.organization_name', 'Urząd Gminy (Wersja demonstracyjna)');
        $this->migrator->add('cms_general.address', 'ul. Przykładowa 1, 26-050 Zagnańsk');
        $this->migrator->add('cms_general.phone', '+48 41 000 00 00');
        $this->migrator->add('cms_general.email', 'kontakt@example.pl');
        $this->migrator->add('cms_general.office_hours', "Poniedziałek: 7:30 – 15:30\nWtorek – Piątek: 7:30 – 15:30");
        $this->migrator->add('cms_general.nip', null);
        $this->migrator->add('cms_general.regon', null);
        $this->migrator->add('cms_general.bip_url', null);
        $this->migrator->add('cms_general.epuap_url', null);
        $this->migrator->add('cms_general.edoreczenia_address', null);
        $this->migrator->add('cms_general.social_links', []);
        $this->migrator->add('cms_general.footer_text', 'Wszelkie prawa zastrzeżone.');
        $this->migrator->add('cms_general.default_seo_title', 'Portal Informacyjny');
        $this->migrator->add('cms_general.default_seo_description', 'Oficjalny serwis internetowy zgodny ze standardem WCAG 2.1 AA.');
        $this->migrator->add('cms_general.rodo_clause', 'Administratorem danych osobowych podanych w formularzu kontaktowym jest właściciel serwisu. Dane przetwarzane są wyłącznie w celu udzielenia odpowiedzi na przesłane zapytanie.');
    }
};
