<?php

namespace App\Service\Template;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;
use Twig\Extension\SandboxExtension;
use Twig\Extra\CssInliner\CssInlinerExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;
use Twig\TemplateWrapper;

/**
 * Compiles user-editable Twig: newsletter email templates (themes) and custom HTML blocks in the content.
 *
 * These are written by users, so they do NOT go through the application's Twig environment:
 * - there is no filesystem loader, so nothing on disk can be included, imported, extended, or read
 *   (each template must be self-contained)
 * - everything runs in the Twig sandbox, with an allowlist of tags, filters, functions, and tests.
 *   Anything else (include, import, embed, source(), constant(), method calls on objects, ...) fails.
 */
class TemplateTwig
{

    public const array TAGS = ['apply', 'autoescape', 'for', 'if', 'set', 'verbatim', 'with'];

    public const array FILTERS = [
        // escaping & output
        'e', 'escape', 'raw', 'inline_css',
        // strings
        'capitalize', 'lower', 'upper', 'title', 'trim', 'replace', 'format', 'nl2br', 'striptags',
        'split', 'join', 'slice', 'url_encode',
        // values
        'default', 'length', 'first', 'last', 'keys', 'merge', 'reverse', 'sort', 'batch', 'column',
        'filter', 'map', 'reduce', 'json_encode',
        // numbers & dates
        'abs', 'round', 'number_format', 'date', 'date_modify',
    ];

    public const array FUNCTIONS = ['range', 'cycle', 'min', 'max', 'date', 'random'];

    public const array TESTS = [
        'defined', 'empty', 'null', 'none', 'same as', 'even', 'odd', 'divisible by', 'iterable',
        'sequence', 'mapping',
    ];

    private Environment $twig;

    public function __construct(
        #[Autowire('%kernel.environment%')]
        string $environment,
    )
    {
        $this->twig = new Environment(new ArrayLoader(), [
            // no file cache: every edited template is a new source, and would add a file to the cache forever.
            // compiling takes ~3ms.
            'cache' => false,
            'autoescape' => 'html',
            // catches typos in variable names while testing themes
            'strict_variables' => $environment === 'test',
        ]);

        $policy = new SecurityPolicy(self::TAGS, self::FILTERS, [], [], self::FUNCTIONS, self::TESTS);
        // without strict mode, Twig 3 still allows extends, use, parent(), block(), attribute(), and all tests
        $policy->setStrict(true);

        $this->twig->addExtension(new CssInlinerExtension());
        $this->twig->addExtension(new SandboxExtension($policy, sandboxed: true));
    }

    /**
     * @throws \Twig\Error\Error on syntax errors, and when the template uses anything outside the sandbox policy
     */
    public function createTemplate(string $template): TemplateWrapper
    {
        return $this->twig->createTemplate($template);
    }

}
