<?php

namespace App\Api\Console\Input\Template;

use Symfony\Component\Validator\Constraints as Assert;

class RenderTemplateInput
{
    public ?string $template = null;

    /**
     * Unsaved design settings to preview with (same keys as the newsletter's template_* settings
     * and `branding`). Settings that are missing use the newsletter's saved values.
     *
     * @var array<string, string|bool|null>|null
     */
    #[Assert\Type('array')]
    public ?array $config = null;
}
