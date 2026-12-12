<?php

namespace App\Tests\Api\Console\Issue;

use App\Api\Console\Controller\IssuesController;
use App\Api\Console\Object\IssueObject;
use App\Entity\Issue;
use App\Repository\IssueRepository;
use App\Service\Issue\IssueService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\IssueFactory;
use App\Entity\Type\IssueStatus;
use App\Entity\Type\SendStatus;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Issue::class)]
#[CoversClass(IssuesController::class)]
#[CoversClass(IssueService::class)]
#[CoversClass(IssueRepository::class)]
#[CoversClass(IssueObject::class)]
class GetIssuesTest extends WebTestCase
{

    // TODO: tests for authentication

    public function testListIssuesNonEmpty(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issues = IssueFactory::createMany(5, ['newsletter' => $newsletter,]);

        $otherNewsletter = NewsletterFactory::createOne();
        IssueFactory::createMany(1, ['newsletter' => $otherNewsletter]);

        $response = $this->consoleApi(
            $newsletter,
            'GET',
            '/issues',
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertCount(5, $json);

        $issueInDb = $issues[count($issues) - 1];

        /** @var array<int, array<string, mixed>> $json */
        $issue = $json[0];
        $this->assertSame($issue['id'], $issueInDb->getId());
        // values are tested in GetIssueTest
        $this->assertArrayHasKey('uuid', $issue);
        $this->assertArrayHasKey('created_at', $issue);
        $this->assertArrayHasKey('subject', $issue);
        $this->assertArrayHasKey('sending_profile_id', $issue);
        $this->assertArrayHasKey('content', $issue);
        $this->assertArrayHasKey('status', $issue);
        $this->assertArrayHasKey('lists', $issue);
        $this->assertArrayHasKey('scheduled_at', $issue);
        $this->assertArrayHasKey('sending_at', $issue);
        $this->assertArrayHasKey('sent_at', $issue);
    }


    public function testListIssuesPagination(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issues = IssueFactory::createMany(5, ['newsletter' => $newsletter,]);

        $response = $this->consoleApi(
            $newsletter,
            'GET',
            '/issues?limit=2&offset=1',
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertCount(2, $json);

        $issueInDb = $issues[3];

        /** @var array<int, array<string, mixed>> $json */
        $issue = $json[0];
        $this->assertSame($issue['id'], $issueInDb->getId());
        $this->assertArrayHasKey('uuid', $issue);
        $this->assertArrayHasKey('created_at', $issue);
        $this->assertArrayHasKey('subject', $issue);
        $this->assertArrayHasKey('sending_profile_id', $issue);
        $this->assertArrayHasKey('content', $issue);
        $this->assertArrayHasKey('status', $issue);
        $this->assertArrayHasKey('lists', $issue);
        $this->assertArrayHasKey('scheduled_at', $issue);
        $this->assertArrayHasKey('sending_at', $issue);
        $this->assertArrayHasKey('sent_at', $issue);
    }

    public function testListIssuesEmpty(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->consoleApi(
            $newsletter,
            'GET',
            '/issues',
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertCount(0, $json);
    }

    public function testListIssuesNewsletterValidation(): void
    {
        $newsletter1 = NewsletterFactory::createOne();
        $newsletter2 = NewsletterFactory::createOne();

        $issuesNewsletter1 = IssueFactory::createMany(5, ['newsletter' => $newsletter1,]);
        $issuesNewsletter2 = IssueFactory::createMany(5, ['newsletter' => $newsletter2,]);

        $response = $this->consoleApi(
            $newsletter1,
            'GET',
            '/issues',
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertCount(5, $json);

        /** @var array<int, array<string, mixed>> $json */
        $issue = $json[0];
        $this->assertSame($issuesNewsletter1[count($issuesNewsletter1) - 1]->getId(), $issue['id']);
    }

    public function testFilterByStatus(): void
    {
        $newsletter = NewsletterFactory::createOne();
        IssueFactory::createMany(2, ['newsletter' => $newsletter, 'status' => IssueStatus::DRAFT]);
        IssueFactory::createMany(3, ['newsletter' => $newsletter, 'status' => IssueStatus::SENT]);

        $this->consoleApi($newsletter, 'GET', '/issues?status=sent');

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        /** @var array<int, array<string, mixed>> $json */
        $json = $this->getJson();
        $this->assertCount(3, $json);
        foreach ($json as $issue) {
            $this->assertSame('sent', $issue['status']);
        }
    }

    public function testInvalidStatus(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->consoleApi($newsletter, 'GET', '/issues?status=nope');

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testSearchBySubject(): void
    {
        $newsletter = NewsletterFactory::createOne();
        IssueFactory::createOne(['newsletter' => $newsletter, 'subject' => 'Weekly Digest #1']);
        IssueFactory::createOne(['newsletter' => $newsletter, 'subject' => 'Product launch']);
        IssueFactory::createOne(['newsletter' => $newsletter, 'subject' => '100% off']);

        $this->consoleApi($newsletter, 'GET', '/issues?search=digest');
        /** @var array<int, array<string, mixed>> $json */
        $json = $this->getJson();
        $this->assertCount(1, $json);
        $this->assertSame('Weekly Digest #1', $json[0]['subject']);

        // wildcards are escaped
        $this->consoleApi($newsletter, 'GET', '/issues?search=' . urlencode('%'));
        /** @var array<int, array<string, mixed>> $json */
        $json = $this->getJson();
        $this->assertCount(1, $json);
        $this->assertSame('100% off', $json[0]['subject']);
    }

    public function testIncludesRates(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issue = IssueFactory::createOne(['newsletter' => $newsletter, 'status' => IssueStatus::SENT]);
        $empty = IssueFactory::createOne(['newsletter' => $newsletter, 'status' => IssueStatus::DRAFT]);

        $now = new \DateTimeImmutable();
        SendFactory::createOne(['newsletter' => $newsletter, 'issue' => $issue, 'status' => SendStatus::SENT, 'delivered_at' => $now]);
        SendFactory::createOne(['newsletter' => $newsletter, 'issue' => $issue, 'status' => SendStatus::SENT, 'delivered_at' => $now, 'unsubscribe_at' => $now]);
        SendFactory::createOne(['newsletter' => $newsletter, 'issue' => $issue, 'status' => SendStatus::SENT, 'bounced_at' => $now, 'complained_at' => $now]);
        SendFactory::createOne(['newsletter' => $newsletter, 'issue' => $issue, 'status' => SendStatus::SENT]);

        $this->consoleApi($newsletter, 'GET', '/issues');
        /** @var array<int, array<string, mixed>> $json */
        $json = $this->getJson();

        /** @var array<int, array<string, mixed>> $byId */
        $byId = [];
        foreach ($json as $row) {
            $id = $row['id'];
            $this->assertIsInt($id);
            $byId[$id] = $row;
        }

        $this->assertEquals(50, $byId[$issue->getId()]['delivered_rate']);
        $this->assertEquals(25, $byId[$issue->getId()]['bounce_rate']);
        $this->assertEquals(25, $byId[$issue->getId()]['unsubscribe_rate']);
        $this->assertEquals(25, $byId[$issue->getId()]['complaint_rate']);
        $this->assertNull($byId[$empty->getId()]['delivered_rate']);
    }
}
