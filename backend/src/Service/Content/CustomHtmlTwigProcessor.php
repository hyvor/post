<?php

namespace App\Service\Content;

use App\Service\Template\TemplateVariables;
use App\Service\Template\MinimalTwigRenderer;

class CustomHtmlTwigProcessor
{

    public function __construct(
        private MinimalTwigRenderer $twig,
        /**
         * @var array<mixed>
         */
        private array $variables,
    ) {
    }

    public function render(string $content): string
    {
        try {
            return $this->twig->render($content, $this->variables);
        } catch (\Twig\Error\Error $e) {
            return 'Unable to render twig: ' . $e->getMessage();
        } catch (\Throwable) {
            return $content;
        }
    }
}
