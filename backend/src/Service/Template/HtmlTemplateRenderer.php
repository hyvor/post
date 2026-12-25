<?php

namespace App\Service\Template;

use App\Entity\Newsletter;
use App\Entity\Send;
use App\Entity\SendingProfile;
use App\Service\Content\ContentService;
use App\Entity\Issue;
use App\Service\Newsletter\NewsletterService;
use Hyvor\Internal\Util\Crypt\Encryption;
use Twig\Environment;
use Twig\Error\Error as TwigError;
use Twig\Extra\CssInliner\CssInlinerExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\Sandbox;

/**
 * Renders newsletter email templates in a Twig sandbox with the template policy (TwigSandboxPolicy::template()).
 * Custom HTML blocks in issue content use MinimalTwigRenderer.
 */
class HtmlTemplateRenderer
{

    public function __construct(
        private TemplateService         $emailTemplateService,
        private TemplateVariableService $templateVariableService,
    )
    {
    }

    /**
     * $issue needs newsletter, content, and subject at least.
     */
    public function renderFromIssue(Issue $issue): string
    {
        $newsletter = $issue->getNewsletter();
        $variables = $this->templateVariableService->variablesFromIssue($issue);
        $template = $this->emailTemplateService->getTemplateStringFromNewsletter($newsletter);

        return $this->render($template, $variables);
    }

    public function renderFromSend(Send $send): string
    {
        $variables = $this->templateVariableService->variablesFromSend($send);
        $template = $this->emailTemplateService->getTemplateStringFromNewsletter($send->getIssue()->getNewsletter());

        return $this->render($template, $variables);
    }

    public function render(string $template, TemplateVariables $variables): string
    {
        try {
            $sandbox = new Sandbox(
                $this->createEnvironment(new ArrayLoader(['index.twig' => $template])),
                TwigSandboxPolicy::template()
            );
            return $sandbox->render('index.twig', (array)$variables);
        } catch (TwigError $e) {
            throw new TemplateRenderException($e->getRawMessage());
        }
    }

    /**
     * @internal Names of everything registered in the rendering environment, so tests can verify
     * that each one is deliberately allowed or denied by TwigSandboxPolicy.
     * @return array{tags: string[], filters: string[], functions: string[], tests: string[]}
     */
    public function describeEnvironment(): array
    {
        return self::describe($this->createEnvironment(new ArrayLoader([])));
    }

    /**
     * @internal
     * @return array{tags: string[], filters: string[], functions: string[], tests: string[]}
     */
    public static function describe(Environment $twig): array
    {
        return [
            'tags' => array_values(array_map(fn($p) => $p->getTag(), $twig->getTokenParsers())),
            'filters' => array_keys($twig->getFilters()),
            'functions' => array_keys($twig->getFunctions()),
            'tests' => array_keys($twig->getTests()),
        ];
    }

    /**
     * A new environment per render: Sandbox requires a dedicated, unused environment.
     * Never render with this environment directly: always go through a Sandbox.
     */
    private function createEnvironment(ArrayLoader $loader): Environment
    {
        $twig = new Environment($loader, ['cache' => false]);
        $twig->addExtension(new CssInlinerExtension());
        return $twig;
    }
}
