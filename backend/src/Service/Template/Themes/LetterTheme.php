<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class LetterTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'letter',
            'Letter',
            'A personal letter on ruled notepaper, with a stamp, a greeting, and a signature.',
            'themes/letter.html.twig',
            [
                V::color('color_desk', 'Desk', 'Color behind the paper.', '#e9e2d4'),
                V::color('color_paper', 'Paper', 'Color of the notepaper.', '#fffcf5'),
                V::color('color_ink', 'Ink', 'Color of the text.', '#2c2a35'),
                V::color('color_margin', 'Margin line', 'Color of the vertical line on the left of the paper.', '#e8a5a5'),
                V::color('color_accent', 'Accent', 'Color of the stamp, links, and buttons.', '#2d5f8b'),
                V::text('font_family', 'Font', 'Font of the letter. Serif fonts suit this theme best.', Fonts::PALATINO, 'font'),
                V::number('font_size', 'Font size', 'Base text size.', 17, 14, 22, 1, 'slider', 'px'),
                V::text('greeting', 'Greeting', 'Opening line of the letter.', 'Hello friend,'),
                V::text('signoff', 'Sign-off', 'Closing line, shown above the newsletter name.', 'Warmly,'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_accent'],
            'accent_text' => $values['color_paper'],
            'background' => $values['color_desk'],
            'background_text' => $values['color_ink'],
            'box' => $values['color_paper'],
            'box_text' => $values['color_ink'],
            'box_radius' => '2px',
            'box_border' => 'none',
            'font_family' => $values['font_family'],
            'font_size' => $values['font_size'],
        ];
    }
}
