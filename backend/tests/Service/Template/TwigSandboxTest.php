<?php

namespace App\Tests\Service\Template;

use App\Service\Content\ContentService;
use App\Service\Content\CustomHtmlTwigProcessor;
use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\MinimalTwigRenderer;
use App\Service\Template\TemplateRenderException;
use App\Service\Template\TemplateVariables;
use App\Service\Template\TwigSandboxPolicy;
use App\Tests\Case\KernelTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Twig\Error\Error;

/**
 * SECURITY: templates are written by untrusted users. Email templates use the template policy;
 * custom HTML blocks in issue content use the minimal policy. None of them may reach PHP.
 * Payloads that would call a PHP function use `touch` on a canary file,
 * so a test can prove the function was never executed (not only that an exception was thrown).
 */
#[CoversClass(HtmlTemplateRenderer::class)]
#[CoversClass(MinimalTwigRenderer::class)]
#[CoversClass(TwigSandboxPolicy::class)]
#[CoversClass(CustomHtmlTwigProcessor::class)]
class TwigSandboxTest extends KernelTestCase
{
    private string $canary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->canary = sys_get_temp_dir() . '/post-twig-canary-' . bin2hex(random_bytes(6));
        @unlink($this->canary);
    }

    protected function tearDown(): void
    {
        $executed = file_exists($this->canary);
        @unlink($this->canary);
        $this->assertFalse($executed, 'A PHP function was executed from a template');
        parent::tearDown();
    }

    private function template(string $template): string
    {
        /** @var HtmlTemplateRenderer $renderer */
        $renderer = $this->container->get(HtmlTemplateRenderer::class);
        return $renderer->render($template, new TemplateVariables(name: 'My Newsletter'));
    }

    /**
     * @param array<mixed> $vars
     */
    private function minimal(string $template, array $vars = []): string
    {
        /** @var MinimalTwigRenderer $renderer */
        $renderer = $this->container->get(MinimalTwigRenderer::class);
        return $renderer->render($template, $vars);
    }

    /**
     * Custom HTML as delivered: a custom_html block in issue content.
     */
    private function customHtml(string $code): string
    {
        /** @var ContentService $contentService */
        $contentService = $this->container->get(ContentService::class);
        return $contentService->getHtmlFromJson(
            (string)json_encode([
                'type' => 'doc',
                'content' => [
                    ['type' => 'custom_html', 'content' => [['type' => 'text', 'text' => $code]]],
                ],
            ]),
            new TemplateVariables(name: 'My Newsletter')
        );
    }

    private function payload(string $template): string
    {
        return str_replace('CANARY', $this->canary, $template);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function codeExecutionPayloads(): array
    {
        return [
            // the reported exploit: string callables in higher-order filters
            'map' => ["{{ ['CANARY']|map('touch')|join }}"],
            'map in apply' => ["{% apply map('touch') %}CANARY{% endapply %}"],
            'filter' => ["{{ ['CANARY']|filter('touch')|join }}"],
            'reduce' => ["{{ ['CANARY']|reduce('touch', 'CANARY') }}"],
            'find' => ["{{ ['CANARY']|find('touch') }}"],
            'sort' => ["{{ ['CANARY', 'CANARY']|sort('touch')|join }}"],
            'invoke' => ["{{ 'touch'|invoke('CANARY') }}"],
            'map via variable' => ["{% set f = 'tou' ~ 'ch' %}{{ ['CANARY']|map(f)|join }}"],

            // reaching PHP runtime / internals
            'constant function' => ["{{ constant('PHP_VERSION') }}"],
            'constant test' => ["{{ 'x' is constant('PHP_VERSION') ? 'y' }}"],
            'enum' => ["{{ enum('App\\\\Entity\\\\Type\\\\IssueStatus').DRAFT }}"],
            'enum_cases' => ["{{ enum_cases('App\\\\Entity\\\\Type\\\\IssueStatus')|length }}"],
            'attribute' => ["{{ attribute(name, 'length') }}"],
            'source' => ["{{ source('index.twig') }}"],
            'template_from_string' => ["{{ include(template_from_string(\"{{ ['CANARY']|map('touch')|join }}\")) }}"],
            'dump' => ['{{ dump() }}'],

            // tags
            'include' => ["{% include 'index.twig' %}"],
            'guard' => ['{% guard function system %}{{ system("touch CANARY") }}{% endguard %}'],
            'autoescape' => ['{% autoescape false %}x{% endautoescape %}'],
            'deprecated' => ['{% deprecated "x" %}'],
        ];
    }

    #[DataProvider('codeExecutionPayloads')]
    public function test_payload_is_rejected_in_template(string $template): void
    {
        $this->expectException(TemplateRenderException::class);
        $this->template($this->payload($template));
    }

    #[DataProvider('codeExecutionPayloads')]
    public function test_payload_is_rejected_in_minimal(string $template): void
    {
        $this->expectException(Error::class);
        $this->minimal($this->payload($template));
    }

    #[DataProvider('codeExecutionPayloads')]
    public function test_payload_is_rejected_in_custom_html(string $template): void
    {
        $this->assertStringContainsString('Unable to render twig', $this->customHtml($this->payload($template)));
    }

    #[TestWith(["{{ ['CANARY']|map('touch')|join }}"])]
    #[TestWith(["{{ ['CANARY']|filter('touch')|join }}"])]
    #[TestWith(["{{ ['CANARY']|reduce('touch', 'CANARY') }}"])]
    #[TestWith(["{{ ['CANARY']|find('touch') }}"])]
    #[TestWith(["{{ ['CANARY', 'CANARY']|sort('touch')|join }}"])]
    public function test_higher_order_filters_reject_non_closure_callables(string $template): void
    {
        $this->expectException(TemplateRenderException::class);
        $this->expectExceptionMessage('must be a Closure in sandbox mode');
        $this->template($this->payload($template));
    }

    public function test_template_allows_arrow_functions(): void
    {
        $html = $this->template(
            "{{ [3, 1, 2] | filter(x => x > 1) | sort((a, b) => a <=> b) | map(x => x * 2) | join(',') }}"
        );

        $this->assertSame('4,6', $html);
    }

    public function test_minimal_renders_variables(): void
    {
        $html = $this->minimal(
            '{% for n in names %}{% if n is not empty %}<p>{{ n }} {{ html | raw }} {{ missing | default("x") }}</p>{% endif %}{% endfor %}',
            ['names' => ['<b>', ''], 'html' => '<i>hi</i>']
        );

        $this->assertSame('<p>&lt;b&gt; <i>hi</i> x</p>', $html);
    }

    public function test_custom_html_renders_variables(): void
    {
        $this->assertStringContainsString('<div>Welcome to My Newsletter</div>', $this->customHtml('<div>Welcome to {{ name }}</div>'));
    }
}
