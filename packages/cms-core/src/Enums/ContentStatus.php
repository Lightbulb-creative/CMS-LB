<?php

declare(strict_types=1);

namespace Cms\Core\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Szkic',
            self::InReview => 'Do akceptacji',
            self::Published => 'Opublikowano',
            self::Archived => 'Archiwum',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::InReview => 'warning',
            self::Published => 'success',
            self::Archived => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])
            ->all();
    }

    /**
     * Opcje dozwolone dla roli Author (tylko szkic / zgłoszenie do akceptacji).
     *
     * @return array<string, string>
     */
    public static function authorOptions(): array
    {
        return [
            self::Draft->value => self::Draft->label(),
            self::InReview->value => self::InReview->label(),
        ];
    }
}
