<?php

namespace App\Tests\Api\Sudo\Issue;

use App\Api\Sudo\Controller\IssueController;
use App\Entity\Issue;
use App\Service\Template\HtmlTemplateRenderer;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendingProfileFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Issue::class)]
#[CoversClass(IssueController::class)]
#[CoversClass(HtmlTemplateRenderer::class)]
class PreviewIssueTest extends WebTestCase
{
    public function test_preview_returns_stored_html(): void
    {
        $issue = IssueFactory::createOne([
            'html' => '<html><body>stored html for preview</body></html>',
        ]);

        $response = $this->sudoApi(
            'GET',
            '/issues/' . $issue->getId() . '/preview'
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith(
            'text/html',
            (string)$response->headers->get('Content-Type')
        );
        $this->assertSame(
            '<html><body>stored html for preview</body></html>',
            $response->getContent()
        );
        $this->assertSame(
            'sandbox allow-popups allow-popups-to-escape-sandbox',
            $response->headers->get('Content-Security-Policy')
        );
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_preview_rendered_html_is_sandboxed(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $sendingProfile = SendingProfileFactory::createOne(['newsletter' => $newsletter, 'is_system' => true]);
        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'sending_profile' => $sendingProfile,
            'html' => null,
        ]);

        $response = $this->sudoApi(
            'GET',
            '/issues/' . $issue->getId() . '/preview'
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            'sandbox allow-popups allow-popups-to-escape-sandbox',
            $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_preview_not_found(): void
    {
        $response = $this->sudoApi(
            'GET',
            '/issues/99999/preview'
        );

        $this->assertSame(404, $response->getStatusCode());
    }
}
