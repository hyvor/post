<?php

namespace App\Service\Content;

use App\Service\Template\TemplateTwig;
use App\Service\Template\TemplateVariables;

class CustomHtmlTwigProcessor
{

    public function __construct(
        private TemplateTwig $twig,
        /**
         * @var array<mixed>
         */
        private array $variables,
    ) {
    }

    public function render(string $content): string
    {
        try {
            $template = $this->twig->createTemplate($content);
            return $template->render($this->variables);
        } catch (\Twig\Error\Error $e) {
            return 'Unable to render twig: ' . $e->getMessage();
        } catch (\Throwable) {
            return $content;
        }
    }
}
