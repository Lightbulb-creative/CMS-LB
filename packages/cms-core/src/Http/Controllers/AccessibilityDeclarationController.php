<?php

declare(strict_types=1);

namespace Cms\Core\Http\Controllers;

use Cms\Core\Settings\AccessibilityDeclarationSettings;
use Illuminate\Contracts\View\View;

class AccessibilityDeclarationController
{
    public function show(AccessibilityDeclarationSettings $declaration): View
    {
        abort_unless(config('cms.features.jst_wcag', true), 404);

        return view('cms::accessibility-declaration', [
            'declaration' => $declaration,
        ]);
    }
}
