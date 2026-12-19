<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class MidnightTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'midnight',
            'Midnight',
            'A quiet night sky: a glowing moon, a large serif title, and starlit text with no box.',
            'themes/midnight.html.twig',
            [
                V::color('color_sky', 'Sky', 'Color of the whole email.', '#0b1026'),
                V::color('color_moon', 'Moon', 'Color of the moon, the title glow, links, and button outlines.', '#f4c86a'),
                V::color('color_title', 'Title', 'Color of the title and headings.', '#ffffff'),
                V::color('color_text', 'Text', 'Color of the body text.', '#c3cbe0'),
                V::text('font_title', 'Title font', 'Font of the title and headings.', Fonts::GEORGIA, 'font'),
                V::text('font_body', 'Body font', 'Font of the body text.', Fonts::SYSTEM, 'font'),
                V::number('glow', 'Glow', 'Strength of the glow around the moon and the title. 0 turns it off.', 18, 0, 40, 1, 'slider', 'px'),
                V::number('content_width', 'Content width', 'Width of the text column.', 540, 440, 680, 10, 'slider', 'px'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_moon'],
            'accent_text' => $values['color_sky'],
            'background' => $values['color_sky'],
            'background_text' => $values['color_text'],
            'box' => $values['color_sky'],
            'box_text' => $values['color_text'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'box_border' => 'none',
            'font_family' => $values['font_body'],
        ];
    }
}
