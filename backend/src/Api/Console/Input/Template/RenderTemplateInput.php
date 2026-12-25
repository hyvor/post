<?php

namespace App\Api\Console\Input\Template;

use App\Api\Console\Input\SendingProfile\SendingProfileDraftInput;
use Symfony\Component\Validator\Constraints as Assert;

class RenderTemplateInput
{
    /**
     * Template to render. Defaults to the newsletter's current template.
     */
    public ?string $template = null;

    /**
     * Render this issue instead of the sample content.
     */
    #[Assert\Positive]
    public ?int $issue_id = null;

    /**
     * Sample content to use when issue_id is not set.
     * "default_style" shows all content elements. "simple" shows two short paragraphs.
     */
    #[Assert\Choice(choices: ['default_style', 'simple'])]
    public string $sample_content = 'default_style';

    /**
     * Render with this sending profile (does not need to be saved) instead of
     * the issue's (or the default) sending profile.
     */
    #[Assert\Valid]
    public ?SendingProfileDraftInput $sending_profile = null;
}
