<?php

declare(strict_types=1);

namespace Cms\Core\Services;

use DOMDocument;
use DOMElement;

class WcagAuditorService
{
    /**
     * Audytuje treść HTML oraz strukturę bloków pod kątem zasad WCAG 2.1 AA.
     *
     * @param  array<int, array<string, mixed>>|null  $blocks
     * @return array{
     *     passed: bool,
     *     score: int,
     *     errors: list<string>,
     *     warnings: list<string>,
     *     checked_at: string
     * }
     */
    public function audit(?string $html = null, ?array $blocks = null): array
    {
        $errors = [];
        $warnings = [];

        $combinedHtml = (string) ($html ?? '');

        if (is_array($blocks)) {
            foreach ($blocks as $index => $block) {
                $nr = $index + 1;
                $type = $block['type'] ?? 'unknown';
                $data = is_array($block['data'] ?? null) ? $block['data'] : [];

                // 1. Kontrola atrybutu ALT dla bloków ze zdjęciem
                if (in_array($type, ['hero', 'image_with_text', 'image'], true)) {
                    $hasImage = filled($data['image'] ?? null);
                    $isDecorative = (bool) ($data['is_decorative'] ?? false);
                    $alt = trim((string) ($data['image_alt'] ?? ''));

                    if ($hasImage && ! $isDecorative && $alt === '') {
                        $errors[] = "Sekcja #{$nr} ({$type}): brak opisu alternatywnego (ALT) dla zdjęcia. Uzupełnij opis lub oznacz obraz jako wyłącznie dekoracyjny.";
                    }
                }

                // 2. Kontrola bezpieczeństwa i tytułu dla osadzeń (iframe)
                if ($type === 'safe_embed') {
                    $url = trim((string) ($data['embed_url'] ?? ''));
                    $title = trim((string) ($data['title'] ?? ''));
                    if ($title === '') {
                        $errors[] = "Sekcja #{$nr} (Osadzenie): brak opisowego atrybutu title (wymagane przez WCAG 2.1 dla iframe).";
                    }
                    if ($url !== '' && ! $this->isAllowedEmbedHost($url)) {
                        $errors[] = "Sekcja #{$nr} (Osadzenie): domena adresu URL nie znajduje się na białej liście dozwolonych źródeł.";
                    }
                }

                // 3. Zbieranie treści HTML z bloków do wspólnej analizy DOM
                foreach (['body', 'content', 'text', 'description'] as $field) {
                    if (isset($data[$field]) && is_string($data[$field])) {
                        $combinedHtml .= "\n".$data[$field];
                    }
                }

                if (isset($data['items']) && is_array($data['items'])) {
                    foreach ($data['items'] as $item) {
                        if (is_array($item)) {
                            foreach (['answer', 'body', 'text', 'description'] as $field) {
                                if (isset($item[$field]) && is_string($item[$field])) {
                                    $combinedHtml .= "\n".$item[$field];
                                }
                            }
                        }
                    }
                }
            }
        }

        if (trim($combinedHtml) !== '') {
            $this->auditHtmlDom($combinedHtml, $errors, $warnings);
        }

        $errors = array_values(array_unique($errors));
        $warnings = array_values(array_unique($warnings));

        $penalty = (count($errors) * 25) + (count($warnings) * 8);
        $score = max(0, 100 - $penalty);

        return [
            'passed' => count($errors) === 0,
            'score' => $score,
            'errors' => $errors,
            'warnings' => $warnings,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    public function isAllowedEmbedHost(string $url): bool
    {
        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        $scheme = mb_strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        /** @var array<int, string> $allowed */
        $allowed = config('cms.allowed_embed_hosts', []);

        return in_array($host, $allowed, true);
    }

    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    private function auditHtmlDom(string $html, array &$errors, array &$warnings): void
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        // 1. Zakaz <h1> w treści (jedyny <h1> to tytuł strony w motywie)
        if ($dom->getElementsByTagName('h1')->length > 0) {
            $errors[] = 'Treść zawiera nagłówek H1. Poziom H1 jest zarezerwowany wyłącznie dla głównego tytułu strony — użyj H2–H4.';
        }

        // 2. Hierarchia nagłówków i puste nagłówki
        $headings = [];
        foreach (['h2', 'h3', 'h4', 'h5', 'h6'] as $tag) {
            foreach ($dom->getElementsByTagName($tag) as $node) {
                if (trim($node->textContent) === '') {
                    $errors[] = 'Wykryto pusty nagłówek <'.strtoupper($tag).'>. Usuń pusty nagłówek lub uzupełnij jego treść.';
                }
            }
        }

        $xpath = new \DOMXPath($dom);
        $headingNodes = $xpath->query('//h2|//h3|//h4|//h5|//h6');
        $lastLevel = 1; // Tytuł strony ma poziom H1
        if ($headingNodes !== false) {
            foreach ($headingNodes as $node) {
                $level = (int) substr($node->nodeName, 1);
                if ($level > $lastLevel + 1) {
                    $warnings[] = "Przeskok hierarchii nagłówków: po H{$lastLevel} pojawia się od razu H{$level} (\"".mb_substr(trim($node->textContent), 0, 40).'" ). Zachowaj kolejność H2 → H3 → H4.';
                }
                $lastLevel = $level;
                $headings[] = $level;
            }
        }

        // 3. Obrazy w treści HTML bez atrybutu ALT
        foreach ($dom->getElementsByTagName('img') as $img) {
            /** @var DOMElement $img */
            if (! $img->hasAttribute('alt') || (trim($img->getAttribute('alt')) === '' && $img->getAttribute('aria-hidden') !== 'true')) {
                $errors[] = 'Obraz w treści HTML nie posiada tekstu alternatywnego (atrybut alt).';
            }
        }

        // 4. Opisowość linków (antywzorce WCAG)
        /** @var array<int, string> $forbiddenPhrases */
        $forbiddenPhrases = config('cms.wcag.forbidden_link_phrases', []);
        foreach ($dom->getElementsByTagName('a') as $link) {
            /** @var DOMElement $link */
            $text = trim(preg_replace('/\s+/', ' ', $link->textContent) ?? '');
            $ariaLabel = trim($link->getAttribute('aria-label'));

            if ($text === '' && $ariaLabel === '') {
                $errors[] = 'Wykryto pusty link bez tekstu i bez etykiety aria-label.';

                continue;
            }

            $normalized = mb_strtolower($text);
            if ($ariaLabel === '' && in_array($normalized, $forbiddenPhrases, true)) {
                $warnings[] = "Niejednoznaczna treść linku: \"{$text}\". Zastąp opisowym tekstem mówiącym dokąd prowadzi odnośnik.";
            }

            if ($ariaLabel === '' && (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://'))) {
                $warnings[] = 'Link wyświetla surowy adres URL zamiast czytelnej nazwy dla czytników ekranu.';
            }
        }

        // 5. Zbyt długie akapity (wskazówka czytelności)
        foreach ($dom->getElementsByTagName('p') as $p) {
            if (mb_strlen(trim($p->textContent)) > 700) {
                $warnings[] = 'Wykryto bardzo długi akapit (> 700 znaków). Podziel tekst na krótsze akapity ze śródtytułami dla lepszej czytelności.';
                break;
            }
        }
    }
}
