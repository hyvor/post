<?php

namespace App\Service\Template;

use App\Service\Newsletter\NewsletterDefaults as D;

/**
 * An email theme. Each theme (see Themes/) defines its own template file and the variables
 * it needs: there is no shared set of variables. The values are chosen by the newsletter owner
 * in the Console, stored per newsletter, and passed to the theme's Twig template by name.
 */
abstract readonly class Theme
{
    /**
     * @param list<ThemeVariable> $variables
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $description,
        /** path relative to templates/newsletter */
        public string $file,
        public array $variables,
    ) {
        $reserved = array_keys(get_class_vars(TemplateVariables::class));
        $seen = [];
        foreach ($variables as $variable) {
            if (in_array($variable->name, $reserved, true)) {
                throw new \LogicException("Theme $slug: variable $variable->name is a reserved template variable");
            }
            if (isset($seen[$variable->name])) {
                throw new \LogicException("Theme $slug: variable $variable->name is defined twice");
            }
            $seen[$variable->name] = true;
        }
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

    /**
     * Extra Twig variables computed from the resolved values (for example, a CSS shorthand).
     *
     * @param array<string, string> $values resolved values of this theme's variables
     * @return array<string, string>
     */
    public function computed(array $values): array
    {
        return [];
    }

    /**
     * Colors and fonts the public archive uses to match the newsletter's emails.
     * Themes override this to map their own variables.
     *
     * @param array<string, string> $values resolved values (including computed ones)
     * @return array{
     *     accent: string, accent_text: string,
     *     background: string, background_text: string,
     *     box: string, box_text: string,
     *     box_radius: string, box_shadow: string, box_border: string,
     *     font_family: string, font_size: string, font_weight: string,
     *     font_weight_heading: string, font_line_height: string,
     * }
     */
    public function palette(array $values): array
    {
        return [
            'accent' => D::TEMPLATE_COLOR_ACCENT,
            'accent_text' => D::TEMPLATE_COLOR_ACCENT_TEXT,
            'background' => D::TEMPLATE_COLOR_BACKGROUND,
            'background_text' => D::TEMPLATE_COLOR_BACKGROUND_TEXT,
            'box' => D::TEMPLATE_COLOR_BOX,
            'box_text' => D::TEMPLATE_COLOR_BOX_TEXT,
            'box_radius' => D::TEMPLATE_BOX_RADIUS,
            'box_shadow' => D::TEMPLATE_BOX_SHADOW,
            'box_border' => D::TEMPLATE_BOX_BORDER,
            'font_family' => D::TEMPLATE_FONT_FAMILY,
            'font_size' => D::TEMPLATE_FONT_SIZE,
            'font_weight' => D::TEMPLATE_FONT_WEIGHT,
            'font_weight_heading' => D::TEMPLATE_FONT_WEIGHT_HEADING,
            'font_line_height' => D::TEMPLATE_FONT_LINE_HEIGHT,
        ];
    }
}
