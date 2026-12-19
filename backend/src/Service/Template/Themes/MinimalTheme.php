<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class MinimalTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'minimal',
            'Minimal',
            'No box, no chrome. Just text, whitespace, and sharp corners.',
            'themes/minimal.html.twig',
            [
                V::color('color_background', 'Background', 'Color of the whole email.', '#ffffff'),
                V::color('color_text', 'Text', 'Color of the text.', '#1c1c1c'),
                V::color('color_link', 'Links and buttons', 'Color of links and buttons.', '#1c1c1c'),
                V::color('color_button_text', 'Button text', 'Text color on buttons.', '#ffffff'),
                V::text('font_family', 'Font', 'Font used for the whole email.', Fonts::SYSTEM, 'font'),
                V::number('font_size', 'Font size', 'Base text size.', 17, 14, 22, 1, 'slider', 'px'),
                V::number('line_height', 'Line height', 'Space between lines, as a multiple of the font size.', 1.7, 1.2, 2.2, 0.1, 'slider'),
                V::enum('heading_weight', 'Heading weight', 'Weight of the title and headings.', '700', V::FONT_WEIGHTS),
                V::number('content_width', 'Content width', 'Maximum width of the text column.', 560, 420, 720, 10, 'slider', 'px'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_link'],
            'accent_text' => $values['color_button_text'],
            'background' => $values['color_background'],
            'background_text' => $values['color_text'],
            'box' => $values['color_background'],
            'box_text' => $values['color_text'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'font_family' => $values['font_family'],
            'font_size' => $values['font_size'],
            'font_weight_heading' => $values['heading_weight'],
            'font_line_height' => $values['line_height'],
        ];
    }
}
