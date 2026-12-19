<?php

namespace App\Service\Template\Ai;

final readonly class AiEditResult
{
    /**
     * @param array<string, string|int|float> $themeVariables
     */
    public function __construct(
        public string $message,
        public string $template,
        public array $themeVariables,
    ) {
    }
}
