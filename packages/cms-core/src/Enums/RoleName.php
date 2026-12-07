<?php

declare(strict_types=1);

namespace Cms\Core\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case ClientAdmin = 'client_admin';
    case Editor = 'editor';
    case Author = 'author';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'SuperAdmin (Agencja)',
            self::ClientAdmin => 'Administrator klienta',
            self::Editor => 'Redaktor (publikacja)',
            self::Author => 'Autor (tylko szkice)',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
