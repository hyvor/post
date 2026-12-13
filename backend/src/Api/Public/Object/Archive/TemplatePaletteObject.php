<?php

namespace App\Api\Public\Object\Archive;

use App\Service\Template\TemplateVariables;

class TemplatePaletteObject
{
    public string $accent;
    public string $accent_text;
    public string $background;
    public string $background_text;
    public string $box;
    public string $box_text;

    public string $box_radius;
    public string $box_shadow;
    public string $box_border;

    public string $font_family;
    public string $font_size;
    public string $font_weight;
    public string $font_weight_heading;
    public string $font_line_height;

    public function __construct(TemplateVariables $variables)
    {
        $this->accent = $variables->color_accent;
        $this->accent_text = $variables->color_accent_text;
        $this->background = $variables->color_background;
        $this->background_text = $variables->color_background_text;
        $this->box = $variables->color_box;
        $this->box_text = $variables->color_box_text;

        $this->box_radius = $variables->box_radius;
        $this->box_shadow = $variables->box_shadow;
        $this->box_border = $variables->box_border;

        $this->font_family = $variables->font_family;
        $this->font_size = $variables->font_size;
        $this->font_weight = $variables->font_weight;
        $this->font_weight_heading = $variables->font_weight_heading;
        $this->font_line_height = $variables->font_line_height;
    }
}
