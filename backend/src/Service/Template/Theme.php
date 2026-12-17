<?php

namespace App\Service\Template;

/**
 * An email theme. A theme defines the variables (colors, fonts, etc.) it needs.
 * The values are chosen by the newsletter owner and stored per newsletter.
 */
final readonly class Theme
{
    /**
     * @param list<ThemeVariable> $variables
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $description,
        public string $file,
        public array $variables = [],
    ) {
    }

    public function getVariable(string $name): ?ThemeVariable
    {
        foreach ($this->variables as $variable) {
            if ($variable->name === $name) {
                return $variable;
            }
        }
        return null;
    }
}
