<?php

namespace App\Api\Public\Controller\Archive;

use App\Api\Public\Input\Newsletter\NewsletterInitInput;
use App\Api\Public\Object\Archive\TemplatePaletteObject;
use App\Api\Public\Object\Archive\IssueListObject;
use App\Api\Public\Object\Archive\NewsletterObject;
use App\Api\Public\Object\Form\FormListObject;
use App\Entity\Issue;
use App\Entity\Newsletter;
use App\Entity\Type\IssueStatus;
use App\Service\Issue\IssueService;
use App\Service\Newsletter\NewsletterService;
use App\Service\Template\TemplateVariableService;
use App\Service\NewsletterList\NewsletterListService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

class ArchiveController extends AbstractController
{

    const ISSUES_LIMIT = 25;

    public function __construct(
        private NewsletterService $newsletterService,
        private TemplateVariableService $templateVariableService,
        private IssueService      $issueService,
    )
    {
    }

    #[Route('/archive/newsletter', methods: 'GET')]
    public function getNewsletter(
        #[MapQueryString] NewsletterInitInput $input,
    ): JsonResponse
    {
        $newsletter = $this->newsletterService->getNewsletterBySubdomain($input->subdomain);

        if ($newsletter === null) {
            throw new UnprocessableEntityHttpException('Newsletter not found');
        }

        return new JsonResponse([
            'newsletter' => new NewsletterObject($newsletter),
            'issues' => $this->getIssueListObjects($newsletter),
            'palette' => new TemplatePaletteObject($this->templateVariableService->designVariablesFromNewsletter($newsletter))
        ]);
    }

    /**
     * @return array<IssueListObject>
     */
    private function getIssueListObjects(Newsletter $newsletter, int $offset = 0): array
    {
        $issues = $this->issueService->getIssues(
            $newsletter,
            limit: self::ISSUES_LIMIT,
            offset: $offset,
            status: IssueStatus::SENT,
        );

        return $issues->map(fn(Issue $issue) => new IssueListObject($issue))->toArray();
    }

    #[Route('/archive/issues', methods: 'GET')]
    public function getIssues(
        #[MapQueryString] NewsletterInitInput $input,
    ): JsonResponse
    {
        //

        return new JsonResponse([
            //
        ]);
    }

    #[Route('/archive/issues/{uuid}', methods: 'GET')]
    public function getIssueHtml(string $uuid): JsonResponse
    {
        $issue = $this->issueService->getIssueByUuid($uuid);

        if ($issue === null) {
            throw new UnprocessableEntityHttpException('Issue not found');
        }

        if ($issue->getStatus() !== IssueStatus::SENT) {
            throw new UnprocessableEntityHttpException('Issue not sent');
        }

        $html = $issue->getHtml();

        return new JsonResponse([
            'subject' => $issue->getSubject(),
            'html' => $html,
        ]);
    }
}
