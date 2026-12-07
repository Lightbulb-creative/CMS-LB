<?php

declare(strict_types=1);

namespace Cms\Core\Http\Csp;

use Spatie\Csp\Directive;
use Spatie\Csp\Keyword;
use Spatie\Csp\Policy;
use Spatie\Csp\Preset;

class CmsCspPreset implements Preset
{
    public function configure(Policy $policy): void
    {
        $embedHosts = array_map(
            static fn (string $host): string => 'https://'.$host,
            (array) config('cms.allowed_embed_hosts', [])
        );

        $policy
            ->add(Directive::BASE, Keyword::SELF)
            ->add(Directive::DEFAULT, Keyword::SELF)
            ->add(Directive::FORM_ACTION, Keyword::SELF)
            ->add(Directive::FRAME_ANCESTORS, Keyword::SELF)
            ->add(Directive::OBJECT, Keyword::NONE)
            ->add(Directive::IMG, [Keyword::SELF, 'data:', 'blob:'])
            ->add(Directive::FONT, [Keyword::SELF, 'data:', 'https://fonts.gstatic.com'])
            ->add(Directive::CONNECT, Keyword::SELF)
            ->add(Directive::STYLE, [Keyword::SELF, Keyword::UNSAFE_INLINE, 'https://fonts.googleapis.com'])
            // Livewire 4 / Alpine.js / Filament 5 wymagają unsafe-eval dla wyrażeń x-data / wire
            ->add(Directive::SCRIPT, [Keyword::SELF, Keyword::UNSAFE_INLINE, Keyword::UNSAFE_EVAL])
            ->add(Directive::FRAME, array_merge([Keyword::SELF], $embedHosts));
    }
}
