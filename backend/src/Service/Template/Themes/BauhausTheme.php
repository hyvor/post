<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class BauhausTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'bauhaus',
            'Bauhaus',
            'Geometric and primary: a composition of circle, square, and triangle, lowercase type, and color blocks.',
            'themes/bauhaus.html.twig',
            [
                V::color('color_background', 'Background', 'Color of the canvas.', '#f1ebdd'),
                V::color('color_red', 'Red', 'Color of the circle, heading markers, and links.', '#d6281f'),
                V::color('color_blue', 'Blue', 'Color of the square and buttons.', '#1f4fa0'),
                V::color('color_yellow', 'Yellow', 'Color of the triangle and quotes.', '#f4c20d'),
                V::color('color_black', 'Black', 'Color of the text and bars.', '#161616'),
                V::text('font_family', 'Font', 'Font of the whole email. Geometric sans-serif fonts suit this theme best.', Fonts::TREBUCHET, 'font'),
                V::enum('lowercase', 'Lowercase title', 'Write the title in lowercase, as the Bauhaus did.', 'on', ['on', 'off']),
            ],
        );
    }

    public function computed(array $values): array
    {
        return ['title_case' => $values['lowercase'] === 'on' ? 'lowercase' : 'none'];
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_blue'],
            'accent_text' => '#ffffff',
            'background' => $values['color_background'],
            'background_text' => $values['color_black'],
            'box' => $values['color_background'],
            'box_text' => $values['color_black'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'box_border' => 'none',
            'font_family' => $values['font_family'],
        ];
    }
}
