<?php

namespace App\Service\Template;

use App\Service\Newsletter\NewsletterDefaults as D;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ThemeService
{
    public const string DEFAULT_THEME = 'classic';

    public const array FONT_WEIGHTS = ['normal', 'bold', '300', '400', '500', '600', '700', '800'];

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    /**
     * @return list<Theme>
     */
    public function all(): array
    {
        return [
            new Theme('classic', 'Classic', 'Rounded card on a soft background. The original default.', 'default.html.twig', $this->vars([
                'color_accent', 'color_accent_text', 'color_background', 'color_background_text', 'color_box', 'color_box_text',
                'font_family', 'font_size', 'font_weight', 'font_weight_heading', 'font_line_height',
                'box_radius', 'box_shadow', 'box_border_width', 'box_border_color',
            ])),
            new Theme('minimal', 'Minimal', 'No box, no chrome. Just text, whitespace, and sharp corners.', 'themes/minimal.html.twig', $this->vars([
                'color_accent', 'color_accent_text', 'color_background', 'color_background_text',
                'font_family', 'font_size', 'font_weight', 'font_weight_heading', 'font_line_height',
            ])),
            new Theme('editorial', 'Editorial', 'Newspaper-style serif layout with a masthead and drop cap.', 'themes/editorial.html.twig', $this->vars([
                'color_accent', 'color_accent_text', 'color_background', 'color_background_text', 'color_box', 'color_box_text',
                'font_weight', 'font_weight_heading', 'box_border_width', 'box_border_color',
            ])),
            new Theme('midnight', 'Midnight', 'Dark card with an accent underline, always dark.', 'themes/midnight.html.twig', $this->vars([
                'color_accent', 'color_accent_text',
                'font_family', 'font_size', 'font_weight', 'font_weight_heading', 'font_line_height', 'box_radius',
            ])),
            new Theme('vibrant', 'Vibrant', 'Bold accent-colored hero with an overlapping content sheet.', 'themes/vibrant.html.twig', $this->vars([
                'color_accent', 'color_accent_text', 'color_background', 'color_background_text', 'color_box', 'color_box_text',
                'font_family', 'font_size', 'font_weight', 'font_weight_heading', 'font_line_height',
                'box_radius', 'box_shadow', 'box_border_width', 'box_border_color',
            ])),
        ];
    }

    public function get(string $slug): ?Theme
    {
        foreach ($this->all() as $theme) {
            if ($theme->slug === $slug) {
                return $theme;
            }
        }
        return null;
    }

    public function getOrDefault(?string $slug): Theme
    {
        $theme = $slug !== null ? $this->get($slug) : null;
        return $theme ?? $this->get(self::DEFAULT_THEME) ?? throw new \LogicException('Default theme missing');
    }

    public function read(Theme $theme): string
    {
        return (string)file_get_contents($this->projectDir . '/templates/newsletter/' . $theme->file);
    }

    /**
     * Keeps only valid values of variables the theme defines.
     *
     * @param array<string, mixed> $values
     * @return array<string, string|int|float>
     */
    public function sanitize(Theme $theme, array $values): array
    {
        $clean = [];
        foreach ($values as $name => $value) {
            $variable = $theme->getVariable((string)$name);
            $sanitized = $variable?->sanitize($value);
            if ($sanitized !== null) {
                $clean[$variable->name] = $sanitized;
            }
        }
        return $clean;
    }

    /**
     * Resolved (stored values over the theme's defaults) values as strings, ready for Twig.
     *
     * @param array<string, mixed> $stored
     * @return array<string, string>
     */
    public function resolve(Theme $theme, array $stored): array
    {
        $stored = $this->sanitize($theme, $stored);
        $values = [];

        foreach ($theme->variables as $variable) {
            $values[$variable->name] = $variable->toTemplateValue($stored[$variable->name] ?? $variable->default);
        }

        // composite variable used by templates
        if (isset($values['box_border_width'], $values['box_border_color'])) {
            $values['box_border'] = $values['box_border_width'] . ' solid ' . $values['box_border_color'];
        }

        return $values;
    }

    /**
     * @param list<string> $names
     * @return list<ThemeVariable>
     */
    private function vars(array $names): array
    {
        $catalog = $this->catalog();
        return array_map(fn(string $name) => $catalog[$name] ?? throw new \LogicException("Unknown theme variable $name"), $names);
    }

    /**
     * @return array<string, ThemeVariable>
     */
    private function catalog(): array
    {
        $list = [
            ThemeVariable::color('color_accent', 'Accent', 'Brand color used for buttons, links, and highlights.', D::TEMPLATE_COLOR_ACCENT),
            ThemeVariable::color('color_accent_text', 'Accent text', 'Text color on top of the accent color (for example, button text).', D::TEMPLATE_COLOR_ACCENT_TEXT),
            ThemeVariable::color('color_background', 'Background', 'Color of the area behind the email content.', D::TEMPLATE_COLOR_BACKGROUND),
            ThemeVariable::color('color_background_text', 'Background text', 'Text color on the background (for example, the footer).', D::TEMPLATE_COLOR_BACKGROUND_TEXT),
            ThemeVariable::color('color_box', 'Box', 'Color of the box that holds the email content.', D::TEMPLATE_COLOR_BOX),
            ThemeVariable::color('color_box_text', 'Box text', 'Text color inside the content box.', D::TEMPLATE_COLOR_BOX_TEXT),
            ThemeVariable::text('font_family', 'Font family', 'Font used for the whole email. Pick an email-safe font so it looks the same in all email clients.', D::TEMPLATE_FONT_FAMILY, 'font'),
            ThemeVariable::number('font_size', 'Font size', 'Base text size.', 16, 10, 24, 1, 'slider', 'px'),
            ThemeVariable::enum('font_weight', 'Font weight', 'Weight of the body text.', D::TEMPLATE_FONT_WEIGHT, self::FONT_WEIGHTS),
            ThemeVariable::enum('font_weight_heading', 'Heading font weight', 'Weight of headings.', D::TEMPLATE_FONT_WEIGHT_HEADING, self::FONT_WEIGHTS),
            ThemeVariable::number('font_line_height', 'Line height', 'Space between lines, as a multiple of the font size.', 1.6, 1, 2.4, 0.1, 'slider'),
            ThemeVariable::number('box_radius', 'Box radius', 'Roundness of the content box corners.', 20, 0, 40, 1, 'slider', 'px'),
            ThemeVariable::boxShadow('box_shadow', 'Box shadow', 'Shadow around the content box.', D::TEMPLATE_BOX_SHADOW),
            ThemeVariable::number('box_border_width', 'Box border width', 'Thickness of the border around the content box. 0 removes the border.', 0, 0, 10, 1, 'slider', 'px'),
            ThemeVariable::color('box_border_color', 'Box border color', 'Color of the border around the content box.', '#e9ecef'),
        ];

        $catalog = [];
        foreach ($list as $variable) {
            $catalog[$variable->name] = $variable;
        }
        return $catalog;
    }
}
