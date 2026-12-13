<?php

namespace App\Api\Console\Input\Template;

class RenderTemplateInput
{
    public ?string $template = null;

    /**
     * Theme to preview with. Defaults to the newsletter's saved theme.
     */
    public ?string $theme = null;

    /**
     * Unsaved values of the theme's variables. Defaults to the saved values.
     * Invalid values are ignored.
     *
     * @var array<string, mixed>|null
     */
    public ?array $theme_variables = null;
}
