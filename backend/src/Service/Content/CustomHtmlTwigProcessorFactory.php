<?php

namespace App\Service\Content;

use App\Service\Template\TemplateTwig;
use App\Service\Template\TemplateVariables;

class CustomHtmlTwigProcessorFactory
{

    public function __construct(private TemplateTwig $twig)
    {
    }

    public function create(?TemplateVariables $variables): CustomHtmlTwigProcessor
    {
        return new CustomHtmlTwigProcessor(
            $this->twig,
            $variables ? $variables->toTwigContext() : []
        );
    }

}