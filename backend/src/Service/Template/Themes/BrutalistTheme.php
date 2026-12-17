<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class BrutalistTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'brutalist',
            'Brutalist',
            'Loud and raw: thick borders, hard offset shadows, and big uppercase type.',
            'themes/brutalist.html.twig',
            [
                V::color('color_background', 'Background', 'Color behind the card.', '#ffde59'),
                V::color('color_card', 'Card', 'Color of the content card.', '#ffffff'),
                V::color('color_ink', 'Ink', 'Color of the text, borders, and shadows.', '#000000'),
                V::color('color_highlight', 'Highlight', 'Color of the title highlight, link underlines, and buttons.', '#ff5ca8'),
                V::text('font_family', 'Font', 'Font of the whole email. Bold sans-serif fonts suit this theme best.', Fonts::ARIAL, 'font'),
                V::number('border_width', 'Border width', 'Thickness of the borders.', 3, 1, 8, 1, 'slider', 'px'),
                V::number('shadow_offset', 'Shadow offset', 'Distance of the hard shadow from the card. 0 removes it.', 8, 0, 16, 1, 'slider', 'px'),
            ],
        );
    }

    public function computed(array $values): array
    {
        $border = $values['border_width'] . ' solid ' . $values['color_ink'];
        return [
            'border' => $border,
            'shadow' => $values['shadow_offset'] . ' ' . $values['shadow_offset'] . ' 0 ' . $values['color_ink'],
        ];
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_highlight'],
            'accent_text' => $values['color_ink'],
            'background' => $values['color_background'],
            'background_text' => $values['color_ink'],
            'box' => $values['color_card'],
            'box_text' => $values['color_ink'],
            'box_radius' => '0px',
            'box_shadow' => $values['shadow'],
            'box_border' => $values['border'],
            'font_family' => $values['font_family'],
            'font_weight_heading' => '900',
        ];
    }
}
