<?php

namespace App\Tests\Service\Template;

use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\TemplateRenderException;
use App\Service\Template\TemplateTwig;
use App\Service\Template\TemplateVariables;
use App\Tests\Case\KernelTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(TemplateTwig::class)]
#[CoversClass(HtmlTemplateRenderer::class)]
class TemplateTwigTest extends KernelTestCase
{
    private function render(string $template): string
    {
        $renderer = $this->container->get(HtmlTemplateRenderer::class);
        assert($renderer instanceof HtmlTemplateRenderer);
        return $renderer->render($template, new TemplateVariables(subject: 'Hello', content: '<p>Hi</p>'));
    }

    public function test_renders_allowed_features(): void
    {
        $html = $this->render(<<<'TWIG'
            {% apply inline_css %}
            <style>p { color: red; }</style>
            {% set items = [1, 2, 3] %}
            {% for i in items %}{% if i is odd %}{{ i }}{% endif %}{% endfor %}
            {{ subject | upper }} {{ 'now' | date('Y') }} {{ range(1, 2) | join(',') }}
            {{ content | raw }}
            {% endapply %}
            TWIG);

        $this->assertStringContainsString('13', $html);
        $this->assertStringContainsString('HELLO', $html);
        $this->assertStringContainsString('1,2', $html);
        $this->assertStringContainsString('<p style="color: red;">Hi</p>', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function forbidden(): iterable
    {
        yield 'include tag' => ["{% include 'newsletter/default.html.twig' %}"];
        yield 'include function' => ["{{ include('newsletter/default.html.twig') }}"];
        yield 'source function' => ["{{ source('newsletter/default.html.twig') }}"];
        yield 'embed' => ["{% embed 'newsletter/default.html.twig' %}{% endembed %}"];
        yield 'extends' => ["{% extends 'newsletter/default.html.twig' %}"];
        yield 'import' => ["{% import 'newsletter/default.html.twig' as m %}"];
        yield 'from import' => ["{% from 'newsletter/default.html.twig' import x %}"];
        yield 'use' => ["{% use 'newsletter/default.html.twig' %}"];
        yield 'macro' => ['{% macro x() %}{% endmacro %}'];
        yield 'constant' => ["{{ constant('PHP_VERSION') }}"];
        yield 'constant test' => ["{% if 1 is constant('PHP_INT_SIZE') %}{% endif %}"];
        yield 'attribute' => ["{{ attribute(subject, 'x') }}"];
        yield 'block' => ["{{ block('x') }}"];
        yield 'template_from_string' => ["{{ template_from_string('x') }}"];
        yield 'dump' => ['{{ dump() }}'];
    }

    #[DataProvider('forbidden')]
    public function test_forbidden_features(string $template): void
    {
        $this->expectException(TemplateRenderException::class);
        $this->render($template);
    }
}
