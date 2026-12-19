<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class TerminalTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'terminal',
            'Terminal',
            'A terminal window: monospace text, a shell prompt, and ASCII rules. For developer newsletters.',
            'themes/terminal.html.twig',
            [
                V::color('color_desktop', 'Desktop', 'Color behind the terminal window.', '#1b1f27'),
                V::color('color_screen', 'Screen', 'Color of the terminal screen.', '#0d1117'),
                V::color('color_titlebar', 'Title bar', 'Color of the window title bar.', '#21262d'),
                V::color('color_text', 'Text', 'Color of the text.', '#c9d1d9'),
                V::color('color_prompt', 'Prompt', 'Color of the prompt, headings, links, and buttons.', '#3fb950'),
                V::text('font_family', 'Font', 'Font of the whole email. Monospace fonts suit this theme best.', Fonts::COURIER, 'font'),
                V::number('font_size', 'Font size', 'Base text size.', 15, 12, 20, 1, 'slider', 'px'),
                V::text('prompt', 'Prompt symbol', 'Shown before the title, like a shell prompt. For example $, >, or ~ %.', '$'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_prompt'],
            'accent_text' => $values['color_screen'],
            'background' => $values['color_desktop'],
            'background_text' => $values['color_text'],
            'box' => $values['color_screen'],
            'box_text' => $values['color_text'],
            'box_radius' => '10px',
            'box_shadow' => 'none',
            'box_border' => 'none',
            'font_family' => $values['font_family'],
            'font_size' => $values['font_size'],
        ];
    }
}
