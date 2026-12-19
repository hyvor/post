<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class SynthwaveTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'synthwave',
            'Synthwave',
            'An 80s retro sunset: a striped sun over a neon grid, glowing chrome title, and neon-edged panels.',
            'themes/synthwave.html.twig',
            [
                V::color('color_night', 'Night', 'Color of the sky and the background.', '#140a33'),
                V::color('color_sun', 'Sun', 'Color of the sun.', '#ffb627'),
                V::color('color_pink', 'Pink neon', 'Color of the grid, the title glow, and buttons.', '#ff2a6d'),
                V::color('color_cyan', 'Cyan neon', 'Color of the panel edge, headings, and links.', '#05d9e8'),
                V::color('color_text', 'Text', 'Color of the body text.', '#e4dcff'),
                V::text('font_family', 'Font', 'Font of the whole email.', Fonts::VERDANA, 'font'),
                V::number('glow', 'Glow', 'Strength of the neon glow. 0 turns it off.', 14, 0, 30, 1, 'slider', 'px'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_pink'],
            'accent_text' => '#ffffff',
            'background' => $values['color_night'],
            'background_text' => $values['color_text'],
            'box' => $values['color_night'],
            'box_text' => $values['color_text'],
            'box_radius' => '6px',
            'box_shadow' => '0 0 ' . $values['glow'] . ' ' . $values['color_cyan'],
            'box_border' => '1px solid ' . $values['color_cyan'],
            'font_family' => $values['font_family'],
        ];
    }
}
