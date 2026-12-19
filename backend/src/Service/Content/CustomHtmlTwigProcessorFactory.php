<?php

namespace App\Service\Content;

use App\Service\Template\TemplateVariables;
use App\Service\Template\MinimalTwigRenderer;

class CustomHtmlTwigProcessorFactory
{

    public function __construct(private MinimalTwigRenderer $twig)
    {
    }

    public function create(?TemplateVariables $variables): CustomHtmlTwigProcessor
    {
        return new CustomHtmlTwigProcessor(
            $this->twig,
            $variables ? (array)$variables : []
        );
    }

}