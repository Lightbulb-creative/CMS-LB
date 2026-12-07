<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Concerns;

use Cms\Core\Enums\ContentStatus;
use Cms\Core\Services\HtmlSanitizer;
use Cms\Core\Services\WcagAuditorService;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

trait EnforcesContentSecurityAndWcag
{
    /**
     * Sanityzuje pola HTML, wymusza uprawnienia publikacji dla Authora oraz uruchamia Strażnika WCAG.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function processContentPayload(array $data, ?string $htmlField = null): array
    {
        $sanitizer = app(HtmlSanitizer::class);

        if ($htmlField && isset($data[$htmlField]) && is_string($data[$htmlField])) {
            $data[$htmlField] = $sanitizer->clean($data[$htmlField]);
        }

        if (isset($data['blocks']) && is_array($data['blocks'])) {
            $data['blocks'] = $sanitizer->cleanBlocks($data['blocks']);
        }

        // Twarda blokada po stronie serwera: Author nie może nigdy ustawić statusu Published
        $user = auth()->user();
        $requestedStatus = $data['status'] ?? ContentStatus::Draft->value;
        if ($requestedStatus instanceof ContentStatus) {
            $requestedStatus = $requestedStatus->value;
        }

        if ($user && ! $user->canPublishContent() && $requestedStatus === ContentStatus::Published->value) {
            $data['status'] = ContentStatus::InReview->value;
            $requestedStatus = ContentStatus::InReview->value;
        }

        if ($user && $user->canPublishContent() && $requestedStatus === ContentStatus::Published->value) {
            $data['approved_by'] = $user->id;
            if (blank($data['published_at'] ?? null)) {
                $data['published_at'] = now();
            }
        }

        // Strażnik WCAG 2.1 AA
        if (config('cms.features.jst_wcag', true)) {
            $html = $htmlField && isset($data[$htmlField]) && is_string($data[$htmlField]) ? $data[$htmlField] : null;
            $blocks = isset($data['blocks']) && is_array($data['blocks']) ? $data['blocks'] : null;

            $report = app(WcagAuditorService::class)->audit($html, $blocks);
            $data['wcag_report'] = $report;

            $shouldBlock = (bool) config('cms.wcag.block_publish_on_errors', true);
            if ($shouldBlock && $requestedStatus === ContentStatus::Published->value && ! $report['passed']) {
                Notification::make()
                    ->danger()
                    ->title('Strażnik WCAG zablokował publikację')
                    ->body(implode("\n", $report['errors']))
                    ->persistent()
                    ->send();

                throw new Halt;
            }

            if (! empty($report['warnings'])) {
                Notification::make()
                    ->warning()
                    ->title('Uwagi Strażnika WCAG (wynik: '.$report['score'].'/100)')
                    ->body(implode("\n", array_slice($report['warnings'], 0, 3)))
                    ->send();
            }
        }

        return $data;
    }
}
