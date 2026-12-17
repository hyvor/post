<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class VibrantTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'vibrant',
            'Vibrant',
            'Bold colored hero with an overlapping content sheet.',
            'themes/vibrant.html.twig',
            [
                V::color('color_hero', 'Hero', 'Color of the hero at the top. Also used for links and buttons.', '#6d28d9'),
                V::color('color_hero_text', 'Hero text', 'Text color on the hero and on buttons.', '#ffffff'),
                V::color('color_background', 'Background', 'Color behind the content sheet.', '#f4f1fb'),
                V::color('color_sheet', 'Sheet', 'Color of the content sheet.', '#ffffff'),
                V::color('color_text', 'Text', 'Color of the text on the sheet.', '#1f1b2e'),
                V::text('font_family', 'Font', 'Font used for the whole email.', Fonts::SYSTEM, 'font'),
                V::number('font_size', 'Font size', 'Base text size.', 16, 13, 22, 1, 'slider', 'px'),
                V::number('sheet_radius', 'Sheet radius', 'Roundness of the content sheet corners.', 24, 0, 40, 1, 'slider', 'px'),
                V::boxShadow('sheet_shadow', 'Sheet shadow', 'Shadow around the content sheet.', '0px 12px 32px 0px #1f1b2e1f'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_hero'],
            'accent_text' => $values['color_hero_text'],
            'background' => $values['color_background'],
            'background_text' => $values['color_text'],
            'box' => $values['color_sheet'],
            'box_text' => $values['color_text'],
            'box_radius' => $values['sheet_radius'],
            'box_shadow' => $values['sheet_shadow'],
            'box_border' => 'none',
            'font_family' => $values['font_family'],
            'font_size' => $values['font_size'],
        ];
    }
}
