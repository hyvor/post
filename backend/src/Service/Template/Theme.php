<?php

namespace App\Service\Template;

/**
 * An email theme. $unusedSettings lists the template settings (TemplateVariables names)
 * that the theme ignores by default, so the Console can warn users who try to change them.
 */
final readonly class Theme
{
    /**
     * @param list<string> $unusedSettings
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $description,
        public string $file,
        public array $unusedSettings = [],
    ) {
    }
}
