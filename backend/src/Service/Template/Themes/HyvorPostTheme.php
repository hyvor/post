<?php

namespace App\Service\Template\Themes;

use App\Service\Newsletter\NewsletterDefaults as D;
use App\Service\Template\Theme;
use App\Service\Template\ThemeService;
use App\Service\Template\ThemeVariable as V;

final readonly class HyvorPostTheme extends Theme
{
    public function __construct()
    {
        parent::__construct(
            ThemeService::DEFAULT_THEME,
            'Hyvor Post',
            'Rounded card on a soft background. The default.',
            'default.html.twig',
            [
                V::color('color_accent', 'Accent', 'Brand color used for buttons, links, and highlights.', D::TEMPLATE_COLOR_ACCENT),
                V::color('color_accent_text', 'Accent text', 'Text color on top of the accent color (for example, button text).', D::TEMPLATE_COLOR_ACCENT_TEXT),
                V::color('color_background', 'Background', 'Color of the area behind the email content.', D::TEMPLATE_COLOR_BACKGROUND),
                V::color('color_background_text', 'Background text', 'Text color on the background (for example, the footer).', D::TEMPLATE_COLOR_BACKGROUND_TEXT),
                V::color('color_box', 'Box', 'Color of the box that holds the email content.', D::TEMPLATE_COLOR_BOX),
                V::color('color_box_text', 'Box text', 'Text color inside the content box.', D::TEMPLATE_COLOR_BOX_TEXT),
                V::text('font_family', 'Font family', 'Font used for the whole email.', Fonts::SYSTEM, 'font'),
                V::number('font_size', 'Font size', 'Base text size.', 16, 10, 24, 1, 'slider', 'px'),
                V::enum('font_weight', 'Font weight', 'Weight of the body text.', D::TEMPLATE_FONT_WEIGHT, V::FONT_WEIGHTS),
                V::enum('font_weight_heading', 'Heading font weight', 'Weight of headings.', D::TEMPLATE_FONT_WEIGHT_HEADING, V::FONT_WEIGHTS),
                V::number('font_line_height', 'Line height', 'Space between lines, as a multiple of the font size.', 1.6, 1, 2.4, 0.1, 'slider'),
                V::number('box_radius', 'Box radius', 'Roundness of the content box corners.', 20, 0, 40, 1, 'slider', 'px'),
                V::boxShadow('box_shadow', 'Box shadow', 'Shadow around the content box.', D::TEMPLATE_BOX_SHADOW),
                V::number('box_border_width', 'Box border width', 'Thickness of the border around the content box. 0 removes the border.', 0, 0, 10, 1, 'slider', 'px'),
                V::color('box_border_color', 'Box border color', 'Color of the border around the content box.', '#e9ecef'),
            ],
        );
    }

    public function computed(array $values): array
    {
        return [
            'box_border' => $values['box_border_width'] . ' solid ' . $values['box_border_color'],
            // older (customized) templates may still use these
            'font_color_on_box' => $values['color_box_text'],
            'font_color_on_background' => $values['color_background_text'],
        ];
    }

    public function palette(array $values): array
    {
        return [
            'accent' => $values['color_accent'],
            'accent_text' => $values['color_accent_text'],
            'background' => $values['color_background'],
            'background_text' => $values['color_background_text'],
            'box' => $values['color_box'],
            'box_text' => $values['color_box_text'],
            'box_radius' => $values['box_radius'],
            'box_shadow' => $values['box_shadow'],
            'box_border' => $values['box_border'],
            'font_family' => $values['font_family'],
            'font_size' => $values['font_size'],
            'font_weight' => $values['font_weight'],
            'font_weight_heading' => $values['font_weight_heading'],
            'font_line_height' => $values['font_line_height'],
        ];
    }
}
