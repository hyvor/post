<?php

namespace App\Tests\Service\Template;

use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\MinimalTwigRenderer;
use App\Service\Template\TemplateService;
use App\Service\Template\TemplateVariables;
use App\Service\Template\TwigSandboxPolicy;
use App\Tests\Case\KernelTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(TwigSandboxPolicy::class)]
#[CoversClass(HtmlTemplateRenderer::class)]
#[CoversClass(MinimalTwigRenderer::class)]
class TwigSandboxPolicyTest extends KernelTestCase
{
    // always-allowed tests (defined, empty, ...) are usable without being in a policy
    private const array ALWAYS_ALLOWED_TESTS = [
        'defined', 'divisible by', 'empty', 'even', 'iterable', 'mapping', 'none', 'null', 'odd', 'same as',
        'sequence', 'true', 'false',
    ];

    /**
     * Everything registered in the TEMPLATE environment that is deliberately NOT allowed.
     * If this test fails because something new was registered (new extension, Twig upgrade),
     * review it against the rules in TwigSandboxPolicy and add it to either the policy or this list.
     */
    private const array TEMPLATE_DENIED = [
        'tags' => [
            'autoescape', 'block', 'deprecated', 'embed', 'extends', 'flush', 'from', 'guard', 'import', 'include',
            'macro', 'types', 'use',
        ],
        'filters' => ['convert_encoding', 'invoke', 'shuffle', 'spaceless'],
        'functions' => [
            'attribute', 'block', 'constant', 'enum', 'enum_cases', 'include', 'include_only', 'parent', 'source',
        ],
        'tests' => ['constant', ...self::ALWAYS_ALLOWED_TESTS],
    ];

    /**
     * Everything registered in the MINIMAL environment (Twig core only) that is deliberately NOT allowed.
     */
    private const array MINIMAL_DENIED = [
        'tags' => [
            'apply', 'autoescape', 'block', 'deprecated', 'do', 'embed', 'extends', 'flush', 'from', 'guard',
            'import', 'include', 'macro', 'set', 'types', 'use', 'with',
        ],
        'filters' => [
            'abs', 'batch', 'capitalize', 'column', 'convert_encoding', 'date_modify', 'filter', 'find', 'first',
            'format', 'invoke', 'join', 'keys', 'last', 'length', 'lower', 'map', 'merge', 'nl2br',
            'number_format', 'reduce', 'replace', 'reverse', 'round', 'shuffle', 'slice', 'sort', 'spaceless',
            'split', 'striptags', 'title', 'trim', 'upper',
        ],
        'functions' => [
            'attribute', 'block', 'constant', 'cycle', 'date', 'enum', 'enum_cases', 'include', 'include_only',
            'max', 'min', 'parent', 'random', 'range', 'source',
        ],
        'tests' => ['constant', ...self::ALWAYS_ALLOWED_TESTS],
    ];

    /**
     * Must never be allowed in either policy, regardless of what is registered: these reach PHP directly.
     * (Callable-taking filters like map/filter are allowed for templates: the sandbox only accepts arrow functions,
     * see TwigSandboxTest::test_higher_order_filters_reject_non_closure_callables.)
     */
    private const array NEVER_ALLOWED = [
        'tags' => ['guard', 'sandbox'],
        'filters' => [],
        'functions' => ['constant', 'enum', 'enum_cases', 'attribute', 'source', 'template_from_string', 'dump'],
        'tests' => ['constant'],
    ];

    private const array TEMPLATE_ALLOWED = [
        'tags' => TwigSandboxPolicy::TEMPLATE_TAGS,
        'filters' => TwigSandboxPolicy::TEMPLATE_FILTERS,
        'functions' => TwigSandboxPolicy::TEMPLATE_FUNCTIONS,
        'tests' => TwigSandboxPolicy::TEMPLATE_TESTS,
    ];

    private const array MINIMAL_ALLOWED = [
        'tags' => TwigSandboxPolicy::MINIMAL_TAGS,
        'filters' => TwigSandboxPolicy::MINIMAL_FILTERS,
        'functions' => TwigSandboxPolicy::MINIMAL_FUNCTIONS,
        'tests' => TwigSandboxPolicy::MINIMAL_TESTS,
    ];

    public function test_policies_are_strict(): void
    {
        $this->assertTrue(TwigSandboxPolicy::template()->isStrict());
        $this->assertTrue(TwigSandboxPolicy::minimal()->isStrict());
    }

    public function test_dangerous_items_are_never_allowed(): void
    {
        foreach ([self::TEMPLATE_ALLOWED, self::MINIMAL_ALLOWED] as $allowed) {
            foreach (self::NEVER_ALLOWED as $type => $names) {
                foreach ($names as $name) {
                    $this->assertNotContains($name, $allowed[$type], "$type '$name' must never be allowed");
                }
            }
        }
    }

    public function test_minimal_policy_is_a_subset_of_the_template_policy(): void
    {
        foreach (self::MINIMAL_ALLOWED as $type => $names) {
            $this->assertSame([], array_values(array_diff($names, self::TEMPLATE_ALLOWED[$type])), $type);
        }
    }

    public function test_every_registered_item_is_reviewed_in_template_environment(): void
    {
        /** @var HtmlTemplateRenderer $renderer */
        $renderer = $this->container->get(HtmlTemplateRenderer::class);
        $registered = $renderer->describeEnvironment();
        $this->assertReviewed($registered, self::TEMPLATE_ALLOWED, self::TEMPLATE_DENIED);

        $this->assertNotContains('template_from_string', $registered['functions']);
        $this->assertNotContains('dump', $registered['functions']);
    }

    public function test_every_registered_item_is_reviewed_in_minimal_environment(): void
    {
        /** @var MinimalTwigRenderer $renderer */
        $renderer = $this->container->get(MinimalTwigRenderer::class);
        $registered = $renderer->describeEnvironment();
        $this->assertReviewed($registered, self::MINIMAL_ALLOWED, self::MINIMAL_DENIED);

        // Twig core only
        $this->assertNotContains('template_from_string', $registered['functions']);
        $this->assertNotContains('dump', $registered['functions']);
        $this->assertNotContains('inline_css', $registered['filters']);
    }

    /**
     * @param array{tags: string[], filters: string[], functions: string[], tests: string[]} $registered
     * @param array<string, string[]> $allowed
     * @param array<string, string[]> $denied
     */
    private function assertReviewed(array $registered, array $allowed, array $denied): void
    {
        foreach ($registered as $type => $names) {
            $unreviewed = array_values(array_diff($names, array_merge($allowed[$type], $denied[$type])));
            $this->assertSame([], $unreviewed, "Unreviewed Twig $type: add them to TwigSandboxPolicy or the denied list");

            // no typos / stale entries in the allow-list
            $unknown = array_values(array_diff($allowed[$type], $names));
            $this->assertSame([], $unknown, "Allowed Twig $type that are not registered");
        }
    }

    public function test_default_template_is_allowed_by_the_template_policy(): void
    {
        /** @var TemplateService $templateService */
        $templateService = $this->container->get(TemplateService::class);
        /** @var HtmlTemplateRenderer $renderer */
        $renderer = $this->container->get(HtmlTemplateRenderer::class);

        $html = $renderer->render(
            $templateService->readDefaultTemplate(),
            new TemplateVariables(subject: 'My Subject', content: '<p>My Content</p>')
        );

        $this->assertStringContainsString('My Subject', $html);
        $this->assertStringContainsString('My Content', $html);
    }
}
