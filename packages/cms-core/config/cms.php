<?php

declare(strict_types=1);

return [
    /*
     * Ścieżka panelu administracyjnego (konfigurowalna w .env — ukrywa domyślne /admin).
     */
    'admin_path' => env('CMS_ADMIN_PATH', 'panel'),

    /*
     * Flagi funkcjonalności — włączane / wyłączane per klient.
     */
    'features' => [
        'jst_wcag' => env('CMS_FEATURE_JST_WCAG', true),
        'multilingual' => env('CMS_FEATURE_MULTILINGUAL', false),
        'events' => env('CMS_FEATURE_EVENTS', true),
        'galleries' => env('CMS_FEATURE_GALLERIES', true),
        'alerts' => env('CMS_FEATURE_ALERTS', true),
        'contact_forms' => env('CMS_FEATURE_CONTACT_FORMS', true),
        'redirects' => env('CMS_FEATURE_REDIRECTS', true),
    ],

    /*
     * Obsługiwane języki (gdy features.multilingual = true, panel pokazuje przełącznik języków).
     */
    'default_locale' => env('CMS_DEFAULT_LOCALE', 'pl'),
    'locales' => [
        'pl' => 'Polski',
        'en' => 'English',
    ],

    /*
     * Polityka bezpieczeństwa i autentykacji.
     */
    'security' => [
        'passkeys_enabled' => env('CMS_PASSKEYS_ENABLED', false),
        'require_mfa_for_roles' => ['super_admin', 'client_admin'],
        'login_rate_limit_per_minute' => 5,
        'contact_rate_limit_per_10_minutes' => 3,
        'opcache_reset_token' => env('CMS_OPCACHE_RESET_TOKEN'),
        'rodo_retention_days' => (int) env('CMS_RODO_RETENTION_DAYS', 90),
    ],

    /*
     * Ustawienia „Strażnika WCAG 2.1 AA”.
     */
    'wcag' => [
        'block_publish_on_errors' => env('CMS_WCAG_BLOCK_PUBLISH', true),
        'forbidden_link_phrases' => [
            'kliknij tutaj',
            'kliknij tu',
            'tutaj',
            'więcej',
            'czytaj więcej',
            'link',
            'pobierz',
            'click here',
            'read more',
            'here',
        ],
    ],

    /*
     * Bezpieczne wgrywanie plików (biała lista MIME + limity KB).
     */
    'uploads' => [
        'max_image_kb' => 8192,
        'max_document_kb' => 25600,
        'allowed_image_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
        'allowed_document_mimes' => [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.oasis.opendocument.text',
            'text/csv',
        ],
    ],

    /*
     * Biała lista domen dla bezpiecznych osadzeń (YouTube / Mapy) w bloku safe_embed.
     */
    'allowed_embed_hosts' => [
        'www.youtube-nocookie.com',
        'www.youtube.com',
        'youtu.be',
        'www.openstreetmap.org',
        'www.google.com',
    ],
];
