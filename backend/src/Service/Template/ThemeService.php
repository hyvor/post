<?php

namespace App\Service\Template;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ThemeService
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    /**
     * @return list<Theme>
     */
    public function all(): array
    {
        return [
            new Theme('classic', 'Classic', 'Rounded card on a soft background. The original default.', 'default.html.twig'),
            new Theme('minimal', 'Minimal', 'No box, no chrome. Just text, whitespace, and sharp corners.', 'themes/minimal.html.twig',
                ['color_box', 'box_radius', 'box_shadow', 'box_border']),
            new Theme('editorial', 'Editorial', 'Newspaper-style serif layout with a masthead and drop cap.', 'themes/editorial.html.twig',
                ['font_family', 'font_size', 'font_line_height', 'box_radius', 'box_shadow']),
            new Theme('midnight', 'Midnight', 'Dark card with an accent underline, always dark.', 'themes/midnight.html.twig',
                ['color_background', 'color_background_text', 'color_box', 'color_box_text', 'box_shadow', 'box_border']),
            new Theme('vibrant', 'Vibrant', 'Bold accent-colored hero with an overlapping content sheet.', 'themes/vibrant.html.twig',
                []),
        ];
    }

    public function get(string $slug): ?Theme
    {
        foreach ($this->all() as $theme) {
            if ($theme->slug === $slug) {
                return $theme;
            }
        }
        return null;
    }

    public function read(Theme $theme): string
    {
        return (string)file_get_contents($this->projectDir . '/templates/newsletter/' . $theme->file);
    }
}
