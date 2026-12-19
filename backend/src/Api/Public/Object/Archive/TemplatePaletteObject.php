<?php

namespace App\Api\Public\Object\Archive;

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

    /**
     * @param array<string, string> $palette see Theme::palette()
     */
    public function __construct(array $palette)
    {
        $this->accent = $palette['accent'] ?? '';
        $this->accent_text = $palette['accent_text'] ?? '';
        $this->background = $palette['background'] ?? '';
        $this->background_text = $palette['background_text'] ?? '';
        $this->box = $palette['box'] ?? '';
        $this->box_text = $palette['box_text'] ?? '';

        $this->box_radius = $palette['box_radius'] ?? '';
        $this->box_shadow = $palette['box_shadow'] ?? '';
        $this->box_border = $palette['box_border'] ?? '';

        $this->font_family = $palette['font_family'] ?? '';
        $this->font_size = $palette['font_size'] ?? '';
        $this->font_weight = $palette['font_weight'] ?? '';
        $this->font_weight_heading = $palette['font_weight_heading'] ?? '';
        $this->font_line_height = $palette['font_line_height'] ?? '';
    }
}
