<?php

namespace App\Api\Console\Input\Template;

use App\Util\OptionalPropertyTrait;

class UpdateTemplateInput
{
    use OptionalPropertyTrait;

    public ?string $template;

    /**
     * Slug of the theme the template is based on
     */
    public string $theme;

    /**
     * Values of the theme's variables, keyed by variable name
     *
     * @var array<string, string|int|float>
     */
    public array $theme_variables;
}
