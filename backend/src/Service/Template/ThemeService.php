<?php

namespace App\Service\Template;

use App\Service\Template\Themes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ThemeService
{
    /** slug of the "Hyvor Post" theme (kept as "classic" as it is stored per newsletter) */
    public const string DEFAULT_THEME = 'classic';

    /** @var list<Theme>|null */
    private ?array $themes = null;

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
        return $this->themes ??= [
            new Themes\HyvorPostTheme(),
            new Themes\MinimalTheme(),
            new Themes\EditorialTheme(),
            new Themes\VibrantTheme(),
            new Themes\MidnightTheme(),
            new Themes\TerminalTheme(),
            new Themes\LetterTheme(),
            new Themes\BrutalistTheme(),
            new Themes\SwissTheme(),
            new Themes\ReceiptTheme(),
            new Themes\RisoTheme(),
            new Themes\BlueprintTheme(),
            new Themes\SynthwaveTheme(),
            new Themes\BauhausTheme(),
            new Themes\JournalTheme(),
            new Themes\BlankTheme(),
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

    public function getOrDefault(?string $slug): Theme
    {
        $theme = $slug !== null ? $this->get($slug) : null;
        return $theme ?? $this->get(self::DEFAULT_THEME) ?? throw new \LogicException('Default theme missing');
    }

    public function read(Theme $theme): string
    {
        return (string)file_get_contents($this->projectDir . '/templates/newsletter/' . $theme->file);
    }

    /**
     * Keeps only valid values of variables the theme defines.
     *
     * @param array<string, mixed> $values
     * @return array<string, string|int|float>
     */
    public function sanitize(Theme $theme, array $values): array
    {
        $clean = [];
        foreach ($values as $name => $value) {
            $variable = $theme->getVariable((string)$name);
            $sanitized = $variable?->sanitize($value);
            if ($sanitized !== null) {
                $clean[$variable->name] = $sanitized;
            }
        }
        return $clean;
    }

    /**
     * Resolved values (stored values over the theme's defaults) as strings, ready for Twig,
     * including the theme's computed values.
     *
     * @param array<string, mixed> $stored
     * @return array<string, string>
     */
    public function resolve(Theme $theme, array $stored): array
    {
        $stored = $this->sanitize($theme, $stored);
        $values = [];

        foreach ($theme->variables as $variable) {
            $values[$variable->name] = $variable->toTemplateValue($stored[$variable->name] ?? $variable->default);
        }

        return [...$values, ...$theme->computed($values)];
    }
}
