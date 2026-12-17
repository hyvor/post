<?php

namespace App\Api\Console\Input\Template;

use Symfony\Component\Validator\Constraints as Assert;

class AiEditTemplateInput
{
    /**
     * What the user wants to change
     */
    #[Assert\NotBlank]
    #[Assert\Length(max: 2000)]
    public string $message;

    /**
     * The current (possibly unsaved) template
     */
    #[Assert\Length(max: 200000)]
    public string $template;

    public string $theme;

    /**
     * The current (possibly unsaved) values of the theme's variables
     *
     * @var array<string, mixed>
     */
    public array $theme_variables = [];
}
