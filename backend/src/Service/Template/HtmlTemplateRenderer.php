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

class HtmlTemplateRenderer
{

    public function __construct(
        private Environment             $twig,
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

    /**
     * Renders an issue (or an example issue when $issue is null) with the given sending profile.
     * The sending profile does not need to be saved.
     */
    public function renderIssuePreview(Newsletter $newsletter, ?Issue $issue, SendingProfile $sendingProfile): string
    {
        $issue ??= $this->getExampleIssue($newsletter);

        $variables = $this->templateVariableService->variablesFromIssue($issue, $sendingProfile);
        $template = $this->emailTemplateService->getTemplateStringFromNewsletter($newsletter);

        return $this->render($template, $variables);
    }

    private function getExampleIssue(Newsletter $newsletter): Issue
    {
        $paragraph = fn(string $text) => [
            'type' => 'paragraph',
            'content' => [['type' => 'text', 'text' => $text]],
        ];

        $issue = new Issue();
        $issue->setNewsletter($newsletter);
        $issue->setSubject('An example issue');
        $issue->setContent((string)json_encode([
            'type' => 'doc',
            'content' => [
                [
                    'type' => 'heading',
                    'attrs' => ['level' => 1],
                    'content' => [['type' => 'text', 'text' => 'Welcome to your newsletter']],
                ],
                $paragraph('This is an example issue. It shows how your emails will look with this sending profile.'),
                $paragraph('Your real issues use the same template, colors, and branding, so you can check them before sending.'),
            ],
        ]));

        return $issue;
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
            $twigTemplate = $this->twig->createTemplate($template);
            return $twigTemplate->render((array)$variables);
        } catch (TwigError $e) {
            throw new TemplateRenderException($e->getRawMessage());
        }
    }
}
