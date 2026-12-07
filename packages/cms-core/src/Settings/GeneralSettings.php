<?php

declare(strict_types=1);

namespace Cms\Core\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name;

    public ?string $tagline;

    public string $organization_name;

    public ?string $address;

    public ?string $phone;

    public ?string $email;

    public ?string $office_hours;

    public ?string $nip;

    public ?string $regon;

    public ?string $bip_url;

    public ?string $epuap_url;

    public ?string $edoreczenia_address;

    public array $social_links;

    public ?string $footer_text;

    public ?string $default_seo_title;

    public ?string $default_seo_description;

    public ?string $rodo_clause;

    public static function group(): string
    {
        return 'cms_general';
    }
}
