<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cms\Core\Services\WcagAuditorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WcagAuditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_wcag_auditor_flags_missing_alt_and_forbidden_h1(): void
    {
        $auditor = app(WcagAuditorService::class);

        $report = $auditor->audit(
            html: '<h1>Niedozwolony H1</h1><p>Tekst <a href="/test">kliknij tutaj</a></p>',
            blocks: [
                [
                    'type' => 'image_with_text',
                    'data' => [
                        'image' => 'cms/blocks/photo.jpg',
                        'is_decorative' => false,
                        'image_alt' => '',
                    ],
                ],
            ]
        );

        $this->assertFalse($report['passed']);
        $this->assertGreaterThanOrEqual(2, count($report['errors']));
        $this->assertNotEmpty($report['warnings']);
        $this->assertLessThan(60, $report['score']);
    }

    public function test_wcag_auditor_passes_clean_accessible_content(): void
    {
        $auditor = app(WcagAuditorService::class);

        $report = $auditor->audit(
            html: '<h2>Informacja dla mieszkańców</h2><p>Szczegóły dostępne są w sekcji <a href="/aktualnosci">Aktualności Gminy Zagnańsk</a>.</p><h3>Harmonogram</h3><p>Spotkania odbywają się w poniedziałki.</p>',
            blocks: [
                [
                    'type' => 'hero',
                    'data' => [
                        'image' => 'cms/blocks/dab-bartek.jpg',
                        'is_decorative' => false,
                        'image_alt' => 'Dąb Bartek w gminie Zagnańsk latem',
                    ],
                ],
                [
                    'type' => 'safe_embed',
                    'data' => [
                        'title' => 'Film promocyjny Gminy Zagnańsk',
                        'embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
                    ],
                ],
            ]
        );

        $this->assertTrue($report['passed']);
        $this->assertSame(100, $report['score']);
        $this->assertEmpty($report['errors']);
        $this->assertEmpty($report['warnings']);
    }

    public function test_accessibility_declaration_page_contains_required_gov_pl_ids(): void
    {
        $response = $this->get('/deklaracja-dostepnosci');

        $response->assertOk();
        $response->assertSee('id="a11y-deklaracja"', false);
        $response->assertSee('id="a11y-podmiot"', false);
        $response->assertSee('id="a11y-status"', false);
        $response->assertSee('id="a11y-data-publikacja"', false);
        $response->assertSee('id="a11y-kontakt"', false);
    }
}
