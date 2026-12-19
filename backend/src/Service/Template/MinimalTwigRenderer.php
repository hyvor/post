<?php

namespace App\Service\Template;

use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\Sandbox;

/**
 * Renders custom HTML blocks in issue content with the MINIMAL sandbox policy.
 *
 * SECURITY: This doesn't register any extensions (only Twig core),
 * and the policy allows only a minimal set of core tags and filters.
 */
class MinimalTwigRenderer
{

    /**
     * @param array<mixed> $vars
     * @throws \Twig\Error\Error
     */
    public function render(string $template, array $vars = []): string
    {
        $sandbox = new Sandbox(
            $this->createEnvironment(new ArrayLoader(['index.twig' => $template])),
            TwigSandboxPolicy::minimal()
        );

        return $sandbox->render('index.twig', $vars);
    }

    /**
     * @internal Names of everything registered in the environment, so tests can verify the policy covers it.
     * @return array{tags: string[], filters: string[], functions: string[], tests: string[]}
     */
    public function describeEnvironment(): array
    {
        return HtmlTemplateRenderer::describe($this->createEnvironment(new ArrayLoader([])));
    }

    private function createEnvironment(ArrayLoader $loader): Environment
    {
        // Twig core only: no string-loader, debug, or other extensions
        return new Environment($loader, ['cache' => false]);
    }

}
