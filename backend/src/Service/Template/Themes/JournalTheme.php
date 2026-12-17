<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class JournalTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'journal',
            'Journal',
            'An academic paper: running head, author line, an abstract, numbered sections and figures, and justified text.',
            'themes/journal.html.twig',
            [
                V::color('color_paper', 'Paper', 'Color of the page.', '#ffffff'),
                V::color('color_ink', 'Ink', 'Color of the text and rules.', '#141414'),
                V::color('color_link', 'Links', 'Color of links and buttons.', '#1a4a8a'),
                V::text('font_family', 'Font', 'Font of the paper. Serif fonts suit this theme best.', Fonts::TIMES, 'font'),
                V::number('font_size', 'Font size', 'Base text size.', 17, 14, 21, 1, 'slider', 'px'),
                V::text('journal', 'Running head', 'Shown at the top of the page, before the newsletter name.', 'Journal of'),
                V::enum('abstract', 'Abstract', 'Style the first paragraph as the abstract.', 'on', ['on', 'off']),
                V::enum('numbering', 'Numbering', 'Number the sections and figures.', 'on', ['on', 'off']),
                V::enum('justify', 'Justified text', 'Align the text to both edges.', 'on', ['on', 'off']),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_link'],
            'accent_text' => $values['color_paper'],
            'background' => $values['color_paper'],
            'background_text' => $values['color_ink'],
            'box' => $values['color_paper'],
            'box_text' => $values['color_ink'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'box_border' => 'none',
            'font_family' => $values['font_family'],
            'font_size' => $values['font_size'],
        ];
    }
}
