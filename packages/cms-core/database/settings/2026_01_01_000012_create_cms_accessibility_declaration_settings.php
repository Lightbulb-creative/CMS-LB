<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('cms_accessibility_declaration.entity_name', 'Urząd Gminy Zagnańsk');
        $this->migrator->add('cms_accessibility_declaration.website_url', 'https://zagnansk.pl');
        $this->migrator->add('cms_accessibility_declaration.published_date', now()->toDateString());
        $this->migrator->add('cms_accessibility_declaration.last_updated_date', now()->toDateString());
        $this->migrator->add('cms_accessibility_declaration.compliance_status', 'partially_compliant');
        $this->migrator->add('cms_accessibility_declaration.non_compliant_content', 'Część archiwalnych dokumentów PDF opublikowanych przed wdrożeniem nowego serwisu może nie zawierać pełnej warstwy tekstowej.');
        $this->migrator->add('cms_accessibility_declaration.preparation_date', now()->toDateString());
        $this->migrator->add('cms_accessibility_declaration.last_review_date', now()->toDateString());
        $this->migrator->add('cms_accessibility_declaration.preparation_method', 'self_assessment');
        $this->migrator->add('cms_accessibility_declaration.coordinator_name', 'Koordynator ds. dostępności');
        $this->migrator->add('cms_accessibility_declaration.coordinator_email', 'dostepnosc@example.pl');
        $this->migrator->add('cms_accessibility_declaration.coordinator_phone', '+48 41 000 00 00');
        $this->migrator->add('cms_accessibility_declaration.architectural_accessibility', 'Budynek wyposażony w podjazd dla osób z niepełnosprawnością ruchową, windę oraz toaletę dostosowaną do potrzeb osób poruszających się na wózkach.');
        $this->migrator->add('cms_accessibility_declaration.communication_accessibility', 'W budynku dostępna jest pętla indukcyjna w punkcie obsługi klienta oraz możliwość skorzystania z tłumacza języka migowego (PJM) po wcześniejszym zgłoszeniu.');
        $this->migrator->add('cms_accessibility_declaration.mobile_apps_info', 'Podmiot nie udostępnia aplikacji mobilnych.');
    }
};
