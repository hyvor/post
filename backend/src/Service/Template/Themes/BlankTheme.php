<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;

/**
 * An empty starting point for writing a template from scratch. No styles, no variables.
 */
final readonly class BlankTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'blank',
            'Blank',
            'An empty template with no styles and no settings. Start here to write your own.',
            'themes/blank.html.twig',
            [],
        );
    }
}
