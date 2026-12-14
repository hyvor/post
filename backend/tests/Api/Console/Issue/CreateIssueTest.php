<?php

namespace App\Tests\Api\Console\Issue;

use App\Api\Console\Controller\IssuesController;
use App\Api\Console\Object\IssueObject;
use App\Entity\Issue;
use App\Entity\Type\IssueStatus;
use App\Entity\Type\RelayDomainStatus;
use App\Repository\IssueRepository;
use App\Service\Issue\IssueService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\DomainFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendingProfileFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

#[CoversClass(IssuesController::class)]
#[CoversClass(IssueService::class)]
#[CoversClass(IssueRepository::class)]
#[CoversClass(Issue::class)]
#[CoversClass(IssueObject::class)]
class CreateIssueTest extends WebTestCase
{
    use ClockSensitiveTrait;

    public function testCreateIssueDraft(): void
    {
        static::mockTime(new \DateTimeImmutable('2025-02-21'));

        $newsletter = NewsletterFactory::createOne([
            'subdomain' => 'thibault',
        ]);
        $sendingProfile = SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'from_email' => 'thibault@hvrpst.com',
            'is_default' => true,
            'is_system' => true,
        ]);

        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/issues',
        );

        $this->assertSame(200, $response->getStatusCode());

        $json = $this->getJson();
        $this->assertIsInt($json['id']);
        $this->assertSame('draft', $json['status']);
        $this->assertSame([$list->getId()], $json['lists']);
        $this->assertSame($sendingProfile->getId(), $json['sending_profile_id']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($json['id']);
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::DRAFT, $issue->getStatus());
        $this->assertSame([$list->getId()], $issue->getListids());
        $this->assertSame('2025-02-21 00:00:00', $issue->getCreatedAt()->format('Y-m-d H:i:s'));
        $this->assertSame($newsletter->getId(), $issue->getNewsletter()->getId());
        $this->assertSame($sendingProfile->getId(), $issue->getSendingProfile()?->getId());
    }

    public function test_create_issue_draft_with_custom_email(): void
    {
        static::mockTime(new \DateTimeImmutable('2025-02-21'));

        $newsletter = NewsletterFactory::createOne();

        $domain = DomainFactory::createOne(
            [
                'domain' => 'hyvor.com',
                'relay_status' => RelayDomainStatus::ACTIVE,
                'user_id' => 1,
            ],
        );

        $sendingProfile = SendingProfileFactory::createOne([
            'from_email' => 'thibault@hyvor.com',
            'newsletter' => $newsletter,
            'domain' => $domain,
            'is_default' => true,
        ]);

        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/issues',
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertIsInt($json['id']);
        $this->assertSame('draft', $json['status']);
        $this->assertSame([$list->getId()], $json['lists']);
        $this->assertSame($sendingProfile->getId(), $json['sending_profile_id']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($json['id']);
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::DRAFT, $issue->getStatus());
        $this->assertSame([$list->getId()], $issue->getListids());
        $this->assertSame('2025-02-21 00:00:00', $issue->getCreatedAt()->format('Y-m-d H:i:s'));
        $this->assertSame($newsletter->getId(), $issue->getNewsletter()->getId());
        $this->assertSame($sendingProfile->getId(), $issue->getSendingProfile()?->getId());
    }
}
