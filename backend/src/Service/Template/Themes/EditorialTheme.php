<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class EditorialTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'editorial',
            'Editorial',
            'Newspaper-style serif layout with a masthead and drop cap.',
            'themes/editorial.html.twig',
            [
                V::color('color_background', 'Background', 'Color behind the paper.', '#efebe3'),
                V::color('color_paper', 'Paper', 'Color of the page.', '#fffdf8'),
                V::color('color_ink', 'Ink', 'Color of the text and the masthead rules.', '#1b1b1b'),
                V::color('color_accent', 'Accent', 'Color of links and buttons.', '#8b1e1e'),
                V::color('color_accent_text', 'Button text', 'Text color on buttons.', '#ffffff'),
                V::text('font_family', 'Font', 'Font of the whole paper. Serif fonts suit this theme best.', Fonts::GEORGIA, 'font'),
                V::number('font_size', 'Font size', 'Base text size.', 18, 14, 22, 1, 'slider', 'px'),
                V::enum('drop_cap', 'Drop cap', 'Show a large first letter at the start of the content.', 'on', ['on', 'off']),
                V::enum('dateline', 'Dateline', 'Show the date under the masthead.', 'on', ['on', 'off']),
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
            'background_text' => $values['color_ink'],
            'box' => $values['color_paper'],
            'box_text' => $values['color_ink'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'font_family' => $values['font_family'],
            'font_size' => $values['font_size'],
        ];
    }
}
