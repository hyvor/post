<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class RisoTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'riso',
            'Riso',
            'A two-ink risograph zine: fluorescent pink and blue, misregistered print, halftone dots, and tilted stickers.',
            'themes/riso.html.twig',
            [
                V::color('color_paper', 'Paper', 'Color of the paper.', '#f7f2e8'),
                V::color('color_ink_a', 'First ink', 'The loud ink: stickers, highlights, buttons, and the halftone.', '#ff48b0'),
                V::color('color_ink_b', 'Second ink', 'The text ink: body text, title, and links.', '#2b44a8'),
                V::text('font_family', 'Font', 'Font of the whole zine.', Fonts::TREBUCHET, 'font'),
                V::number('misregister', 'Misregistration', 'How far the first ink is offset from the second, like a print slightly out of register. 0 aligns them.', 4, 0, 10, 1, 'slider', 'px'),
                V::enum('tilt', 'Tilted stickers', 'Rotate the stickers and quotes slightly, as if stuck on by hand.', 'on', ['on', 'off']),
            ],
        );
    }

    public function computed(array $values): array
    {
        $on = $values['tilt'] === 'on';
        return [
            'tilt_a' => $on ? 'rotate(-3deg)' : 'none',
            'tilt_b' => $on ? 'rotate(1.5deg)' : 'none',
        ];
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_ink_a'],
            'accent_text' => $values['color_ink_b'],
            'background' => $values['color_paper'],
            'background_text' => $values['color_ink_b'],
            'box' => $values['color_paper'],
            'box_text' => $values['color_ink_b'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'box_border' => 'none',
            'font_family' => $values['font_family'],
        ];
    }
}
