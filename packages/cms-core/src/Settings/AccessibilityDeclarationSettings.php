<?php

declare(strict_types=1);

namespace Cms\Core\Settings;

use Spatie\LaravelSettings\Settings;

class AccessibilityDeclarationSettings extends Settings
{
    public string $entity_name;

    public string $website_url;

    public string $published_date;

    public string $last_updated_date;

    /** 'compliant' | 'partially_compliant' | 'non_compliant' */
    public string $compliance_status;

    public ?string $non_compliant_content;

    public string $preparation_date;

    public string $last_review_date;

    /** 'self_assessment' | 'external_audit' */
    public string $preparation_method;

    public ?string $coordinator_name;

    public ?string $coordinator_email;

    public ?string $coordinator_phone;

    public ?string $architectural_accessibility;

    public ?string $communication_accessibility;

    public ?string $mobile_apps_info;

    public static function group(): string
    {
        return 'cms_accessibility_declaration';
    }
}
