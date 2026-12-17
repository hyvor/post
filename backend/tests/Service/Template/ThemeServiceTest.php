<?php

namespace App\Tests\Service\Template;

use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\TemplateVariables;
use App\Service\Template\Theme;
use App\Service\Template\ThemeService;
use App\Service\Template\ThemeVariable;
use App\Service\Template\Themes\HyvorPostTheme;
use App\Tests\Case\KernelTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ThemeService::class)]
#[CoversClass(Theme::class)]
#[CoversClass(TemplateVariables::class)]
class ThemeServiceTest extends KernelTestCase
{
    private function themes(): ThemeService
    {
        $themes = $this->container->get(ThemeService::class);
        assert($themes instanceof ThemeService);
        return $themes;
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function slugs(): iterable
    {
        foreach (new ThemeService('')->all() as $theme) {
            yield $theme->slug => [$theme->slug];
        }
    }

    #[DataProvider('slugs')]
    public function test_theme_renders_with_defaults(string $slug): void
    {
        $themes = $this->themes();
        $theme = $themes->get($slug);
        $this->assertNotNull($theme);

        $variables = new TemplateVariables(subject: 'Subject here', content: '<p>Body here</p>', name: 'My Newsletter');
        $variables->setThemeValues($themes->resolve($theme, []));

        $renderer = $this->container->get(HtmlTemplateRenderer::class);
        assert($renderer instanceof HtmlTemplateRenderer);

        // strict_variables is on in tests: an undefined variable fails here
        $html = $renderer->render($themes->read($theme), $variables);

        $this->assertStringContainsString('Subject here', $html);
        $this->assertStringContainsString('Body here', $html);
        $this->assertStringNotContainsString('\\23', $html, 'CSS values must not be escaped');
    }

    #[DataProvider('slugs')]
    public function test_theme_uses_all_its_variables(string $slug): void
    {
        $themes = $this->themes();
        $theme = $themes->get($slug);
        $this->assertNotNull($theme);

        $template = $themes->read($theme);
        $computed = array_keys($theme->computed($themes->resolve($theme, [])));

        foreach ($theme->variables as $variable) {
            $used = preg_match('/\b' . preg_quote($variable->name, '/') . '\b/', $template) === 1;
            // or used through a computed value
            $used = $used || array_any($computed, fn($name) => preg_match('/\b' . $name . '\b/', $template) === 1);
            $this->assertTrue($used, "$slug does not use its variable $variable->name");
        }
    }

    public function test_theme_variable_names_are_checked(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('reserved');

        new readonly class extends Theme {
            public function __construct()
            {
                parent::__construct('x', 'X', 'X', 'x.html.twig', [
                    ThemeVariable::color('content', 'Content', 'Clashes with the content variable', '#000000'),
                ]);
            }
        };
    }

    public function test_resolve_uses_stored_values_and_computed(): void
    {
        $themes = $this->themes();
        $theme = $themes->getOrDefault(null);
        $this->assertInstanceOf(HyvorPostTheme::class, $theme);

        $values = $themes->resolve($theme, ['box_border_width' => 2, 'font_size' => 999, 'color_accent' => '#123456']);

        $this->assertSame('#123456', $values['color_accent']);
        $this->assertSame('16px', $values['font_size']); // out of range: default
        $this->assertSame('2px solid #e9ecef', $values['box_border']);
        $this->assertSame('#123456', $theme->palette($values)['accent']);
    }

    public function test_twig_context_keeps_template_variables_over_theme_values(): void
    {
        $variables = new TemplateVariables(name: 'Real');
        $variables->setThemeValues(['name' => 'Fake', 'color' => '#000']);

        $context = $variables->toTwigContext();
        $this->assertSame('Real', $context['name']);
        $this->assertSame('#000', $context['color']);
        $this->assertArrayNotHasKey('themeValues', $context);
    }
}
