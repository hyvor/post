<?php

namespace App\Service\Template;

use Twig\Sandbox\SecurityPolicy;

/**
 * Twig sandbox security policies. Every render of user-provided Twig is sandboxed with one of them.
 * See https://twig.symfony.com/doc/3.x/sandbox.html
 *
 * - template(): newsletter email templates (TEMPLATES_WRITE), rendered by HtmlTemplateRenderer.
 * - minimal():  custom HTML blocks in issue content (anyone who can edit issues), rendered by
 *               MinimalTwigRenderer, whose environment registers NO extensions (Twig core only).
 *
 * Both are strict ALLOW-lists. Before adding anything, make sure it:
 *  - does not accept a PHP callable (string callables = arbitrary PHP functions, e.g. map('system'))
 *  - does not reach PHP runtime/classes (constant, enum, attribute, source, invoke, ...)
 *  - is safe with ANY template-chosen arguments
 *
 * Methods and properties: templates only receive arrays and scalars, so none are allowed.
 */
final class TwigSandboxPolicy
{

    /**
     * Templates are a single string (no loader), so file-related tags
     * (include, extends, embed, import, from, use, block, macro) are not allowed.
     */
    public const array TEMPLATE_TAGS = [
        'apply',
        'do',
        'for',
        'if',
        'set',
        'with',
    ];

    public const array TEMPLATE_FILTERS = [
        // core
        'abs',
        'batch',
        'capitalize',
        'date',
        'date_modify',
        'default',
        'e',
        'escape',
        'first',
        'format',
        'join',
        'json_encode',
        'keys',
        'last',
        'length',
        'lower',
        'merge',
        'nl2br',
        'number_format',
        'raw',
        'replace',
        'reverse',
        'round',
        'slice',
        'split',
        'striptags',
        'title',
        'trim',
        'upper',
        'url_encode',

        // Higher-order filters. They take a callable, which is the classic sandbox escape (e.g. map('system')).
        // In the sandbox, Twig only accepts a \Closure (a Twig arrow function like `x => x.title`) and throws
        // "must be a Closure in sandbox mode" for anything else (CoreExtension::checkArrow()).
        'sort',
        'map',
        'filter',
        'reduce',
        'find',
        // property reads on objects are checked against the policy in sandbox mode (and templates only get arrays)
        'column',
        // NOT: invoke, shuffle

        // twig/cssinliner-extra
        'inline_css',
    ];

    public const array TEMPLATE_FUNCTIONS = [
        'cycle',
        'date',
        'max',
        'min',
        'random',
        'range', // required by the `..` operator
        // NOT: attribute, block, constant, enum, enum_cases, include, include_only, parent, source
    ];

    /**
     * Only the always-allowed tests (defined, empty, null, even, odd, iterable, ...) are usable.
     * NOT: constant (reads PHP constants)
     */
    public const array TEMPLATE_TESTS = [];

    // ---------------------------------------------------------------------------------------------
    // MINIMAL: custom HTML blocks. Keep this list very small.
    // ---------------------------------------------------------------------------------------------

    public const array MINIMAL_TAGS = ['if', 'for'];

    public const array MINIMAL_FILTERS = [
        'escape', // applied to every printed expression by auto-escaping
        'e',
        'raw',
        'date',
        'default',
        'url_encode',
        'json_encode',
    ];

    public const array MINIMAL_FUNCTIONS = [];

    public const array MINIMAL_TESTS = [];

    public static function template(): SecurityPolicy
    {
        return self::strict(
            tags: self::TEMPLATE_TAGS,
            filters: self::TEMPLATE_FILTERS,
            functions: self::TEMPLATE_FUNCTIONS,
            tests: self::TEMPLATE_TESTS,
        );
    }

    public static function minimal(): SecurityPolicy
    {
        return self::strict(
            tags: self::MINIMAL_TAGS,
            filters: self::MINIMAL_FILTERS,
            functions: self::MINIMAL_FUNCTIONS,
            tests: self::MINIMAL_TESTS,
        );
    }

    /**
     * @param string[] $tags
     * @param string[] $filters
     * @param string[] $functions
     * @param string[] $tests
     */
    private static function strict(array $tags, array $filters, array $functions, array $tests): SecurityPolicy
    {
        $policy = new SecurityPolicy(
            allowedTags: $tags,
            allowedFilters: $filters,
            allowedMethods: [],
            allowedProperties: [],
            allowedFunctions: $functions,
            allowedTests: $tests,
        );
        $policy->setStrict(true);

        return $policy;
    }

}
