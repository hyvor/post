<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class SwissTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'swiss',
            'Swiss',
            'International typographic style: a strict grid, a side column, a thick red rule, and tight Helvetica.',
            'themes/swiss.html.twig',
            [
                V::color('color_background', 'Background', 'Color of the whole email.', '#ffffff'),
                V::color('color_text', 'Text', 'Color of the text.', '#111111'),
                V::color('color_muted', 'Side column', 'Color of the text in the side column.', '#777777'),
                V::color('color_accent', 'Accent', 'Color of the rule, the issue mark, links, and buttons.', '#e30613'),
                V::color('color_accent_text', 'Accent text', 'Text color on the accent color (for example, buttons).', '#ffffff'),
                V::text('font_family', 'Font', 'Font of the whole email. Grotesque sans-serif fonts suit this theme best.', Fonts::HELVETICA, 'font'),
                V::number('rule_thickness', 'Rule thickness', 'Thickness of the rule at the top.', 10, 2, 24, 1, 'slider', 'px'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_accent'],
            'accent_text' => $values['color_accent_text'],
            'background' => $values['color_background'],
            'background_text' => $values['color_text'],
            'box' => $values['color_background'],
            'box_text' => $values['color_text'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'box_border' => 'none',
            'font_family' => $values['font_family'],
        ];
    }
}
