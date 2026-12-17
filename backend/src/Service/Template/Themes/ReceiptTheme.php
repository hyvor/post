<?php

namespace App\Service\Template\Themes;

use App\Service\Template\Theme;
use App\Service\Template\ThemeVariable as V;

final readonly class ReceiptTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            'receipt',
            'Receipt',
            'A printed till receipt: narrow paper, monospace type, dashed lines, and a barcode.',
            'themes/receipt.html.twig',
            [
                V::color('color_background', 'Background', 'Color behind the receipt.', '#d8d4cc'),
                V::color('color_paper', 'Paper', 'Color of the receipt paper.', '#fffef8'),
                V::color('color_ink', 'Ink', 'Color of the text, lines, links, and buttons.', '#26241f'),
                V::text('font_family', 'Font', 'Font of the receipt. Monospace fonts suit this theme best.', Fonts::COURIER, 'font'),
                V::number('paper_width', 'Paper width', 'Width of the receipt.', 460, 360, 600, 10, 'slider', 'px'),
                V::text('thanks', 'Thank you line', 'Printed at the bottom of the receipt.', 'THANK YOU FOR READING'),
            ],
        );
    }

    public function palette(array $values): array
    {
        return [
            ...parent::palette($values),
            'accent' => $values['color_ink'],
            'accent_text' => $values['color_paper'],
            'background' => $values['color_background'],
            'background_text' => $values['color_ink'],
            'box' => $values['color_paper'],
            'box_text' => $values['color_ink'],
            'box_radius' => '0px',
            'box_border' => 'none',
            'font_family' => $values['font_family'],
            'font_size' => '15px',
        ];
    }
}
