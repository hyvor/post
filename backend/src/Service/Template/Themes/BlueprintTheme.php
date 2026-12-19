<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class BlueprintTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'blueprint',
            'Blueprint',
            'A technical drawing: white lines on a blue grid, a framed sheet, a title block, and an approval stamp.',
            'themes/blueprint.html.twig',
            [
                V::color('color_paper', 'Paper', 'Color of the blueprint.', '#1c4d8c'),
                V::color('color_line', 'Lines', 'Color of the text, frame, and lines.', '#eaf2ff'),
                V::color('color_grid', 'Grid', 'Color of the grid lines.', '#2d62a6'),
                V::color('color_stamp', 'Stamp', 'Color of the approval stamp.', '#ff6b5a'),
                V::number('grid_size', 'Grid size', 'Size of the grid squares.', 20, 10, 40, 2, 'slider', 'px'),
                V::text('font_family', 'Font', 'Font of the drawing. Monospace fonts suit this theme best.', Fonts::COURIER, 'font'),
                V::text('stamp', 'Stamp text', 'Text of the rubber stamp next to the title.', 'APPROVED'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_line'],
            'accent_text' => $values['color_paper'],
            'background' => $values['color_paper'],
            'background_text' => $values['color_line'],
            'box' => $values['color_paper'],
            'box_text' => $values['color_line'],
            'box_radius' => '0px',
            'box_shadow' => 'none',
            'box_border' => '1px solid ' . $values['color_line'],
            'font_family' => $values['font_family'],
        ];
    }
}
